=== Zinn® Media Offload ===
Contributors: zinndigital
Plugin URI: https://zinndigital.com/wordpress-plugins/zinn-offload
Author: Neil Lock — CEO, Zinn Digital® Ltd
Author URI: https://zinndigital.com
Tags: media, cdn, offload, storage, images
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 1.7.12
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Move your media library to Zinn® object storage and serve it from a CDN — without ever typing an access key into WordPress.

== Description ==

Images and video are usually the heaviest thing a WordPress site sends, and the slowest. Zinn® Media Offload moves your media library to Zinn® object storage and serves it from a CDN, so your web server stops sending those bytes and your pages load faster for visitors everywhere.

**You never type an access key into WordPress.** You paste a short pairing code once. The plugin then holds a token that works for **this site's folder and nothing else**, and asks for a one-time signed link before each upload. No storage key sits in your database, your migration exports or your backups.

= What you get =

* **Every size offloaded.** The original upload **and every thumbnail size WordPress generates** go to your Zinn® storage.
* **Responsive images just work.** Attachment URLs and `srcset` candidates are rewritten to your CDN address, so themes and page builders pick them up with no changes.
* **Your existing library moves too.** A background pass moves media you uploaded before the plugin, a few files at a time, and resumes where it stopped. A large library gets there; it never starts again from the beginning.
* **Large files without memory spikes.** Uploads are streamed from disk, so a big video does not have to fit in PHP's memory.
* **Optional space saving.** Remove the local copies once every size has uploaded. If any size fails, every local copy stays.
* **Deletes stay in step.** Delete a file in the Media Library and its offloaded copies (original and every size) are removed from storage too. Nothing else in storage is ever touched.
* **Shop downloads stay protected.** WooCommerce, Easy Digital Downloads and Download Monitor protected-download folders are never offloaded.
* **One switch to go back.** While **Serve from Zinn® storage** is off, every address stays exactly as WordPress wrote it.
* **Bring your own bucket.** Attach your own S3-compatible bucket in the Zinn Digital® dashboard; the plugin still never holds a key.
* **Help without leaking secrets.** A support report shows you the exact, already-redacted contents before anything is sent.
* **In your language.** Every screen is translated into 58 languages, right-to-left included.

= What it does not do =

* It adds no REST endpoint, no shortcode, no script and no stylesheet to your public pages. The only public change is the **address** of an offloaded file.
* It never asks for a storage key or a bucket name. Which bucket a site uses, and whether addresses are rewritten or local copies removed, start as your dashboard's choices when you pair, and you can change them here.

= Compatibility =

* WordPress 6.6 or later, PHP 8.2 or later.
* Works with any theme or builder that uses WordPress's own attachment functions (`wp_get_attachment_url`, `srcset`).
* WooCommerce, Easy Digital Downloads and Download Monitor protected files are left on your server.
* Works with most well-built WordPress themes and plugins.

= What it needs =

* A Zinn Digital® account with object storage enabled for this site.
* Outbound HTTPS from your web server.

= Zinn® Pro Membership =

Everything described above is free and stays free. If you want more, one Zinn® Pro Membership gives you the Pro versions of Page Builder Sandwich, Tranzly™, Zinn® SEO, Zinn® Cache and Zinn® Backups, and every Pro plugin we release next, from $149 a year: https://zinndigital.com/pro-membership

= Free support, 24/7 =

Help is free for everyone, free and Pro alike, around the clock. Ask on this plugin's wordpress.org support forum or at https://zinndigital.com/contact and Zinn Digital® answers.

= Source code =

The complete source is public at https://github.com/Zinn-Digital/zinn-offload

== Installation ==

1. Install and activate the plugin.
2. In your Zinn Digital® dashboard, open the site, choose **Files & databases**, turn on **Images & video CDN**, and press **Get a pairing code**.
3. In WordPress go to **Zinn Digital® → Media Offload**, paste the code on the **Connection** tab, and press **Connect this site**.

New uploads move immediately. Your existing library moves in the background over the following hours.

== External services ==

This plugin moves your media library to Zinn® object storage and serves it from a CDN. It
requires a Zinn Digital® account and does nothing without one.

**What is sent, and when**

* **Pairing (once, from your Zinn® dashboard).** The plugin calls
  `https://api.zinndigital.com/v1/media-offload/claim` to obtain its own scoped credential. **No
  access key is ever typed into WordPress or stored in your database in plain form.**
* **Uploads (when you add media).** Files you upload to the media library are transmitted to
  Zinn® object storage via `/v1/media-offload/uploads`, and their public URLs are rewritten to the
  CDN. This is the plugin's purpose; the files are your own media.
* **Reporting.** `/v1/media-offload/report` returns offload status and storage usage for the
  dashboard.
* **Deletions (when you delete media).** When you delete a media file in WordPress, the plugin
  sends that file's storage keys (its name and folder, never its contents) to
  `/v1/media-offload/deletions` so the stored copies are deleted too.

**No post content, user accounts or visitor data are transmitted.** Until the site is paired the
plugin makes no outbound requests.

Service terms: https://zinndigital.com/legal/terms
Privacy policy: https://zinndigital.com/legal/privacy

* **Support diagnostics (only when you press send).** If you ask us for help, the plugin can send
  a support report to `https://api.zinndigital.com/v1/connector/diagnostics`. **You are shown the
  exact payload first, already redacted, and nothing leaves your site until you press send.**
  Credentials are excluded by declaration rather than by matching key names, and render as
  `[not sent — credential]`. The plugin never sends this on its own initiative.

== Translations ==

**Every string this plugin adds to your admin is translated into 58 languages** — labels, notices,
errors and settings, not a subset. The catalogues are bundled in the plugin, so they work as soon
as you set your site language; there is no separate language pack to install.

Every user-visible string is complete in every one of the 53 languages WordPress can serve
today:

Amharic (am), Arabic (ar), Azerbaijani (az), Bulgarian (bg_BG), Bengali (Bangladesh)
(bn_BD), Czech (cs_CZ), German (de_DE), Greek (el), Spanish (Spain) (es_ES), Persian
(fa_IR), French (France) (fr_FR), Gujarati (gu), Hebrew (he_IL), Hindi (hi_IN), Croatian
(hr), Hungarian (hu_HU), Armenian (hy), Indonesian (id_ID), Italian (it_IT), Japanese
(ja), Georgian (ka_GE), Kazakh (kk), Khmer (km), Kannada (kn), Korean (ko_KR), Lao (lo),
Malayalam (ml_IN), Mongolian (mn), Marathi (mr), Malay (ms_MY), Myanmar (Burmese)
(my_MM), Nepali (ne_NP), Dutch (nl_NL), Panjabi (India) (pa_IN), Polish (pl_PL), Pashto
(ps), Portuguese (Brazil) (pt_BR), Romanian (ro_RO), Russian (ru_RU), Sinhala (si_LK),
Albanian (sq), Serbian (sr_RS), Swahili (sw), Tamil (ta_IN), Telugu (te), Thai (th),
Tagalog (tl), Turkish (tr_TR), Ukrainian (uk), Urdu (ur), Uzbek (uz_UZ), Vietnamese
(vi), Chinese (China) (zh_CN)

A further 4 ship complete in the plugin — Hausa (ha), Somali (so_SO), Tajik (tg), Yoruba (yo) — but
WordPress core does not currently provide a locale for them, so WordPress cannot load them.

= Right-to-left =

Arabic, Persian, Hebrew, Pashto and Urdu are right-to-left. Every screen this plugin adds was
rendered in a real WordPress install in each of those languages and checked, not assumed.

= For translators =

`languages/` holds the `.pot` template plus a `.po`, `.mo` and `.l10n.php` for every language, so
corrections and new languages can be contributed directly.

== Screenshots ==

1. The Connection tab before pairing: the status panel says plainly that nothing is wrong yet, and the only thing to enter is the pairing code from your Zinn Digital® dashboard — never a storage key.
2. What gets moved: new uploads, the existing library in the background, how many files each hourly pass moves, a size floor, and file types that must stay on this server.
3. Every screen is translated — here the Connection tab in Arabic, right to left.

== Frequently Asked Questions ==

= Does it make my site faster? =

Usually, yes, on any page with images or video: those bytes come from the CDN instead of your web server, closer to each visitor, and your server has less to do.

= How long does moving an existing library take? =

New uploads move at once. Your existing library moves in the background over the following hours, a few files at a time, and resumes where it left off if it is interrupted.

= Are my WooCommerce or Easy Digital Downloads product files safe? =

Yes. Files a shop keeps in its protected downloads folder (woocommerce_uploads for WooCommerce, edd for Easy Digital Downloads, dlm_uploads for Download Monitor) are never offloaded. They stay on your site, and the shop checks the order before it hands one out, exactly as without this plugin.

= What happens to my images if I deactivate the plugin? =

Media that has already moved keeps working — its address does not change, because it is served from the CDN and the CDN is still there. New uploads stay on your web server.

= What happens if Zinn Digital® is unreachable when I upload something? =

The upload succeeds and the file stays on your server, exactly as it would without this plugin. The settings screen shows what went wrong, and the background pass picks the file up later.

= Will it delete my local files? =

Only if you switch that on in your Zinn Digital® dashboard, and only for an attachment where **every** size uploaded successfully. A partial upload never removes anything, because there would then be thumbnails in neither place and no original to regenerate them from.

= Does it work with responsive images? =

Yes. It rewrites `srcset` and sized-image requests as well as the plain attachment URL. A plugin that only rewrote the plain URL would serve your full-size images from the CDN and every responsive candidate from your server — which looks correct on a desktop and is wrong on a phone.

= Can I use my own bucket? =

Yes. Attach your own S3-compatible bucket in your Zinn Digital® dashboard; the plugin works the same way and still never holds the key.

= Are there hooks for developers? =

Yes. Filters: `zinn_offload_should_offload` (receives the plugin's own decision, the attachment ID and its metadata; the "Offload new uploads" switch still wins when it is off) and `zinn_offload_files` (can only remove files from the list, never add one). Actions: `zinn_offload_before_upload`, `zinn_offload_file_uploaded` (attachment ID, relative path, local path), `zinn_offload_failed` (attachment ID, the error) and `zinn_offload_attachment_offloaded` (attachment ID, files uploaded, bytes, whether every file made it).

== Changelog ==

= 1.7.12 =
* The Zinn® Deploy line in our product list says what is free: your first app.

= 1.7.11 =
* The AI visibility link in the Zinn® panel now goes straight to its page.

= 1.7.10 =
* The Zinn® panel lists our other products (SEO Autopilot, AI visibility, RankLume, Zinn® Campaigns, Zinn® Social, Zinn® Deploy, cloud servers, domains, Best Launch Directories) and the Zinn Hub® offer is named for the page it opens: buy and sell websites.

= 1.7.9 =
* The marketplace offer in the Zinn® panel now opens Zinn Hub®, where the marketplace lives.

= 1.7.8 =
* Translation template regenerated to match the source.

= 1.7.7 =
* Fix: switching "Serve from Zinn® storage" or "Delete the local copy" in your Zinn Digital® dashboard after pairing now reaches the plugin on its next hourly check-in. A change you make on this screen stands until the dashboard changes that same switch again.

= 1.7.6 =
* Fix: a shop's protected downloads (WooCommerce woocommerce_uploads, Easy Digital Downloads edd, Download Monitor dlm_uploads) are now really left on your server. The readme promised it, but nothing checked the folder, so a paid file could be copied to public storage.

= 1.7.5 =
* Tested up to WordPress 7.2.

= 1.7.4 =
* The readme states 58 bundled languages (pt_PT, ANS-259; W012).

= 1.7.3 =
* European Portuguese (pt_PT) translation (ANS-259).

= 1.7.2 =
* Improved the plugin description: free 24/7 support for everyone, the Zinn® Pro Membership, and clearer English (UK) text.

= 1.7.1 =
* The WordPress.org package no longer carries translation strings from files it does not ship.

= 1.7.0 =
* Each upload now sends the size of the file to Zinn® storage, which signs that size into the upload link, so on a plan with a storage limit your uploads are counted exactly; older versions are counted at the largest size WordPress allows and can be refused sooner near the limit.

= 1.6.0 =
* Deleting a media file in WordPress now deletes its offloaded copies (the original and every size) from Zinn® storage, so deleting media frees space on your plan. Before, the stored copies stayed. Filter `zinn_offload_delete_remote_on_delete` keeps them.

= 1.5.11 =
* The readme links the plugin's public source repository.

= 1.5.10 =
* Shows the Zinn® Pro Membership offer in the plugin's Zinn® panel.

= 1.5.9 =
* Security: a shop's protected downloads (WooCommerce, Easy Digital Downloads and Download Monitor product files) are never offloaded. They stay on your site behind the shop's own download checks, so a paid file can never end up at a public storage address.

= 1.5.8 =
* New: developer actions and filters around every upload (zinn_offload_should_offload, zinn_offload_files, zinn_offload_before_upload, zinn_offload_file_uploaded, zinn_offload_failed, zinn_offload_attachment_offloaded).

= 1.5.7 =
* Improved: the shared settings framework is updated (no change to this plugin's settings screen).

= 1.5.6 =
* Plural forms in every language now follow that language's own plural rules (Russian, Polish, Czech, Croatian, Serbian, Arabic, Hebrew, French and others), re-filled by the translator with a human check on the forms it could not tell apart.

= 1.5.5 =
* The Zinn® panel now appears only on this plugin's own screens, never on the WordPress dashboard (WordPress.org guideline 11).

= 1.5.4 =
* Translations follow each language's WordPress.org translation team style guide: its quotation marks, spacing before punctuation, apostrophes and ellipsis, and the forms of address it uses.

= 1.5.3 =
* Japanese follows the WordPress.org Japanese team's style guide: a half-width space around Latin text, half-width colons and question marks.

= 1.5.2 =
* New: two wp-config.php switches for the Zinn Digital® panel. define( 'ZINN_OFFLOAD_PROMO', false ); removes the panel (dashboard widget, settings block and footer), and define( 'ZINN_OFFLOAD_PROMO_HOSTING_URL', 'https://…' ); points its hosting offer at another https address.

= 1.5.1 =
* Every bundled translation is redone with the current Google model: each locale in its own script (Serbian in Cyrillic), in the register its WordPress translation team uses, with the original spacing, placeholders and entities preserved.

= 1.5.0 =
* On sites hosted by Zinn Digital®, this plugin is now installed from WordPress.org, so it updates from WordPress.org like any directory plugin. No change to what it does.

= 1.4.0 =
* Smaller download: the editable translation sources (.po) are no longer shipped; WordPress only ever loads the compiled .mo and .l10n.php files, which are unchanged.

= 1.3.0 =
* Updates install whenever you click Update, even months later: the download link is fetched fresh at install time instead of expiring in WordPress's saved update data.

= 1.2.11 =
* Security hardening: the design-token stylesheet validates every component id and strips anything that could close the inline style.

= 1.2.10 =
* The Connection tab now names the dashboard screens as they really are: open your site, then Files & databases, then Get a pairing code under Images & video CDN. The installation steps say the same and name the plugin's own screen, Zinn Digital® → Media Offload, and the description no longer says the plugin has no settings of its own. The WordPress.org listing gains three screenshots.

= 1.2.9 =
* Readme: clearer description of how the plugin works.

= 1.2.8 =
* Translations: a word written in the wrong alphabet (for example a Korean word inside a Malayalam sentence, or an Urdu word ending a Punjabi one) is corrected in every language that had one. Each affected string was translated again and checked.

= 1.2.7 =
* Tested up to: 7.1 — the major version only, as WordPress.org's Plugin Check requires (7.1.1 was refused as invalid_tested_upto_minor).

= 1.2.6 =
* Tested up to WordPress 7.1.1.

= 1.2.5 =
* In a right-to-left admin language, the Zinn Digital® menu entry showed its trademark symbol on the wrong side of the name. The name is now isolated so it reads correctly in Arabic, Hebrew, Persian, Pashto and Urdu.
* Number fields on the settings screen are now wide enough to show the whole value; a long value was cut off to its first few digits.

= 1.2.4 =
* The admin screens' styles and scripts are now enqueued through WordPress rather than printed into the page, so they can be dequeued, deferred or optimised by your site like any other asset — and they still work on a site whose security policy forbids inline code.

= 1.2.3 =
* Translations: every string this plugin's admin shows is now translated in every bundled language. A few strings the machine translator refused were shipping in English; they are now translated by hand.
* The file-type list on the settings screen now comes from WordPress's own cached answer instead of a direct database query.

= 1.2.2 =
* Fixed (first shipped in 1.2.1): offloading a file no longer fails with a fatal error. The class that streams uploads was shipped and never loaded.
* Hardening: a settings rule can no longer be mistaken for a PHP function with the same name. The same shared settings code is what stopped Zinn® Translate saving its settings. Nothing about how this plugin behaves changes.

= 1.2.0 =
Everything about offloading is now yours to set: whether new uploads move, whether the existing library keeps moving and how fast, a minimum file size, file types to leave alone, and whether media is served from storage and the local copy deleted.
= 1.1.3 =
* Fixed: uploading a large media file could exhaust PHP's memory. Files are now streamed to storage rather than read into memory first.
* Corrected the description: the plugin does rewrite media addresses on public pages when you switch rewriting on, which the readme previously denied.

= 1.1.2 =
* Added: automatic updates from the Zinn Digital® control plane — the same signed, checksum-verified update path the other Zinn® plugins use. Previously a new version could not reach an installed site.

= 1.1.0 =
* Added the Zinn® panel: links to Zinn Digital® hosting, the Zinn® marketplace, Zinn Hub® and this plugin's user guide, from inside the WordPress admin.

= 1.0.0 =
* First release.
