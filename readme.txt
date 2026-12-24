=== Smarto Email – Email Builder, WooCommerce Email Customizer & Newsletter ===
Contributors: sshahadatgsm
Tags: email, email builder, email template, newsletter, woocommerce emails
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Design your site's emails in a visual builder: drag and drop blocks, one-click looks, ready templates, live preview and test sends.

== Description ==

https://www.youtube.com/watch?v=95DBYxsN4F4

Smarto Email is a visual email builder inside WordPress. Build an email from rows and blocks, see it the way an inbox shows it, and send yourself a test. Use your designs for the emails of WordPress and WooCommerce, and send newsletters to your own subscribers. No account and no outside service.

= The builder =

* Drag blocks and rows onto the canvas, or click a block to add it under the one you selected
* Type right on the canvas: bold, italic, underline, links and merge tags
* Rows with one to four columns, ready layouts, and a setting to stack columns on phones
* Move, duplicate, copy, paste and delete any block or row
* Save a row or a block with a name and use it again in every email
* A Layers list of every row and block in the email
* Undo and redo, autosave, and keyboard shortcuts
* Versions: look at an earlier version of an email and restore it
* Desktop and mobile canvas

= Blocks =

Heading, Text, Button, Image, Divider, Spacer, Social links, Menu, Image and text side by side, Video, Footer, Posts, Countdown and Table. Each block has its own settings for size, color, alignment and spacing. Images come from your Media Library.

* Social links: 21 networks with dark or light icons
* Video: a picture with a play button that links to your video
* Posts: the newest posts of your site or of one category, filled in when the email is sent
* Countdown: the days, hours and minutes left when the email is sent
* Footer: your company name, address and the unsubscribe link

= Looks and dark mode =

A look sets every color of the email in one click: page, surface, tint, text, accent and lines. Twelve looks are included, and each color can be changed by hand afterward. Pick the font and the width of the email in the same place. An email can have its own colors for readers who use dark mode, and the preview shows them.

= Phones =

Show a row or a block on every screen, not on phones or only on phones. Give a row its own spacing and a block its own text size on phones.

= Conditions =

Send a row only when a merge tag has a value, is empty, is a certain value or contains some text.

= Templates =

Start from a blank email or from one of 20 ready templates, then change anything. Save any email as your own template. Download an email or a template as a file and import it on another site.

= Your brand =

Set your company name, postal address, logo, colors, font and social profiles once. New emails start from them, and the builder has a "Your brand" look that applies them to any email. When your brand changes, apply it to the emails you already designed. Each changed email keeps a version from before.

= WordPress emails =

WordPress sends plain text emails on its own. Switch on your own design for each of them:

* New account, to the user and to the admin
* Password reset
* Password changed, to the user and to the admin
* Email address changed, and the emails that confirm a new address
* Admin email of the site changed
* New comment, and comment waiting for approval
* Privacy requests: confirm a request, personal data export, personal data erased
* Automatic update reports and the site error email with the recovery mode link
* Sign-up and welcome emails of a network of sites (multisite)
* Any other plain text email your site or another plugin sends

Each email has its own switch, a preview with sample values, a test send and a reset. Every email is off until you switch it on, and switching it off brings the WordPress default back.

= WooCommerce emails =

When WooCommerce is active, the order and account emails of your store can use your design too: new order, processing, completed, on hold, refunded, failed, cancelled, invoice, customer note, new account, password reset and the rest. Emails that other plugins add to WooCommerce are listed as well and can use your design around their original content. All are off by default, so the store sends its own emails until you switch one on.

* Order blocks: order items, order totals, billing and shipping address, order extras and the original email content
* Products block: products you choose, or the newest, on sale, featured or best selling products when the email is sent
* Coupon block: a code in a frame with a button
* Order merge tags: order number, date, total, status, payment and shipping method, customer name and email, addresses, customer note and links to the order

= Merge tags =

Put the name and address of your site, your company name and address, the current year, and the name and email address of the person into the subject, the text or a link. A tag can carry a fallback for when a value is empty, for example `{{first_name|there}}`.

= Preview and test =

* Preview on desktop, on mobile and as plain text
* See the size of the email against the limit where some inboxes cut an email off
* Send a test to any address, with merge tags filled with sample values

= Built for inboxes =

Every email is built as table markup with inline styles, a plain text version and a hidden preview text, the way email apps expect it.

= Sending =

Emails go out through the mail setup your site already has. If you use a mail plugin or your host's mail service, Smarto Email uses it too.

Set the From name, From email and Reply-to email of your site on the Settings screen. By default only the WordPress default sender is replaced, and you can choose to use your sender for every email. Each email made in the builder can have its own sender.

= Email log =

* See every email your site sends: recipient, subject, time, and whether it went out or failed.
* Failed emails show the reason the mail system gave.
* Filter by result, search by subject or recipient, and download the log as a CSV file.
* Turn on "Keep the content of emails" to read a logged email and send it again, with its attachments as long as the files are still on the server.
* Choose how long entries are kept. The default is 30 days.
* Get an alert email when an email fails, once an hour at most.

= Tracking =

* Count opens and count clicks, each with its own switch. Both are off until you turn them on.
* The Emails list and the report of each campaign show how many emails were opened and clicked.
* Switch counting off for a single email, or for people who should never be tracked. Subscribers can choose it themselves on the unsubscribe page.
* Everything stays on your site. Only counts and times are stored, nothing about the person or their device.
* Sign-in, password reset and other private links are never changed.

= Newsletter =

* Subscribers and lists, with CSV import and export
* Segments: save a filter of your subscribers by list, sign-up date, source, email address, name, your own fields or a campaign they got
* A sign-up form for any page or widget, as the `[smarto_email_form]` shortcode or the "Newsletter sign-up form" block, with a form builder and a live preview
* Double opt-in: new subscribers confirm their address by email first. You can design the confirmation email yourself.
* Add the WordPress users of your site to your subscribers, limited to the roles you choose
* Campaigns: send an email you built to lists or to a segment, now or at a time you pick
* Campaigns go out in small batches, and you can pause one and go on later
* An unsubscribe link in every campaign, with one-click unsubscribe for mail apps that support it
* A report per campaign: sent, failed, opened, clicked and unsubscribed

= Smarto Email Pro =

Smarto Email Pro is a separate add-on. It adds automations (emails that go out on their own when something happens on your site), code export of an email as HTML or MJML, a template library, and the detail of opens and clicks: when each logged email was opened, the clicks of each link, and segments by opens and clicks. While the add-on is not active, the plugin shows an Automations page and an "Export code" item in the builder that describe these two features. You can hide both under Settings. Everything listed above is part of this free plugin and works without the add-on.

== Installation ==

1. Install and activate the plugin.
2. Open Smarto Email in the admin menu.
3. Create an email, blank or from a template, and design it.
4. Use Preview and Send test to check it.

== Frequently Asked Questions ==

= Do I need an account or an API key? =

No. Everything runs on your site.

= Who can use the builder? =

Administrators. The plugin adds the `smarto_email_manage` capability, which you can give to other roles with a role editor.

= Where are my emails stored? =

In your WordPress database, as a private content type. Nothing is written outside the database.

= Do my WordPress and WooCommerce emails change when I activate the plugin? =

No. Every design is off until you switch it on, one email at a time. Switching it off brings the original email back.

= Does the email log store the content of my emails? =

Not by default. The log keeps the recipient, subject, time and result. The content is stored only when you turn on "Keep the content of emails" on the Settings screen, because emails can hold password reset links and personal details.

= How does tracking work, and is it on by default? =

It is off by default. When you turn on "Count opens", a tiny invisible image is added to HTML emails. When you turn on "Count clicks", links pass through your own site on the way to their address. Counts are stored in your own database and nothing is sent anywhere else. Some mail apps block images and others load them on their own, so read opens as an estimate. Check what the privacy rules that apply to you ask for before you turn tracking on.

= How do I add a sign-up form? =

Put the `[smarto_email_form]` shortcode on a page or in a widget, or add the "Newsletter sign-up form" block in the block editor. The Subscribers screen has a "Sign-up form" tab that writes the shortcode for you, with the fields, the texts, the consent box and the lists you choose.

= What does the plugin store about my subscribers? =

The email address, the first and last name when given, the lists, the status and the times of signing up, confirming and unsubscribing. It is stored in your own database. Subscribers are part of the personal data export and erase tools of WordPress. The address of the visitor's connection is not stored.

= How fast are campaigns sent? =

In batches of 30 emails a minute by default. You can change the number on the Settings screen. Ask your host how many emails you may send per hour and stay under it. Campaigns are sent by the scheduler of WordPress, which runs when your site gets visits.

= The log says an email was sent, but it did not arrive. Why? =

"Sent" means the mail system of your site accepted the email. What happens after that, such as a spam filter or a wrong address, is outside your site.

= What happens to my emails when I delete the plugin? =

They stay, unless you turn on "Delete all data on uninstall" on the Settings screen.

= Can I paste my own HTML? =

No. Emails are built from blocks, and the plugin writes the email markup for you so it stays safe and works in inboxes.

== External services ==

This plugin does not connect to any external service. The fonts and icons of the admin screens are bundled with the plugin, and emails are sent through the mail setup of your own site.

== Screenshots ==

1. The email builder with blocks, canvas and settings
2. Looks: every color of the email in one click
3. Preview on desktop, mobile and as plain text
4. All emails
5. Templates
