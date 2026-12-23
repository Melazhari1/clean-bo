# Clean BO

![Clean BO](.wordpress-org/banner-1544x500.png)

A WordPress plugin to hide the admin menu items you do not need, without changing roles or permissions.

![Settings page](.wordpress-org/screenshot-1.png)

## Features

- One list with every top-level menu item, including those added by plugins
- A switch for each item, a search field, and Show all and Hide all buttons
- Works with the keyboard and with screen readers
- Loads nothing on the public side of the site

Clean BO only hides menu items for administrators. A hidden page still opens by its address, so do not use it as a security measure.

## Installation

1. Download this repository into `wp-content/plugins/clean-bo`.
2. Activate **Clean BO** in the Plugins screen.
3. Open **Clean BO** in the admin menu, turn off the items to hide and save.

Requires WordPress 6.0 and PHP 7.4 or later.

## Repository

| Path | Content |
|---|---|
| `clean-bo.php` | The plugin |
| `assets/` | Styles and script of the settings page |
| `uninstall.php` | Removes the saved option when the plugin is deleted |
| `readme.txt` | Text of the WordPress.org page, with the changelog |
| `.wordpress-org/` | Icon, banner and screenshots of the WordPress.org page |

To build the zip for WordPress.org: `git archive --prefix=clean-bo/ -o clean-bo.zip HEAD`

## Author

**Mohamed Elazhari**, [melazhari.com](https://melazhari.com)

## License

[GPL v2 or later](LICENSE)
