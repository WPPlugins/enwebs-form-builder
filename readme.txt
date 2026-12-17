=== Enwebs Form Builder ===
Contributors: dllister
Tags: contact form, form builder, forms, entries, drag and drop
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Drag and drop form builder with entries in your dashboard, email notifications, auto-replies, spam protection and ready-made templates.

== Description ==

Build contact, quote, survey and signup forms by dragging fields, and receive every answer in your dashboard and your inbox.

**Visual builder**

Click or drag fields, reorder them, set their width (full, half, third, two thirds) and see the result while you edit. 17 field types: text, email, name, phone, paragraph, number, website, date, time, hidden, dropdown, single choice, multiple choice, consent, heading, text block and divider.

**8 templates**

Blank, contact, quote request, customer feedback, newsletter signup, appointment request, support ticket and event registration, each with its emails ready.

**Entries in your dashboard**

Every submission is saved with the page it came from. Search, filter by form, mark as read, star, spam or delete, add private notes, reply by email and export to CSV (protected against spreadsheet formula injection).

**Emails**

A notification for you (to one or more addresses, with Reply-To set to the visitor) and an optional auto-reply to the visitor. Smart tags: {all_fields}, {field:id}, {form_name}, {site_name}, {page_url}, {date}, {entry_url} and more. Field default values can be prefilled from the user or the page address.

**Spam protection**

Invisible by default (trap field and minimum filling time, plus a limit per IP), with optional Cloudflare Turnstile or Google reCAPTCHA. Works with page cache, and also without JavaScript.

**Anywhere**

"Enwebs Form Builder" block for the block editor (also inside Spectra and other block plugins), an "Enwebs Form Builder" element for Elementor, Divi (4 and 5), Beaver Builder, Bricks and WPBakery, and the [enform id="…"] shortcode. 6 styles (modern, classic, rounded, minimal, dark or your theme's) with your accent color.

**Enwebs Suite Pro**

The optional Enwebs Suite Pro add-on adds conditional logic, multi-step forms, file uploads, more field types, integrations and statistics. Enwebs Form Builder is fully functional without it.

== Installation ==

1. Install and activate the plugin.
2. Go to Enwebs Form Builder › Add new and choose a template.
3. Edit the fields, set the emails and save.
4. Add the "Enwebs Form Builder" block (or the shortcode) to a page.

== Frequently Asked Questions ==

= I don't receive the emails =

Entries are always saved in Enwebs Form Builder › Entries. For reliable emails send them through SMTP, for example with the free EnMail SMTP plugin.

= Which page builders are supported? =

The block works in the block editor and inside Spectra, Kadence Blocks or any block plugin. Elementor, Divi 4 and 5, Beaver Builder, Bricks and WPBakery get an "Enwebs Form Builder" element where you choose the form. In any other builder use the shortcode [enform id="…"].

= Does it work with page cache? =

Yes.

== External services ==

Enwebs Form Builder only contacts an external service when you turn on a CAPTCHA in Enwebs Form Builder › Settings:

**Cloudflare Turnstile** – loads Cloudflare's script on pages with a form; when a form is sent, the token, your secret key and the visitor's IP are sent to Cloudflare to check it. Terms: https://www.cloudflare.com/website-terms/ – Privacy: https://www.cloudflare.com/privacypolicy/

**Google reCAPTCHA** – same purpose and flow with Google's script and verification service. Terms: https://policies.google.com/terms – Privacy: https://policies.google.com/privacy

**Links to the developer's websites**
The admin screens show links to enwebs.net (the plugin website and the other free Enwebs plugins), docs.xcodevs.com (the user guide) and dev.xcodevs.com (support and the optional Enwebs Suite Pro add-on). Nothing is sent when these screens load; a website opens only when you click its link.

* enwebs.net - Terms of service: https://enwebs.net/legal/terms-of-service - Privacy policy: https://enwebs.net/legal/privacy-policy
* docs.xcodevs.com and dev.xcodevs.com - Terms of use: https://dev.xcodevs.com/p/terms-of-use - Privacy policy: https://dev.xcodevs.com/p/privacy-policy

== Screenshots ==

1. Form builder.
2. Templates.
3. Entries.

== Changelog ==

= 1.0.5 =
* New name: Enwebs Form Builder (formerly EnForms). Your forms, entries and settings are kept.
* Security hardening: nonce on signed-in submissions and on previews, stricter permission for the builder preview, form output escaped in the shortcode, the block and every page builder.

= 1.0.4 =
* The JavaScript objects for add-ons are now window.enforms and window.enforms_builder.
* Form markup no longer allows iframes.

= 1.0.3 =
* Tested with WordPress 7.2.
* Scheduled tasks are set up once WordPress can load translations, so a fresh activation with WP_DEBUG shows no "translation loading was triggered too early" notice.

= 1.0.2 =
* Submitted values are sanitized as soon as they are read; fields that accept HTML keep only the allowed tags.
* JavaScript data now uses names with the plugin prefix.
* Readme: new "External services" section listing every outside link and service with its terms and privacy policy.

= 1.0.1 =
* Output is escaped where it is printed, following the WordPress.org guidelines.

= 1.0.0 =
* First version.

== Upgrade Notice ==

= 1.0.5 =
New name (formerly EnForms) and security hardening.

= 1.0.4 =
Code tidy-up for add-ons; no changes to your forms.

= 1.0.3 =
Compatibility with WordPress 7.2.

= 1.0.2 =
Security hardening: submitted values are sanitized as soon as they are read.

= 1.0.1 =
Output is escaped where it is printed, following the WordPress.org guidelines.

= 1.0.0 =
First version.
