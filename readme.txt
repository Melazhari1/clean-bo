=== Clean BO ===
Contributors: melazhari
Tags: admin menu, dashboard, hide menu, back office, declutter
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Hide the admin menu items you do not need, without changing roles or permissions.

== Description ==

Every plugin adds its own entry to the admin menu, and it soon gets hard to find what you use every day. Clean BO adds one settings page where administrators choose which menu items are shown.

* One list with every top-level menu item, including those added by plugins
* A switch for each item, a search field, and Show all and Hide all buttons
* Works with the keyboard and with screen readers
* Loads nothing on the public side of your site
* Removes its data when you delete it

= Good to know =

* The choice applies to all administrators of the site. Other roles see their usual menu.
* Clean BO only hides menu items. It does not block access: a hidden page still opens by its address. Do not use it as a security measure.

= Author =

Clean BO is made by [Mohamed Elazhari](https://melazhari.com). The source code is on [GitHub](https://github.com/Melazhari1/clean-bo).

== Installation ==

1. In the admin, go to Plugins > Add New Plugin and search for "Clean BO", or upload the plugin folder to `/wp-content/plugins/`.
2. Activate the plugin.
3. Open Clean BO in the admin menu, turn off the items to hide and save.

== Frequently Asked Questions ==

= I hid everything. How do I get my menu back? =

The Clean BO page always stays in the menu. Open it, press Show all and save.

= Does it change user roles or permissions? =

No. It only changes what the admin menu shows.

= Can other people still open a hidden page? =

Yes, if their role allows it and they know the address.

= Does it hide submenu items? =

No, only top-level items. Hiding one also hides its submenu.

= Does it collect any data? =

No. It stores one option in your database, the list of hidden items, and contacts no outside service.

== Screenshots ==

1. The settings page: one switch for each menu item.
2. Search to find an item quickly.
3. The admin menu after hiding the items you do not need.

== Changelog ==

= 1.1.0 =
* New: redesigned settings page with switches, search and a counter.
* New: Settings link in the Plugins screen.
* New: all texts can be translated.
* New: the plugin's data is removed when you delete it.
* Fixed: some plugin menu items could stay visible after being hidden.
* Fixed: counters no longer show up in the names of menu items.
* Fixed: the choice for a deactivated plugin is kept until it is active again.

= 1.0.0 =
* First version.

== Upgrade Notice ==

= 1.1.0 =
Redesigned settings page and more reliable hiding. Your current choices are kept.
