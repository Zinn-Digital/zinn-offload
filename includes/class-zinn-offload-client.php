<?php
/**
 * Talking to Zinn Digital — claiming a pairing code, and asking for presigned upload URLs.
 *
 * @package ZinnOffload
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The only class in this plugin that makes an outbound request to Zinn Digital.
 *
 * ⛔⛔ **THIS CLASS NEVER TOUCHES THE BUCKET.** It asks Zinn for a signed URL and hands it
 * back; `Zinn_Offload_Uploader` is what PUTs bytes to that URL. The split is deliberate: it
 * means there is exactly one place a Zinn credential is used and exactly one place a bucket
 * is written to, and neither of them can quietly grow the other's job.
 */
class Zinn_Offload_Client {

	/**
	 * How long to wait on the Zinn API.
	 *
	 * ⛔ Short, because this runs INSIDE a media upload — the person who pressed "Upload" is
	 * watching a spinner. A long timeout here does not make an outage succeed; it makes the
	 * admin screen hang before failing anyway, and `Zinn_Offload_Uploader` is written so a
	 * failed offload leaves the file working locally.
	 */
	private const API_TIMEOUT = 8;

	/**
	 * How long to wait on the bucket itself.
	 *
	 * ⭐ Longer than {@see self::API_TIMEOUT} on purpose and the asymmetry is the point: the
	 * first is a small JSON round-trip, the second may be a 200 MB video going to another
	 * continent. One shared constant would either time out real uploads or make an API
	 * outage feel like a hang.
	 */
	private const UPLOAD_TIMEOUT = 300;

	/**
	 * The most keys to ask for in one presign request. Must not exceed the engine's cap.
	 *
	 * ⭐ The batch is why a bulk offload is viable at all: presigning is local cryptography
	 * at Zinn's end with no vendor round-trip, so a 20,000-attachment library costs 200
	 * requests instead of 20,000.
	 */
	public const PRESIGN_BATCH = 100;

	/**
	 * The most keys to name in one deletion request. Must not exceed the engine's bound.
	 *
	 * @since 1.6.0
	 */
	public const DELETE_BATCH = 100;

	/**
	 * Redeem a pairing code and store the token it returns.
	 *
	 * @param string $code The code an administrator copied from the Zinn dashboard.
	 * @return true|WP_Error True on success, or the reason it failed.
	 */
	public function claim( string $code ) {
		$response = wp_remote_post(
			zinn_offload_api_base() . '/v1/media-offload/claim',
			array(
				'timeout' => self::API_TIMEOUT,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => (string) wp_json_encode(
					array(
						'code'           => $code,
						'plugin_version' => ZINN_OFFLOAD_VERSION,
						'site_url'       => home_url(),
					)
				),
			)
		);

		$body = $this->decode( $response, array( 201 ) );
		if ( is_wp_error( $body ) ) {
			return $body;
		}

		// ⛔ Every value is sanitised even though it came from our own API. A plugin that
		// trusts a remote response because "it is ours" is one DNS hijack away from writing
		// an attacker's URL into every post on the site — and `public_base_url` is exactly
		// the value that would be written there.
		$settings                    = zinn_offload_settings();
		$settings['token']           = sanitize_text_field( (string) ( $body['token'] ?? '' ) );
		$settings['site_id']         = sanitize_text_field( (string) ( $body['site_id'] ?? '' ) );
		$settings['prefix']          = sanitize_text_field( (string) ( $body['prefix'] ?? '' ) );
		$settings['public_base_url'] = esc_url_raw( (string) ( $body['public_base_url'] ?? '' ) );
		$settings['rewrite_urls']    = ! empty( $body['rewrite_urls'] );
		$settings['delete_local']    = ! empty( $body['delete_local'] );
		// The platform's values at pairing, so a later dashboard change can be told from a
		// local edit (see apply_platform_settings()).
		$settings['platform_rewrite_urls'] = $settings['rewrite_urls'];
		$settings['platform_delete_local'] = $settings['delete_local'];
		$settings['last_error']            = '';
		$settings['last_checked']          = time();

		if ( '' === $settings['token'] ) {
			return new WP_Error(
				'zinn_offload_no_token',
				__( 'Zinn Digital® did not return a token. Nothing has been changed on this site.', 'zinn-offload' )
			);
		}

		update_option( ZINN_OFFLOAD_OPTION, $settings, false );
		return true;
	}

	/**
	 * Ask for presigned PUT URLs for a batch of object keys.
	 *
	 * Since 1.7.0 the byte size of each file goes with its key. Zinn signs that size into the
	 * URL and counts it against a storage limit, so a plan with a hard limit is never pushed
	 * past it by files Zinn has not measured yet (and an older plugin, which sends no sizes,
	 * is counted at the largest size WordPress allows).
	 *
	 * @param string[] $keys  Keys relative to this site's prefix.
	 * @param int[]    $sizes Optional: the byte size of each key, in the same order.
	 * @return array<int, array<string, string>>|WP_Error One entry per key, or the failure.
	 */
	public function presign( array $keys, array $sizes = array() ) {
		$keys = array_values( array_slice( $keys, 0, self::PRESIGN_BATCH ) );
		if ( array() === $keys ) {
			return array();
		}
		$payload = array(
			'keys'           => $keys,
			'plugin_version' => ZINN_OFFLOAD_VERSION,
		);
		$sizes   = array_values( array_slice( array_map( 'intval', $sizes ), 0, self::PRESIGN_BATCH ) );
		if ( count( $sizes ) === count( $keys ) ) {
			$payload['sizes'] = $sizes;
		}

		$response = wp_remote_post(
			zinn_offload_api_base() . '/v1/media-offload/uploads',
			array(
				'timeout' => self::API_TIMEOUT,
				'headers' => $this->auth_headers(),
				'body'    => (string) wp_json_encode( $payload ),
			)
		);

		$body = $this->decode( $response, array( 200 ) );
		if ( is_wp_error( $body ) ) {
			return $body;
		}
		return is_array( $body['uploads'] ?? null ) ? $body['uploads'] : array();
	}

	/**
	 * PUT one local file to a presigned URL.
	 *
	 * ⛔⛔ **STREAMED, BECAUSE THE SIZE HERE IS CHOSEN BY THE CUSTOMER.** This used to read the
	 * whole file with `$wp_filesystem->get_contents()` — correct by the `AlternativeFunctions`
	 * sniff, and a memory exhaustion on the first site that offloads a video. A WordPress.org
	 * reviewer found the same shape in `zinn-connector`'s backup upload on 2026-09-05; this one
	 * had never been submitted, so nobody had looked at it. Both now go through one generated
	 * implementation (`wp/upload/class-zinn-streaming-upload.php.tpl`), so the rule cannot be
	 * remembered in one plugin and forgotten in the other (§2.52).
	 *
	 * @param string $url       The presigned URL.
	 * @param string $file_path Absolute path to the local file.
	 * @return true|WP_Error True when the bucket accepted it.
	 */
	public function put_file( string $url, string $file_path ) {
		$type = wp_check_filetype( $file_path );

		return Zinn_Offload_Streaming_Upload::put_file(
			$url,
			$file_path,
			$type['type'] ? $type['type'] : 'application/octet-stream'
		);
	}

	/**
	 * Delete this site's own offloaded files, because an administrator deleted them here.
	 *
	 * Sent in batches of DELETE_BATCH. Keys are relative to this site's prefix; Zinn joins
	 * them onto that prefix, so this can never name another site's file. A key already gone
	 * counts as done, so a retry is safe.
	 *
	 * @since 1.6.0
	 *
	 * @param string[] $keys Full keys under this site's own folder (see Zinn_Offload_Uploader::full_keys()).
	 * @return int|WP_Error How many were deleted, or the first failure.
	 */
	public function delete_objects( array $keys ) {
		$keys    = array_values( array_unique( array_filter( array_map( 'strval', $keys ) ) ) );
		$deleted = 0;
		foreach ( array_chunk( $keys, self::DELETE_BATCH ) as $chunk ) {
			$response = wp_remote_post(
				zinn_offload_api_base() . '/v1/media-offload/deletions',
				array(
					'timeout' => self::API_TIMEOUT,
					'headers' => $this->auth_headers(),
					'body'    => (string) wp_json_encode(
						array(
							'keys'           => $chunk,
							'plugin_version' => ZINN_OFFLOAD_VERSION,
						)
					),
				)
			);
			$body     = $this->decode( $response, array( 200 ) );
			if ( is_wp_error( $body ) ) {
				return $body;
			}
			$deleted += (int) ( $body['deleted'] ?? 0 );
		}
		return $deleted;
	}

	/**
	 * Tell Zinn what this site has offloaded so far.
	 *
	 * ⛔⛔ **A DIAGNOSTIC, NOT A BILL.** These numbers come from this server and Zinn does
	 * not meter from them — the invoice is measured against the bucket. Sending a smaller
	 * number here changes what an administrator sees on the Zinn dashboard and nothing else.
	 *
	 * @param int $objects Files offloaded.
	 * @param int $bytes   Bytes offloaded.
	 * @return array<string, mixed>|WP_Error The current server-side settings, or the failure.
	 */
	public function report( int $objects, int $bytes ) {
		$response = wp_remote_post(
			zinn_offload_api_base() . '/v1/media-offload/report',
			array(
				'timeout' => self::API_TIMEOUT,
				'headers' => $this->auth_headers(),
				'body'    => (string) wp_json_encode(
					array(
						'objects_offloaded' => $objects,
						'bytes_offloaded'   => $bytes,
						'plugin_version'    => ZINN_OFFLOAD_VERSION,
					)
				),
			)
		);
		return $this->decode( $response, array( 200 ) );
	}

	/**
	 * Adopt a dashboard change to the two serving switches.
	 *
	 * Both the dashboard and this site's settings screen can flip `rewrite_urls` and
	 * `delete_local`. The rule that keeps either from silently undoing the other: a platform
	 * value is adopted only when it DIFFERS from the platform value this site last saw, so a
	 * dashboard change reaches the plugin on the next hourly report, while a local edit stands
	 * until the dashboard changes that switch again. `delete_local` is never left on while
	 * `rewrite_urls` is off (the settings screen enforces the same pairing).
	 *
	 * @param array<string, mixed> $body The decoded /report response.
	 * @return bool Whether anything was changed.
	 */
	public static function apply_platform_settings( array $body ): bool {
		if ( ! array_key_exists( 'rewrite_urls', $body ) || ! array_key_exists( 'delete_local', $body ) ) {
			return false;
		}
		$settings = zinn_offload_settings();
		$changed  = false;
		foreach ( array( 'rewrite_urls', 'delete_local' ) as $key ) {
			$platform = ! empty( $body[ $key ] );
			$seen     = $settings[ 'platform_' . $key ] ?? null;
			if ( $seen === $platform ) {
				continue;
			}
			$settings[ 'platform_' . $key ] = $platform;
			$changed                        = true;
			// A site paired before this existed has no last-seen value: record it, and do not
			// treat the first reading as a change that overrides a local edit.
			if ( null !== $seen ) {
				$settings[ $key ] = $platform;
			}
		}
		if ( ! $changed ) {
			return false;
		}
		if ( ! $settings['rewrite_urls'] ) {
			$settings['delete_local'] = false;
		}
		update_option( ZINN_OFFLOAD_OPTION, $settings, false );
		return true;
	}

	/**
	 * The Authorization header carrying this site's plugin token.
	 *
	 * @return array<string, string> Headers for a Zinn API call.
	 */
	private function auth_headers(): array {
		$settings = zinn_offload_settings();
		return array(
			'Content-Type'  => 'application/json',
			'Authorization' => 'Bearer ' . (string) $settings['token'],
		);
	}

	/**
	 * Turn a `wp_remote_*` result into a decoded body or a WP_Error a human can act on.
	 *
	 * ⛔⛔ **A 401 CLEARS THE TOKEN, and that is the one status handled specially.** It means
	 * an administrator revoked this site from the Zinn dashboard. Holding onto a dead token
	 * would leave the plugin retrying on every upload for ever, and — worse — would leave the
	 * settings screen saying *Connected* while nothing worked. Clearing it makes the site
	 * fall back to local media and say so.
	 *
	 * @param array<string, mixed>|WP_Error $response The raw HTTP result.
	 * @param int[]                         $expected Status codes that mean success.
	 * @return array<string, mixed>|WP_Error
	 */
	private function decode( $response, array $expected ) {
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) ) {
			$body = array();
		}

		if ( in_array( $code, $expected, true ) ) {
			return $body;
		}

		if ( 401 === $code ) {
			$this->forget_token();
			return new WP_Error(
				'zinn_offload_revoked',
				__( 'This site is no longer connected to Zinn® media offload. New uploads will stay on this server. Pair it again from your Zinn Digital® dashboard.', 'zinn-offload' )
			);
		}

		$detail = isset( $body['detail'] ) ? (string) $body['detail'] : '';
		if ( '' === $detail ) {
			$detail = sprintf(
				/* translators: %d: HTTP status code returned by the Zinn Digital API. */
				__( 'Zinn Digital® answered with HTTP %d.', 'zinn-offload' ),
				$code
			);
		}
		return new WP_Error( 'zinn_offload_api', $detail );
	}

	/**
	 * Drop the stored token, keeping everything else.
	 *
	 * ⛔⛔ **`prefix` and `public_base_url` SURVIVE, deliberately.** Media already offloaded
	 * is referenced by URL in this site's published posts. Forgetting where it lives would
	 * break every one of those images — the customer asked to stop uploading, not to blank
	 * their archive.
	 */
	private function forget_token(): void {
		$settings               = zinn_offload_settings();
		$settings['token']      = '';
		$settings['last_error'] = __( 'Disconnected by Zinn Digital®.', 'zinn-offload' );
		update_option( ZINN_OFFLOAD_OPTION, $settings, false );
	}
}
