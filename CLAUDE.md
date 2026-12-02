# Notes for working on this repo

- Stack: WordPress + WooCommerce (classic cart/checkout shortcodes, not blocks). Custom theme `wp-content/themes/cafe-baagala`, custom plugin `wp-content/plugins/cafe-baagala-core`. All UI text is Hebrew, RTL.
- Business logic belongs in the plugin; the theme only renders. Theme helpers are prefixed `cb_t_`, plugin functions `cb_`.
- The menu calculation exists twice and must stay identical: `cb_menu_calculate()` / `cb_row_quantity()` in `includes/menus.php` and `qty()` in `assets/menu.js`. The server price is the only one that counts.
- Values the business has not confirmed (minimum order, lead time, delivery fees, blocked weekdays) are settings with defaults in `includes/settings.php`, not constants. Keep it that way and list new ones in `docs/open-items.md`.
- Data comes from `data/*.json` via `CB_Importer` (`includes/importer.php`), run by `wp cafe import` or the admin page קפה בעגלא → ייבוא נתונים (batched AJAX, for hosts without WP-CLI). `scripts/build-zips.sh` packs `data/` inside the plugin zip. The import is idempotent (matches dishes by `_cb_legacy_id`, menus and recipes by slug). Old-site dish ids that were duplicates are kept as `aliases`.
- Local dev: `scripts/setup-dev.sh`, then `php -S 127.0.0.1:8080 -t /srv/wp`. In cloud sessions WordPress needs `WP_PROXY_HOST/PORT` and the proxy CA appended to `wp-includes/certificates/ca-bundle.crt` (the script does this). wordpress.org downloads must be allowed in the environment.
- Check every change in a browser at 1280px and 390px wide (no horizontal scroll), and run `php -l` on changed PHP files.
