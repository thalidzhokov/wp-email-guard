=== Email Guard ===
Contributors: thalidzhokov
Tags: email, registration, comments, blacklist, spam
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Blocks registration, comments, and email changes when the address is on the Postalon blacklist.

== Description ==

Email Guard asks the Postalon blacklist whether an address is listed. A listed domain blocks every mailbox on it.

**Switches**

* Site form — registration form on the site
* wp-login.php — WordPress registration form
* Social sign-up — account created from a social sign-in
* Add new user — Users → Add New
* Comments — the comment author's email (account email for a logged-in user)
* Email change — profile and any other update of the account email

All three are on until an administrator saves other values.

If Postalon does not answer, the action is allowed. A definite answer is kept for one day.

Settings require the `manage_options` capability. On Multisite, settings are per site.

The site registration form calls `wp_insert_user()` directly and shows its own generic error. wp-login.php and Users → Add New show “This email address cannot be used.”

Settings: **Settings → Email Guard**.

== Installation ==

1. Upload the `email-guard` folder to `/wp-content/plugins/`
2. Activate the plugin through the **Plugins** screen
3. Open **Settings → Email Guard**

== Frequently Asked Questions ==

= Who can change plugin settings? =

Users with the `manage_options` capability (typically administrators).

= What happens when Postalon is down? =

The action is allowed. The plugin does not ask again for one minute.

= Are existing users removed? =

No. A listed address is rejected on the next comment and on the next email change, when those switches are on.

== Changelog ==

= 1.1.0 =
* Separate switches for the site form, wp-login.php, social sign-up, and Users → Add New

= 1.0.0 =
* Initial release
