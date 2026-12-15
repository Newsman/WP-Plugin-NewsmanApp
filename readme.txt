=== NewsmanApp ===
Contributors: newsmanapp
Donate link: 
Tags: newsman, email, subscribers, sync, newsletter
Requires at least: 3.7
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 3.7.46
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html
Languages: English (US), Romanian

Email & SMS marketing for your store: subscription forms, list sync, newsletters, campaigns, automations and analytics via the NewsMAN platform.

== Description ==

[NewsmanApp](https://www.newsman.com) plugin for WordPress allows you to place a newsletter signup form on your blog (widget), to sync your subscribers via API and to send newsletters based on the blog posts via [NewsmanApp](https://www.newsman.com).

This is the easiest way to connect your Blog with Newsman.com. Generate an API KEY in your [NewsmanApp](https://www.newsman.com) account, install this plugin and you will be able to collect and sync subscribers, remarketing and forms.

With the NewsMAN Plugin, you have the power to streamline your email and SMS marketing efforts. This tool enables you to manage subscription forms, contact lists, newsletters, email campaigns, SMS functionalities, smart automations, detailed analytics, and ensure reliable transactional emails - all accessed through the NewsMAN platform, providing you with enhanced marketing capabilities.

# Subscription Forms & Pop-ups:

* Create: Craft visually engaging subscription forms and pop-ups, like embedded newsletter signups or exit-intent popups, strategically capturing potential leads before they leave. Customize these forms with compelling visuals and user-friendly designs to entice visitors effectively.

* Sync: Ensure forms are consistent across multiple platforms by synchronizing them, regardless of the device used. This maintains a smooth user experience and upholds brand consistency.

* Connect to Automations: Seamlessly integrate subscription forms with automated workflows. This enables the activation of welcome emails or specific responses upon form submissions, enhancing user engagement through automated processes.

# Contact Lists & Segments:

* Auto Import Sync: Automate the import and synchronization of contact lists from different sources such as websites, e-commerce platforms, or marketing/sales software. This streamlines data management, ensuring your contact information remains accurate and updated effortlessly.

* Advanced Segmentation: Utilize demographic or behavioral segmentation techniques to better target specific audience segments. Tailor offers or promotions specific to regions based on users' interests and behaviors, enhancing the relevance of your marketing approaches.

# Marketing Campaigns (Email and SMS):

* Mass Campaigns: Send newsletters or promotional offers to a broad subscriber base with convenience. This keeps your audience engaged with regular updates on fresh products or services.

* Segmented & Personalized: Tailor campaigns to resonate individually with subscribers by personalizing content. Address subscribers by name or suggest products aligned with their preferences or past interactions, ensuring personalized engagement.

* Resend to Unopened: Re-engage subscribers effectively by resending campaigns to those who haven't opened the initial email. Modify content to enhance interaction and expand reach, fostering increased engagement.

* A/B Tests: Improve campaign performance by experimenting with various elements such as subject lines, content formats, or visuals through A/B tests. Identify the most effective strategies to refine your approach.

* Fully Automated: Optimize campaign performance through experimentation with various elements like subject lines, content formats, or visuals to identify the most effective strategies.

# Marketing Automation (Email & SMS):

* E-commerce & Non-E-commerce: Automate personalized product suggestions or follow-up emails based on user behavior, enhancing user engagement and providing customized experiences.

* Cart Abandonment & Product Views: Strategically address cart abandonment or showcase related products to encourage users to finalize their purchase journey, reclaiming potential sales opportunities.

* Order Review & Post-Purchase: Gather post-purchase feedback to bolster relationships and refine products/services based on valuable testimonials, strengthening customer satisfaction.

* Extensive Automation Flows: Develop comprehensive workflows triggered by specific user actions. Guide users through diverse touchpoints in their journey, such as onboarding sequences or re-engagement strategies, ensuring a fluid user experience.

# Ecommerce Remarketing:

* Efficient Targeting: Reconnect with subscribers by sending targeted offers or reminders based on their past interactions, amplifying the effectiveness of re-engagement strategies.

* Custom Flows: Personalize interactions by providing exclusive offers or reminders based on users' behavior or preferences, fostering a sense of exclusivity and engagement.

# SMTP Transactional Email & SMS:

* Transactional Emails: Guarantee the prompt and reliable delivery of critical messages, such as order confirmations or shipping notifications, through SMTP. This ensures users consistently receive important communications without delay.

# Extended Email and SMS Statistics:

* Comprehensive Insights: Gain comprehensive insights into open rates, click-through rates, conversion rates, and overall campaign performance. These detailed analytics empower data-driven decision-making, refining future campaigns and enhancing overall performance.

== Installation ==

Automatically:
1. In your WordPress admin panel, go to *Plugins > New Plugin*, search for **NewsmanApp** and click "*Install now*"

Manually:
1. Download the plugin and upload the contents of newsmanapp.zip to your plugins directory, which usually is /wp-content/plugins/.

Composer:
1. The plugin is compatible now with WordPress installations managed by Composer.
For this type of installation please visit the plugin's page on <a target="_blank" href="https://github.com/Newsman/WP-Plugin-NewsmanApp">Github</a>.

Continue with:
- Activate the plugin, NewsmanApp and NewsMAN Remarketing
- Go to Admin > NewsMAN. You can login with NewsMAN via OAuth and automate the flow (API KEY, User ID, Remarketing ID), automated installer.

Widget configuration:

- Log in to your <a target="_blank" href="https://newsman.app">NewsMAN account</a>: Select List -> Settings -> Subscription forms -> Create/Edit form ->  select landing page -> Activate for newsletter subscription -> Select embedded form. Copy paste Shortcode `newsman_subscribe_widget`

- If selected modal window -> Activate for newsletter subscription -> it will automatically be displayed on the website.

- In the block editor, add the NewsMAN Embedded Form block and paste the form ID (a pasted `newsman_subscribe_widget` shortcode becomes this block), or add the NewsMAN Subscribe Form block for a newsletter form rendered by WordPress.

NewsMAN Remarketing

You must be logged out of admin to be able to test Remarketing (forms, events).

NewsmanApp plugin for Woocommerce allows you to track your shop customers.

After the plugin is installed, you will also have: feed products, events (product impressions, AddToCart, purchase) automatically implemented. 

Remarketing Id

Go to Remarketing Tab and paste your NewsMAN Remarketing ID (you can find those in your account section in NewsmanApp - https://www.newsman.com)

== Frequently Asked Questions ==

= Where can i find my NewsmanApp API key and User ID ? = 

Login to your acccount on [https://www.newsman.com](https://www.newsman.com/ "Smart Email Service Provider - Send and track your newsletters") and go to `General Settings -> API Keys`. There is a list of generated API Keys. Generate a new API Key for the WordPress plugin.

== Changelog ==

= 3.7.46 =
* Orders sent to NewsMAN in bulk (the order exports, the daily and monthly recurring exports, the export address and WP-CLI) keep the new NewsMAN rate limit of remarketing.saveOrders (30 calls a minute): one call now carries 1000 orders instead of 200, while the orders are still read from the database 200 at a time; the plugin makes at most 20 of these calls a minute for each NewsMAN account; the export jobs start a few seconds apart.
* When the limit is reached, a background job schedules the remaining orders for later instead of waiting, and a call refused by NewsMAN for its rate limit is tried again a minute later (at most 10 times) instead of the orders being lost. Only "wp newsman send orders" waits, in the terminal. Nothing waits during checkout or any other page request: the order saved at checkout or on a status change (remarketing.saveOrder) is not limited and is sent at once as before.
* WP-CLI: "wp newsman send orders" sends 1000 orders per call by default (--batch-size at most 1000).
* Developers: new filters newsman_export_retriever_send_orders_read_page_size, newsman_export_retriever_send_orders_scheduled_page_size, newsman_export_retriever_send_orders_schedule_spacing and newsman_export_retriever_send_orders_rate_limit; the filter newsman_export_retriever_send_orders_batch_size now sets the orders per call.
* Translations for the new texts. Tests for the change.

= 3.7.45 =
* Fix: a purchase was sent to NewsMAN twice when its first sending failed on the order received page (for example a short loss of connection) and the page was viewed again soon after. The order is now marked as sent once the purchase reaches NewsMAN, and the failed request is taken out of the NewsMAN tracker's retry queue so it is not sent later.
* Tests for the change.

= 3.7.44 =
* Fix: saving the NewsMAN Settings, Remarketing or SMS page no longer empties the options of the sections the page does not show. Before, while a plugin was inactive (Elementor, Contact Form 7, Flamingo, WPForms, Gravity Forms, WooCommerce, Action Scheduler or a courier plugin), saving the page turned off its NewsMAN options (for example "Use Elementor Integration"), and saving the SMS page with Use SMS off emptied the SMS list chosen on the Sync page. These options now keep their values until their section is shown and saved again.
* Developers: new filter newsman_admin_settings_not_shown_form_fields.
* Tests for the change.
* Tested up to WordPress 7.2.

= 3.7.43 =
* New setting Anonymise in NewsMAN when users are deleted (Settings > Subscribe to Newsletter), on by default. Turn it off to unsubscribe the email address of deleted users instead of anonymising it, for example when a cleanup plugin deletes users. Tools > Erase Personal Data always anonymises.
* Multisite: removing a user from a site (Users > Remove, or wp_delete_user() on a network) sends nothing to NewsMAN, the account still exists. Only deleting the account from the network anonymises it, in the list of every site the user belonged to.
* The suggested privacy policy text follows the new setting.
* Developers: new filter newsman_privacy_delete_mode; filter newsman_privacy_unsubscribe_context and action newsman_privacy_unsubscribed for the unsubscribe of deleted users.
* Translations of the new texts in all languages; tests for the changes.

= 3.7.42 =
* Personal data (GDPR): Tools > Erase Personal Data and deleting a user now anonymise the email address in the NewsMAN list (NewsMAN replaces it with an anonymous address), whatever its status there. The phone numbers are still unsubscribed from the NewsMAN SMS list. Unsubscribing (My Account, forms) still only unsubscribes.
* Nothing is sent to NewsMAN when users are deleted because a whole network site is deleted or because WooCommerce deletes inactive accounts (Personal data retention).
* The suggested privacy policy text and the configuration guides describe the anonymisation and how to keep an anonymised email address from being sent to NewsMAN again by a sync.
* Developers: the erase filters and action are now newsman_privacy_anonymise_allow, newsman_privacy_erase_deleted_user, newsman_privacy_anonymise_context and newsman_privacy_anonymised; background actions scheduled by 3.7.41 still run.
* Translations of the new texts in all languages; tests for the changes.

= 3.7.41 =
* Personal data (GDPR): Tools > Erase Personal Data (also used by WooCommerce) now unsubscribes the email address from the NewsMAN list and the phone numbers (account billing phone and order billing phones) from the NewsMAN SMS list, right away and without a confirmation email, also for guests. Deleting a user unsubscribes them too, in the background when Action Scheduler is used; on a network, from the list of each site of the user. An email or phone number that is not on the list is not an error, and a NewsMAN error never stops the deletion.
* Personal data (GDPR): Tools > Export Personal Data now has a NewsMAN section with what NewsMAN keeps about the person (email list and SMS list entries, read from NewsMAN), and Settings > Privacy > Policy Guide has a suggested NewsMAN text.
* Fixed: with "Use Action Scheduler for unsubscribe" on, unsubscribes from the My Account page were queued but never sent to NewsMAN.
* Fixed: when NewsMAN could not be reached, or answered with an error without a code, the plugin treated the answer as a success.
* Fixed: on a network with the plugin network-activated, adding a site stopped with "The link you followed has expired."; new sites are now set up through wp_initialize_site (wpmu_new_blog on WordPress before 5.1).
* Translations of the new texts in all languages; tests for the new features; the configuration guides describe the personal data tools.

= 3.7.40 =
* New WP-CLI commands: wp newsman status (the NewsMAN checks, exit code 1 on a problem), wp newsman export (prints the data NewsMAN reads, read-only), wp newsman send (WordPress subscribers, WooCommerce subscribers or orders to NewsMAN, with --since, --batch-size and --dry-run), wp newsman subscribe and wp newsman unsubscribe (--single-optin or --double-optin, the default comes from Settings) and wp newsman flush-cache. On multisite, choose the site with --url.
* Fixed the count of the last page when WooCommerce subscribers are sent to NewsMAN from a date.
* Translations of the new messages in all languages; tests for the commands; the configuration guides describe the commands.

= 3.7.39 =
* Sites without WooCommerce now have a NewsMAN log: entries are written to the PHP error log of the server (wp-content/debug.log when WP_DEBUG_LOG is enabled), one line per entry starting with [NewsMAN] and the level, at most 2000 characters. The Logging level setting applies, so by default only errors are written. Stores with WooCommerce keep using the WooCommerce logs.
* The NewsMAN API key, authenticate token and export authorization key are replaced with **** in these lines. Developers can turn this log off with the newsman_logger_fallback filter.
* The Logging level setting now says where the log is, with and without WooCommerce.
* Removed a broken image from README.md.
* Translations of the new texts in all languages; tests for the new log.

= 3.7.38 =
* The NewsMAN OAuth page now shows "The connection with NewsMAN could not be completed. Please try again." when NewsMAN returns an error code the plugin does not know; before, no message was shown. The code itself is not shown on the page, it is written to the error log.
* Translations of the new message in all languages; tests for the unknown error code.

= 3.7.37 =
* Add a "Check the remarketing scripts on the storefront" button to the Remarketing row of the NewsMAN page. It loads the homepage, the newest product page and the category page with the most products in the browser and looks for the NewsMAN tracking script and the page view, product view and product list events. Cart, checkout and order confirmation pages are not checked. The scripts are only searched in the page source, never run, so nothing is sent to NewsMAN.
* Administrators still get no remarketing scripts on the storefront. The check adds a random one-time code to the page addresses that shows the scripts only to the administrator who started it, for 10 minutes or until the next check; those pages are not cached.
* The tracking script is found by the site ID of the script NewsMAN provides for the list, not by the Remarketing ID setting.
* A note under the check points to the NewsMAN installation check (newsman.app > Integrations > NewsMAN Remarketing > Check installation), because the source lookup alone does not confirm that tracking works.
* Translations of the new texts in all languages; tests for the check, the one-time code and the lookups.

= 3.7.36 =
* Add a Status section to the NewsMAN page: API credentials (checked with the NewsMAN API), the selected email list, Allow API access, remarketing, the NewsMAN background tasks in Action Scheduler (pending, past due and failed in the last 7 days, with a link to the Scheduled Actions page), WooCommerce and the last time NewsMAN read subscribers, customers, products and orders. Each row links to the page that fixes it. The plugin version, the Reconfigure with Newsman OAuth button, the Widget info and the documentation links stay; the Credentials Status row and the menu descriptions are removed.
* Add the NewsMAN tests to Tools > Site Health > Status: connection (credentials and list, run in the background through a REST route because it calls the NewsMAN API), API access, background tasks (with Action Scheduler) and remarketing (when turned on). Add a NewsMAN section to Tools > Site Health > Info with the plugin version, list ID, settings, background task counts and last exports. The API key is never shown.
* The plugin now records when NewsMAN last read each type of data. The dates start after the update.
* Translations of the new texts in all languages; tests for the status checks, Site Health and the NewsMAN page.

= 3.7.35 =
* Add the NewsMAN Subscribe Form block for the block editor: a newsletter form rendered by WordPress, with the list and segment (default: the Sync list and segment), first name, last name, phone and consent fields that can each be turned on or off, editable texts and an optional Confirmation email Form ID. The opt-in type comes from Settings. Works without WooCommerce, on cached pages (signed form settings, honeypot field and a per-IP limit instead of a nonce) and without JavaScript.
* Add the NewsMAN Embedded Form block, which shows a form created in the NewsMAN account like the `[newsman_subscribe_widget]` shortcode. A pasted shortcode becomes this block.
* Newsletter subscriptions now subscribe again an email that unsubscribed or never confirmed Double Opt-in, like the checkout and My Account: the Subscribe Form block and the Elementor, Contact Form 7, WPForms and Gravity Forms forms marked as "Newsletter form". Other forms only update an existing subscriber, as before.
* Add an optional "Confirmation email Form ID" to each Elementor (Form widget and Atomic Forms), Contact Form 7, WPForms and Gravity Forms form, shown for Double opt-in. When empty, newsletter forms use the Confirmation email Form ID from Settings and other forms send none.
* My Account: the newsletter subscription with Double Opt-in now sends the Confirmation email Form ID and the Sync segment, like the checkout.
* Translations of the new texts in all languages; tests for the blocks, the shared subscribe helper and the confirmation email Form ID.

= 3.7.34 =
* Security: every POST to the Newsman settings pages now needs the nonce. A cross-site request carrying only the Sync page "Refresh lists & segments cache" button, without the form field, ran the refresh (Newsman API calls) without one.
* Security: the OAuth page checks the `manage_options` capability before saving the Newsman credentials, like the other settings pages.
* Security: the export API key and authenticate token are compared in constant time. A key sent as a JSON array or number through API v1 is rejected with error 1001 instead of a server error.
* Fix the OAuth page not showing the error returned by Newsman ("Access is denied", "There are no lists in your NewsMAN account").
* Remove the `?newsman=count.json` export, which was never implemented and only returned an error.
* Add tests for the order received purchase script (shown only to visitors WooCommerce shows the order to, sent once and not lost, run against a fake Newsman tracker in Node.js), the settings pages nonce and capability checks and the OAuth error messages.

= 3.7.33 =
* Theme Cart Compatibility disabled: classic theme cart changes are now detected as well. The WooCommerce AJAX add to cart buttons, the mini cart remove link and the cart page updates request the Newsman cart endpoint once per change, and a page load after a classic add to cart form or a cart page form requests it once when the WooCommerce cart cookies changed. The cart is sent to Newsman only when it changed. The Store API detection is unchanged.

= 3.7.32 =
* Security: fix a stored cross-site scripting vulnerability in the remarketing purchase script on the order received page (CVE-2026-115821). The billing email, phone and names were written into the inline script with HTML escaping only, so a crafted billing name entered at checkout could run script for anyone opening that page. The values are now JSON encoded. The same fix applies to the identify script of logged-in users.
* Security: fix the nonce check of the Newsman settings pages (Settings, Sync, Remarketing, SMS, OAuth), which was skipped when the request carried no nonce at all, allowing cross-site request forgery of the plugin settings.
* Billing and account names are sent to Newsman as typed (e.g. O'Brien), no longer HTML encoded (O&#039;Brien).

= 3.7.31 =
* Reduce the requests made by the remarketing cart tracker when Theme Cart Compatibility is enabled: the Newsman cart endpoint (`?newsman_cart=getCart.json`) was requested on every page view, bypassing the page cache. It is now requested only when the WooCommerce cart cookies (`woocommerce_items_in_cart`, `woocommerce_cart_hash`) show that the cart may have changed, so visitors with an empty cart cause no extra request and an unchanged cart is not requested again on the next page. Cart changes made with AJAX are still always checked. With WooCommerce older than 3.2, without the cart hash cookie, or when the cart cookies are disabled or HttpOnly, the previous behaviour is kept. New filter `newsman_remarketing_cart_cookie_gate`.
* Fix a cart change made while a cart tracker request was in progress (e.g. removing a product) being reported only on the next page view.

= 3.7.30 =
* Fix the `created_at` filter being ignored on the exports built from WordPress users (customer export and the WordPress users subscriber export): the date condition was handed to WP_User_Query in a form it does not understand, so a filtered export returned every user. The from/to/gt/lt/gteq/lteq/eq operators now apply, and an operator that cannot be applied to a date returns API v1 error 1007.
* Add an automated test suite (PHPUnit on the WordPress test library, with WooCommerce when installed) covering the API v1 payload parser, export authentication, list parameters, users/customers/orders/product feed exports, and a GitHub Actions workflow running PHP lint on 7.4-8.4, the WordPress coding standards and the tests. See tests/README.md.
* Complete the German, Spanish, French, Italian, Dutch and Swedish translations.
* Fix a fatal error on PHP 7.4 when the account subscribe form handles a "too many requests" answer from Newsman: the API error class lived in a namespace segment named `Abstract`, a reserved word before PHP 8.0.

= 3.7.29 =
* Fix the order received page exposing an order's email, phone, name and products in the page source (remarketing purchase script) to visitors who are not allowed to see that order. The script is now printed only when WooCommerce itself shows the order: the order key in the URL must match, an order placed from a customer account needs that customer logged in, and a guest order past WooCommerce's email verification grace period needs the visitor's own session or the confirmed billing email. New filter `newsman_remarketing_action_purchase_can_view_order`.
* Fix purchases lost on the order received page for visitors the Newsman tracker had not identified yet (the tracker drops a purchase without a tracking id): the visitor is now identified first and the purchase is sent once identify has completed.
* Fix the order received page reload guard: an order is remembered as sent (localStorage `newsman_purchases_sent`) only after Newsman confirmed it received the purchase, so a failed, blocked or dropped purchase is sent again on the next view instead of being lost. A reload of a delivered order still identifies the customer and sends the page view, but not the purchase again.

= 3.7.28 =
* Declare compatibility with WordPress 7.1.

= 3.7.27 =
* Fix the Contact Form 7 subscriber export returning no rows when the source form is in the Trash: the Flamingo channel is now resolved from the form's own channel term instead of its `post_name`, which WordPress renames with a `__trashed` suffix. The export returned an empty list rather than an error, so the shop silently looked like it had no subscribers.
* Fix doubled names on Contact Form 7 submissions: when the same form field is selected as both **Firstname field** and **Lastname field** (a form with a single "Full name" field), the value is now split on whitespace - the last word becomes the lastname and everything before it the firstname - instead of being sent as both. A value with no space is kept as the firstname.
* Skip Newsman processing for Contact Form 7 submissions made in demo mode or on forms carrying the `do_not_store: on` additional setting, and exclude form-tags flagged `do-not-store` from the subscriber properties - the same rules Contact Form 7 applies before handing a submission to Flamingo.
* Fix the Contact Form 7 "Send as properties" selection not persisting when every field is unchecked; the fields were silently re-enabled on the next save.

= 3.7.26 =
* Exports: fixed sort fields being silently dropped by WordPress. The product export default sort and the explicit `product_id`, `created_at` and `modified_at` sorts now map to orderby keys WP_Query and both WooCommerce order stores actually accept ('ID', 'date', 'modified'); previously the invalid keys were discarded without an error and rows fell back to the non-unique post date, so small-page exports could repeat and skip products.
* Exports: explicit sorts on non-unique columns (dates, name) now append the unique ID as a tie-breaker, in the WooCommerce-backed exports and in the form-plugin subscriber sources, so paginated exports stay stable under any allowed sort.
* Exports: sorting orders and WooCommerce-buyer subscribers by email is no longer accepted (API v1 now returns error 1008 instead of silently ignoring it) — neither WooCommerce order store can order by the billing email. Filtering by email is unaffected.

= 3.7.25 =
* Exports: paginated exports (products feed, orders, customers, subscribers and the form-plugin subscriber sources) now use a deterministic unique-key sort order. Without it, MySQL gives no stable row order between two pages of the same export, so pages could overlap and skip rows and part of the catalog never reached NewsMAN.
* Exports: the send-orders cron "last entities" window now returns the newest orders, as intended, instead of the oldest.
* Remarketing: guest checkout email is now identified for remarketing on both the classic and the Blocks checkout.

= 3.7.24 =
* Cart tracking script: renamed the inline `ajaxurl` JS variable to `newsmanCartAjaxUrl` (block-scoped `const`) to avoid collision with the global `ajaxurl` defined by WordPress and other plugins. When caching/optimization plugins (e.g. LiteSpeed Cache) combine or defer inline JS, the unprefixed name was being overridden, causing the cart poller to fire `GET /wp-admin/admin-ajax.php?t=...` with no `action` parameter and receive HTTP 400.
* Cart tracking script: prefixed all remaining unprefixed global variables with `nzm` (`nzmisProd`, `nzmlastCart`, `nzmfirstLoad`, `nzmbufferedXHR`, `nzmisError`, `nzmstartTime`, `nzmendTime`, etc.) to harden against future collisions with other plugins or themes. The `'lastCart'` sessionStorage key is preserved so previously cached carts remain valid across upgrade.

= 3.7.23 =
* Sync page: the segment dropdown now updates instantly when you change the list, with no page reload, using the cached per-list segment map (same behavior as the form-builder integrations)
* Plugin Check cleanup: added ABSPATH guards to template partials, fixed missing i18n text-domain arguments, added License/License URI headers, renamed the plugin to "NewsmanApp", and converted the WooCommerce HPOS compatibility declaration to a closure
* Refreshed translations

= 3.7.22 =
* Product feed: default stock_quantity to 10 for in-stock products that don't track stock (stock management disabled), instead of null

= 3.7.21 =
* Fix product feed in_stock: derive from WooCommerce stock status (is_in_stock()) instead of tracked quantity, so products with stock management disabled are no longer reported out of stock
* Fix customer.list missing phone: read the billing phone from user meta for WP_User customers
* Normalize exported phone numbers to digits only (strip +, -, ., spaces, parentheses and any other characters)

= 3.7.20 =
* OAuth wizard: show success messages after connecting (credentials saved, integration setup completed, remarketing JavaScript updated)
* Fix "Cannot modify header information" warning and missing redirect on sites without WooCommerce (guard redirect with headers_sent(); add a "Back to Settings" button)
* Remove deprecated commented-out product feed code from the OAuth flow
* Update translations (de, es, fr, it, nl, ro, sv)

= 3.7.19 =
* Bump bundled JS/CSS asset cache-bust versions (NEWSMAN_JS_SCRIPT_VERSION, NEWSMAN_CSS_SCRIPT_VERSION) so browsers pick up the latest tracker/admin assets

= 3.7.18 =
* Cache lists, segments and SMS lists in WordPress transients (1-hour TTL each) with a persistent stale-fallback tier so an API blip never returns an empty dropdown; the **NewsMAN > Sync** page now has a "Refresh lists & segments cache" button that force-refreshes every blog's caches in a multisite-aware loop
* Switch the form-builder segment dropdowns (Contact Form 7, WPForms, Elementor, Gravity Forms) to a single bulk `segment.all?list_id=all` fetch per editor open, with the full per-list map embedded inline so list-change events swap segment options client-side without a round-trip

= 3.7.17 =
* Add Gravity Forms integration — new "Newsman" sub-page under each form's Form Settings menu with per-form list selection, segment, opt-in mode, email/firstname/lastname/phone field dropdowns, and a checkbox list of the form's fields to send as Newsman subscriber properties; submissions on `gform_after_submission` push to the selected Newsman list
* Add Gravity Forms branch to the API v1 `subscriber.list` export — read entries from `wp_gf_entry` joined to `wp_gf_entry_meta`, with compound-field sub-input resolution (e.g. `1.3` for the First Name sub-input of a Name field); routing priority is now Elementor - Contact Form 7 - WPForms - Gravity Forms - WC - WP
* Add a warning to the per-form "Newsman List" field across all five form integrations (Elementor legacy, Atomic, CF7, WPForms, Gravity Forms): "Do not pick the same list as the one configured in Newsman - Sync unless you intend submissions to land in your global newsletter list. To send to that list, turn on 'Newsletter form' instead."
* Document tested versions: Contact Form 7 6.x + Flamingo 2.6.x, WPForms Lite and Pro 1.10.x, Gravity Forms 2.10.x

= 3.7.16 =
* Add "Export Subscribers from Form Submissions" API v1 source for Contact Form 7 (via Flamingo), Elementor Pro (legacy Form widget + Atomic Forms), and WPForms (Pro entries); per-integration toggle plus a Source Form dropdown that lists every form flagged with both "Send to Newsman" and "Newsletter form"
* Add per-form "Newsletter form" toggle, "Newsman Segment" dropdown, and firstname/lastname/phone field markers on all four form integrations (legacy Elementor, Atomic, CF7, WPForms)
* Add admin error notice when more than one form-export source is fully configured — surfaces the priority chain (Elementor - CF7 - WPForms) so a misconfiguration doesn't silently fall through to the wrong source
* Include trashed source forms in the Source Form dropdown with a "[Trash]" suffix — submissions persist after the host form is moved to Trash, so the export keeps working until WordPress auto-purges
* Fix Elementor export retriever: `wp_e_submissions` column is `element_id`, not `form_id`; Atomic Form submissions are keyed by the input widget id, not by `_cssid`
* Skip `subscriber.updateProps` when the props payload is empty, avoiding a no-op API round-trip on every existing-subscriber form submission

= 3.7.15 =
* Add WPForms integration — new "Newsman" tab on the form-builder Settings panel with per-form enable, list selection, email-field dropdown, and a checkbox list of the form's fields to send as Newsman subscriber properties

= 3.7.14 =
* Add Contact Form 7 integration — new "Newsman" tab on the contact form editor with per-form enable, list selection, email-field dropdown (any tag type, not only [email]), and a checkbox list of the form's fields to send as Newsman subscriber properties
* Relocate the shared subscribe helper to `\Newsman\Subscribe\Helper`; rename the helper-level hooks `newsman_elementor_subscribe_*` - `newsman_subscribe_*` so they fire consistently for every form-source integration

= 3.7.13 =
* Add filter and action hooks throughout the Elementor integration so third parties can short-circuit submissions, mutate the email/properties/list_id, customize user-facing error messages, observe lifecycle events, swap list dropdown options, and disable either integration without code changes

= 3.7.12 =
* Add Elementor Pro integration for the legacy Form widget (per-form list selection, per-field properties, email field detection); tested with Elementor and Elementor Pro 3.35.x and 4.x, including forms placed inside Elementor popups
* Add Elementor Pro integration for Atomic Forms (Elementor 4.x); same on/off toggle, list dropdown, and per-field settings as the legacy Form widget

= 3.7.11 =
* Add API v1 error 3002 - throw a specific error when no subscriber export source is enabled

= 3.7.10 =
* Add Theme Cart Compatibility setting; when off, listen to the WooCommerce Store API for cart mutations instead of polling
* Bootstrap the Newsman remarketing cart once per browser session from the current WooCommerce cart when Theme Cart Compatibility is off

= 3.7.9 =
* Add newsletter and order-status SMS checkboxes to the WooCommerce Blocks checkout (classic shortcode already supported)
* Convert retry-wait log messages from microseconds to seconds

= 3.7.8 =
* Detect fetch() based add-to-cart (WooCommerce Blocks / Store API) in remarketing cart tracking

= 3.7.7 =
* Add API v1 endpoint platform.has_products

= 3.7.6 =
* Send platform_has_products=0 in SaveListIntegrationSetup payload when WooCommerce is not installed

= 3.7.5 =
* Use admin-configured order statuses for order save and status sync hooks

= 3.7.4 =
* Block legacy query-string access for API v1 endpoints

= 3.7.3 =
* Add translations for French, German, Spanish, Italian, Dutch, Swedish

= 3.7.2 =
* Add API v1 error 1011 - reject requests when plugin is not active or not configured

= 3.7.1 =
* Fix upgrade remarketing JS flag not set for sites without API key

= 3.7.0 =
* Add remarketing refresh endpoint
* Run get remarketing JS after sending integration setup
= 3.6.0 =
* Hotfix for wp_rand in setup context when automatic installation is used
= 3.5.0 =
* Add API v1 with JSON payload support for all data endpoints
* Add custom SQL query endpoint for advanced data retrieval
* Add platform, integration, server and database info endpoints
* Add customer groups to customer data and subcategories to product feed
* Add inbound webhook handling
* Send integration setup to Newsman API on OAuth connect
* Show plugin version and Newsman logo in admin
* Remove recurring export schedulers in favor of on-demand API fetching
* WooCommerce-specific endpoints now return proper error when WooCommerce is not installed
* Updated Romanian translations
= 3.4.0 =
* Change retargeting URL
* Compatibility with WooCommerce 10.4.0, change wc_enqueue_js into wp_add_inline_script
* Change "Tested up to" from "6.8.3" into "6.9"
= 3.3.5 =
* Minor fix, fix typos
= 3.3.4 =
* Emphasis wording in admin related to export emails from orders
= 3.3.3 =
* Hotfix on setup add my account newsletter endpoint
= 3.3.2 =
* Improved test on setup executed for latest version
= 3.3.1 =
* Fix sameday typo in courier placeholders
= 3.3.0 =
* Add SamedayCourier AWB in SMS messages (from official SamedayCourier Shipping plugin).
* Add FAN Courier AWB in SMS messages (from official FAN Courier plugin).
= 3.2.0 =
* Fix multi-site case. Now the plugin should work with multi-site network.
* Add Cargus AWB in SMS messages (from official Cargus plugin).
* Use getters from order instead of accessing properties in buyers export.
* Minor fix on codding standards
= 3.1.2 =
* Fix query limit set on buyers from orders
= 3.1.1 =
 * Composer package rename but keep the same name for plugin folder
= 3.1.0 =
* Add Romanian i18n and better internationalization
* Add in customer My Account Newsletter Subscription Page
* Add checkbox to allow order status notifications by SMS message. Works on checkout classic.
* Add other general improvements
= 3.0.2 =
 * Change "Tested up to" to "6.8.3"
 * Updated installation documentation
 * Add back settings link in installed plugins admin page
 * Add Text Domain and Domain Path
 * Reverse changelog in readme.txt
 = 3.0.1 =
 * Hotfix on setup. Add initial rows in table wp_newsman_options.
 = 3.0.0 =
 * General improvements and complete code refactoring. NewsmanApp Remarketing plugin was retired. Though, all features were added in the main NewsmanApp plugin.
 * The plugin has to be deactivated and activated if the source is copied manually inside plugins' directory.
 * Multiple admin configurations added. Most of the old admin configurations were kept for backward compatibility.
 * ActionsScheduler is used for some API actions in Woo Commerce.
 * Added comprehensive logging in Woo Commerce.
 * WordPress codding standards.
 = 2.3.7 =
  * Remarketing improvements
 = 1.8.2 = 
  * Patch
 = 1.8.1 = 
  * Patch
 = 1.8 = 
  * Improvements
 = 1.7 =
  * Cron improvements
 = 1.6 =
  * Remarketing improvements
 = 1.5 =
  * Bug Fixes 
 = 1.4 =
  * Bug Fixes 
 = 1.3 =
  * Improvements
 = 1.2 =
  * Sendpress plugin import
  * Woocommerce customers import
  * Small frontend corrections
 = 1.1 =
  * Sync improvements
  * Import subscribers functionality from MailPoet plugin
= 1.0 = 
 * Initial release of the plugin
 
== Upgrade Notice ==

No upgrade yet.

== Screenshots ==

1. Sync settings
2. Settings
3. SMS
4. Remarketing
5. Activation
6. NewsMAN OAuth login
