# Changelog

All notable changes to SwiftyEdit are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).
Versions are identified by version number and build (see `version.json`).

Security fixes are listed in the release they ship with, not in advance.
See [SECURITY.md](SECURITY.md) for how to report a vulnerability.

## 2.5.0 - 2026-12-08 (Build 26-0245)

### Changed

- Texts are now stored as typed, no longer HTML-encoded. Escaping happens on
  output. This applies to categories, tags, labels, product filters, posts,
  events, snippets, pages (also their versions), products, comments, the
  media library, price groups, user groups, users, carts, orders, wishlists,
  delivery areas, mailbox subjects and RSS feed entries
- The update converts the existing data once. It first saves a copy of each
  table as JSON in `data/backups/`
- Characters like `<`, `>`, quotes and `&` are kept as typed. Before, some of
  them were removed or encoded
- Editor texts of pages, posts, events and products are stored as the editor
  creates them. As before, they are not cleaned with HTMLPurifier
- The update empties the snippet and product caches. They fill up again when
  you save a snippet or product
- Not converted yet: permalinks, short links, redirects, funnel URIs,
  translation URLs and product slugs
- Link fields accept addresses without `https://`. They only allow http(s),
  mailto and tel links
- Prices are checked when you save a product

### For theme and plugin authors

- Themes need no changes. They get all texts in the same encoded form as
  before. This includes the reader functions (`se_get_*`, `se_search_*`),
  the shortcodes, hooks, the navigation cache and `page-values.php` /
  `category-values.php`
- Plugins that read these tables directly now get raw text and must escape it
  on output: `se_categories`, `se_tags`, `se_labels`, `se_filter`,
  `se_posts`, `se_events`, `se_snippets`, `se_pages`, `se_pages_cache`,
  `se_products`, `se_comments`, `se_media`, `se_prices`, `se_groups`,
  `se_user`, `se_carts`, `se_orders`, `se_wishlists`, `se_delivery_areas`,
  `se_mailbox`, `se_feeds`
- Themes with their own `head.tpl` should escape the keywords:
  `{$page_meta_keywords|htmlentities}`
- New: field types per column. A table lists its columns in
  `install/contents/se_*.php` as `$columns` (SQL definition and type). Every
  `insert()` and `update()` brings the values into the format of their type.
  New functions: `se_esc()`, `se_clean_text()`, `se_field_clean()` and
  `se_register_field_types()` for plugin tables
- PHPUnit tests: run them with `composer test`. GitHub runs them on every push
  and pull request (#439, #447 - thanks @codedbyfj)

### Fixed

- Pages restricted to user groups: visitors who were not logged in could see
  some of them. This affected pages with more than one group and pages whose
  group was deleted or renamed. Members got "no access" instead. Now only
  logged-in members of an existing group get in. A page can also hold more
  groups now (1000 characters instead of 50). On MySQL the update widens the
  column
- Order mail: escaped markup in an address could turn into active HTML.
  Addresses are stored as plain text now
- Search: pages, products, posts, events, comments, users, orders and the
  image picker find texts with umlauts, `&`, `<`, `>` or quotes again
- User groups: the form showed name and description encoded twice. Each save
  encoded them again
- Users: the ACP form, list and live search showed some values encoded twice.
  Profile forms no longer remove tags from names and addresses
- Comments: line breaks are kept, also after editing in the ACP. The ACP no
  longer shows `<br />` as text. Tags in a comment are kept as text instead of
  being removed. Long texts are cut by characters, not bytes
- Media library: `$`, `` ` ``, `{` and `}` are no longer removed
- Products: a variant title taken from the product title is escaped in the
  variant list. "No delivery time" is stored as `0`
- Snippets and products: the cache holds the saved data, not the form input
- Pages: the API returns the canonical URL and several thumbnails correctly.
  In older installations, saving a page no longer fails in development mode
  (old column `page_addon_string`)
- Link posts: the redirect and the API no longer use encoded URLs (`&amp;`)
- Posts and events: a meta description taken from the teaser no longer shows
  `&amp;` instead of `&`
- Product filters: slugs stay the same as long as the title doesn't change.
  New slugs are made from the plain title (`groesse` instead of
  `gr-ouml-szlig-e`). They keep uppercase umlauts (`oeko`) and accents, and
  titles with emoji no longer get the slug `unknown`
- Tags: existing tag URLs stay the same. Changing only the case of a tag keeps
  its URL
- Tag pages: the page title was escaped twice in the browser tab
- RSS feed: links with `&` are no longer encoded twice. A teaser with `]]>` no
  longer breaks the feed. On MySQL a second feed entry failed and long teasers
  were cut. The update fixes the table
- Delivery areas: older names showed codes like `&#039;` in the list
- Default theme: the keywords meta tag and wishlist names are escaped. Quotes
  in them broke the output
- Shortcodes: `[image=…]` shows the image again. `[image=…]` and `[file=…]`
  use the template of the `default` theme if your theme has none. An unknown
  file name shows nothing instead of an error (#434, #443 - thanks @codedbyfj)
- Shortcodes: `[snippet=…]tpl[/snippet]` works again. Titles and links are no
  longer escaped twice, and the snippet text is shown as HTML (#435, #444 -
  thanks @codedbyfj)
- Default theme: product option values and the teaser field in the page and
  category form are escaped. A quote or `<` in them no longer breaks the page
  or the form (#436, #445 - thanks @codedbyfj)
- Permalinks: pages with `,` `@` `%` `&` or `'` in the permalink could be
  saved but not opened. These characters are now removed when saving. Affected
  pages work again after they are saved once (#438, #446 - thanks @codedbyfj)

## 2.4.1 - 2026-12-08 (Build 26-0244)

- Product editor: a warning below the slug field shows other products that use
  the same slug in the same language (the shop can only show one of them under
  that URL), with links to them. It is checked when the editor opens and while
  typing. Variants share the slug of their main product on purpose and don't
  count
- The "Double Slugs" check in the product list only shows real conflicts now:
  products of different families with the same slug in the same language.
  Variants with the slug of their main product and the same slug in another
  language are no longer listed
- Product page of a main product: themes get the lowest price of the whole
  product family, also when all prices are the same, e.g. to show it as main
  price when the main product itself can't be bought. New variables
  `$product_lowest_price_tag` (formatted like `$product_price_tag`),
  `$product_lowest_amount`, `$product_lowest_unit` and
  `$product_price_is_from` (the family has more than one price);
  `$product_lowest_price_net` and `$product_lowest_price_gross` are now
  always set on main product pages. Custom themes that show a "from" price
  with `{if $product_lowest_price_gross}` should check
  `{if $product_price_is_from}` instead

## 2.4.0 - 2026-12-04 (Build 26-0242)

- SQLite: the three database files (`content.sqlite3`, `user.sqlite3`,
  `posts.sqlite3`) are merged into one file, `data/database/swiftyedit.sqlite3`.
  Existing installations are merged automatically on the first request after
  the update, the old files are only read and stay in place until they are
  deleted under Settings > Database. If the merge fails, the site keeps
  running on the old files and the dashboard shows the reason. `$db_content`,
  `$db_user` and `$db_posts` still work, they are the same connection now (as
  with MySQL). The constants `CONTENT_DB`, `USER_DB` and `POSTS_DB` are
  deprecated and all point to the new file
- New option `$se_send_mails` (in `data/config.php`) for test and demo
  installations: with `$se_send_mails = false;` no e-mails are sent. Each mail
  is logged (subject, no address) and reported as sent, so registration,
  checkout etc. go on as usual. The test mail in the settings says that sending
  is switched off, 2FA codes by mail report a failure
- New global filter hook `mail.send`: plugins can change every mail sent via
  `se_send_mail()` (recipient, subject, message, admin copy) or stop it by
  returning `false`
- New backend hooks `page.deleted`, `post.updated` and `post.deleted`. They
  fire on every save or delete (no checkbox in the editor), the deleted hooks
  pass the row from before the deletion so plugins can still get its URL
- New option `$se_protected_accounts` (in `data/config.php`), e.g.
  `['demo']` for a login shared on a demo installation: the password, e-mail
  address, username and two-factor authentication of these accounts can't be
  changed, neither in the profile nor by an administrator, and they can't be
  deleted or reset by mail. Required 2FA is skipped for them while they have
  none
- `$se_limit_uploads_dir` (in `data/config.php`) now works: the storage space
  for uploads in the backend in MB. Counted are the media library and the
  galleries, an upload that would exceed it is refused with a message
- Shop: the mini cart and the checkout take price, tax, minimum/maximum amount
  and volume discounts from the current product data instead of the price
  stored when the item was added (the stored price is the fallback). Line
  values are rounded to cents and the totals are the sum of the lines, so mini
  cart and checkout show the same amounts. New functions
  `se_get_cart_item_price()` and `se_calc_cart_line_price()`. The product list
  shows the right net/gross label again
- The product list calculates its prices (including the "from" price of
  variants) with `se_get_product_price_tag()`, like search and wishlist.
  The function now also returns `price_tag_net`, `price_tag_gross` and
  `price_tag_tax`
- Shop: the "from" price follows one rule everywhere. It is shown whenever a
  product and its variants have more than one price (variant prices or volume
  discounts), and only then. Before, the list skipped it when the main product
  was the cheapest, and the variants box on the product page showed it even
  when all variants cost the same. The page of a variant shows only the price
  of that variant, without a "from" price for the whole product. The amount
  and unit next to a "from" price are those of the product that has the
  lowest price, so the base price matches. A product with a price group no
  longer counts its own price fields towards the lowest price. New function
  `se_get_product_price_range()`, `se_get_product_price_tag()` also returns
  `product_amount` and `product_unit`
- Search: the arrow keys move between the search field and the results,
  Escape goes back to the field. The dropdown on the search page closes on a
  click outside of it. A query that is too short shows a message on the
  search page (`$search_msg`, custom themes can print it in
  `searchresults.tpl`)
- Shop: new field "Required products" (tab Cross-selling) for products that
  are needed to operate or use a product, e.g. a charger or a battery. They
  are shown on the product page (optional custom heading) and as a hint in
  the cart while they are missing, with a button to add them. The hint never
  blocks the order. Any variant of a required product counts. Add-on-only
  products can be required too: they appear in the add-on list on the
  product page (marked, not pre-selected) and are attached as an add-on of
  the item in the cart. New columns `product_requires` and
  `product_requires_label`, new functions `se_get_product_requirements()`,
  `se_get_required_addon_ids()` and `se_add_required_addon_to_cart()`.
  Custom themes can show the hint via `$show_requires` (product page) and
  `$item.requires_missing` (`shopping_cart_table.tpl`)
- Shop: EU guarantee labels (Regulation (EU) 2025/1960, applies since
  2026-09-27 to sales to consumers). The notice on the legal guarantee is
  picked from the media library in the shop settings, shown in full in the
  cart above the order button and attached to the order confirmation. A
  manufacturer's durability guarantee label can be picked per product (new
  column `product_guarantee_label`) and is shown as a thumbnail on the product
  page and in the cart. The core ships no label graphics, shop owners upload
  the official files themselves; without a selection nothing is shown, so
  B2B-only shops are not affected. `se_send_mail()` takes file attachments as
  a new optional parameter, new functions `se_shop_label_image()` and
  `se_media_image_paths()`. Custom themes can show the labels via
  `$warranty_notice`, `$item.guarantee_label` and `$product_guarantee_label`
  (partials `shopping_cart_warranty_notice.tpl` and
  `product_guarantee_label.tpl`)
- Product editor: the help for the Variants and Cross-selling tabs sits in the
  tab bar and opens the matching docs section, the docs list all four
  cross-selling columns. The product picker in the Cross-selling tab stays in
  view while scrolling. Volume discounts and translation URLs are accordions
  like in the other edit forms and open when values are set. The
  manufacturer price gets a gross field and converts like the other prices
- Product editor, Filter tab: a category select replaces the toggle buttons,
  which got out of sync for groups in several categories. By default it shows
  the groups of the categories ticked in the sidebar and follows changes
  there, groups set to "all" are always shown. Groups without a category are
  only listed under "All categories", with a hint that the shop doesn't show
  them. Each group shows its categories or "All categories". Filter values
  are selectable chips
- Shop: on product pages set to all categories, the filter groups of single
  categories are shown again. Before, only groups set to "all" appeared
- Products, blog posts and events: in the category list the whole row is the
  toggle, the checkbox is hidden
- Product list: the variants button no longer overlaps the categories
- Page editor: tabs reordered and renamed (Content, Navigation, URL, SEO,
  Plugins, Theme, Modules), the Info tab is gone. The Navigation tab shows the
  page role as cards and the parent page next to the "insert after" list, the
  developer fields (ID, classes, priority) and the redirects are collapsible.
  The SEO tab has switches for index/follow and further robots rules as chips.
  Tags and type of use moved to the sidebar, the save buttons stay at the top.
  In the Modules tab, events and products exclude all other post types again
- New header card at the top of the edit forms with title, status, language,
  URL, a view link and a back button: pages, snippets, products, events,
  categories, blog posts (with post type picker), users and the shop features,
  options and filters. The price group form gets a heading and a close button.
  The language select looks the same in all edit forms
- Labels in the edit forms are selectable chips with a color dot
- Edit form sidebars (pages, blog posts, events, products, categories,
  snippets) are more compact: status, comments, votings, priority, template,
  type of use and page password show an icon instead of a visible label (the
  label stays for screen readers and as tooltip). "Fixed on top" is a star
  toggle next to the priority field instead of a checkbox
- Image picker: thumbnails with search, sorting and an upload button. A click
  (or Enter/Space) adds an image to the drop zone, next to drag and drop.
  Newest images are listed first
- Accordions in the backend use the card background, so form fields inside
  them stay visible in dark mode
- The empty TinyMCE promotion container is hidden in the backend
- Frontend login: after a failed attempt the login form gets a valid CSRF
  token right away, so the next attempt no longer fails with a token error.
  The error is shown in the login box itself, reloading the page no longer
  ends on the bare status box
- Personal settings (user menu > Settings): the presets for new products
  offer the status "Invisible" as well. The page is built like the settings
  pages, with a help text from the docs next to each section (presets and
  two-factor authentication)
- Docs: registration rules (users), personal settings with the presets for
  new products, and the rules for SQLite fallback migrations
- Update `twig/twig` to 3.31.1 (minimum version raised). It fixes several
  vulnerabilities in the Twig sandbox; SwiftyEdit does not use the sandbox,
  but `composer audit` no longer reports them
- Update `smarty/smarty` to 5.9.1 (minimum version raised)
- Update `symfony/yaml` to 7.4.25
- Update `phpstan/phpstan` to 2.3.7 (development only)

## 2.3.0 - 2026-11-14 (Build 26-0237)

- New backend dashboard: a 30-day activity grid per area with a history of the
  edited items, including changes to users by an administrator, plugins,
  "Alerts" (missing pages, CSRF errors, account locks, failed logins), new
  users, system information with update check, caches and OPcache. The lists
  of recent items are replaced by the history. The full log is available at
  `/admin/dashboard/log/` (right: sensitive files)
- Favorite plugins: a star on the addons page marks a plugin as a personal
  favorite of the logged-in user. Favorites are listed first, the plugin list
  on the dashboard gets a "Favorites" filter
- New section colors in the backend, snippets get their own color. Headings use
  a neutral color instead of the primary color. Hovered rows in tables and
  lists get darker in dark mode instead of lighter
- Log content changes in a structured way: `se_logs` gets the columns
  `action`, `object_type`, `object_id`, `object_key` and `object_label`.
  Pages, snippets, posts, products, events and media are logged with the new
  function `se_log_content()`, including snippet saves, uploads and media
  edits. `record_log()` stays unchanged for plugins, `se_log_event()` is new
- Log failed logins and account locks
- Keep log entries for 90 days instead of 30, independent of the number of
  entries. Log entries are escaped on output
- Log entries no longer contain changed mail addresses, deleting a user removes
  the name from the log
- Password rules for new passwords (registration, password reset, profile,
  backend and installer): at least 10 characters (`$se_password_min_length`
  in `data/config.php`), at most 72 bytes, not on a list of common passwords,
  at least 4 different characters and not the same as the username or e-mail
  address. The forms show the requirements and check them while typing.
  Existing passwords are not affected, the login does not check the rules.
  New function `se_password_check()`
- Structured data: every page gets schema.org data as JSON-LD (`WebSite`,
  the organization, `WebPage` or the page type chosen in the page editor,
  `Product`, `BlogPosting` and `Event`). Settings > General has a new section
  "Organization" (type, name, country, profiles). Themes print `$json_ld` in
  the head of `index.tpl`, plugins can change the data with the filter
  `structured_data.graph`. Themes that set `$page_json_ld` themselves replace
  the core data completely
- New hook `user.deleted` with a snapshot of the account data before the
  deletion (without password and 2FA secrets)
- Migrate the Backend from inline PHP to Twig templates
- Remove the unused package `guzzlehttp/guzzle` from the core. Plugins that
  need an HTTP client (or PSR-7/PSR-17/PSR-18 implementations) must ship it
  in their own `vendor/`
- Remove the bundled PayPal plugin `se_paypal-pay` and the PayPal SDK
  (`paypal/paypal-server-sdk` with its `apimatic` packages) from the core.
  PayPal is now available as the plugin `paypal-pay` in the plugin catalog,
  which ships its own SDK. To switch: install `paypal-pay`, click
  "Take over data & switch" in its settings, then delete `se_paypal-pay`.
  Settings and existing orders are taken over. Until the old folder is
  deleted, the core ignores `se_paypal-pay` (PayPal is then not offered at
  checkout)
- Fix a fatal error (status 404 with an empty page) for unknown URLs below a
  page with a blog or product list, if the 404 page uses another theme that
  does not have the layout of that page. The 404 page now always uses its own
  layout and loads the CSS and JS of its own theme
- Show why a password was not changed in the profile and in the backend
  instead of a general error or no message at all
- The backend idle timeout (Settings > Users, "ACP Session lifetime") is now
  taken from the setting alone and kept between 300 and 43200 seconds, it no
  longer falls back to `session.gc_maxlifetime`. New installations use 1800
  seconds (was 86400). Existing values above 43200 count as 43200 - lower the
  setting to log out idle backend sessions sooner
- A clock next to the user name in the backend shows the remaining idle time
  (green to red, the time left in a popover), a click keeps the session alive.
  Every backend request resets the timer, open backend tabs share it. Fixes
  the automatic logout of admins who only worked with requests that did not
  reload the page
- The TinyMCE image and link lists and the backend image widget check the
  session lifetime, the idle timeout and the account like all other backend
  requests
- The maintenance access code is compared strictly, changing the code ends
  earlier access
- The shop only returns to a saved filter URL on the same site
- Fix double-encoded umlauts and special characters (e.g. `&uuml;`) in the
  meta title and description of products after rebuilding the product cache
  in the dashboard. They showed up in the page title, meta description and
  structured data of product pages. Rebuild the product cache once after
  the update
- The addon list no longer shows a question mark in the header of plugins and
  themes without an update source (e.g. not installed from the catalog), so
  it can't be confused with the help button. If the update check fails, a
  warning sign with an explanation is shown instead
- Update `symfony/yaml` to 7.4.23
- Update `phpstan/phpstan` to 2.3.5 (development only)
- The backend and default theme builds write `dist/THIRD-PARTY-LICENSES.txt`
  with the license texts of all bundled npm packages

## 2.2.1 - 2026-10-27 (Build 26-0229)

### Fixed

- **Composer:** the package `swiftyedit/swiftyedit` in version 2.2.0
  contained an earlier build (26-0225) without the last changes of 2.2.0
  (e.g. "Compact database" and the removal of surplus page versions).
  2.2.1 brings Composer installations to the full state of 2.2.0. Installations
  updated in the backend already have it; there are no further changes.

## 2.2.0 - 2026-10-27 (Build 26-0228)

### Added

- **Delete user accounts in the backend** (user editor, new tab "Account",
  which also holds the 2FA reset). Accounts are not removed from the
  database, so their id is never reused: the personal data is removed and
  the account is marked as deleted. Orders are kept (retention duties),
  comments are anonymized (or deleted, if chosen), wishlists, carts, trusted devices, event
  confirmations, group memberships and page authorizations are removed, API
  keys are deactivated. The user name stays reserved for 180 days. The own
  account and the last account with the right to manage users can't be
  deleted. Deleting the own account in the frontend profile follows the
  same rules; it is not possible for accounts with backend access or with
  open orders. Content the user wrote (pages, posts, products, events)
  stays.
- **Price groups** can be deleted, as long as no product uses them. The list
  shows net and gross prices.
- **Order e-mails:** the product tables come from templates of the theme
  (`templates-mail/order-products.tpl`, `order-products-row.tpl`,
  `order-request-products.tpl`, `order-request-products-row.tpl`, with the
  default theme as fallback) and know the new placeholders
  `{price_gross_single}`, `{price_gross}` and `{options_comment}`.
- **Embeds:** `$se_embed_hosts` in `config.php` lists the sources whose
  iframes are kept when editor content is cleaned (default: YouTube,
  youtube-nocookie, Vimeo, Google Maps, OpenStreetMap). Add more in
  `data/config.php`, as a host or a host with a path. Used for categories
  for now (see Changed).
- **Updates:** `$se_backend_updates = false;` in `data/config.php` switches
  off downloading and installing updates in the backend, e.g. if you deploy
  by hand. New versions are still shown.
- **Folder permissions:** `SE_DIR_PERMISSIONS` (default `0755`) for folders
  SwiftyEdit creates; change it with `define('SE_DIR_PERMISSIONS', 0775);` in
  `data/config.php`.
- **Plugins:** backend endpoints of plugins can call `se_acp_guard()` for the
  same session checks as the core.
- **Compact database** (Settings › Database, SQLite only): shows the size
  and the free space inside each database file and compacts them
  (`VACUUM`). The site is locked for writing while it runs, and it needs as
  much free disk space as the largest file.
- `SECURITY.md` is part of the release.

### Changed

- **Login:** accounts are locked after 5 failed logins in a row by default
  (`$se_failed_logins_limit`, before: off). The lock starts at 1 minute and
  doubles with every further failed attempt, at most 60 minutes; the owner
  gets a mail with an unlock link. Set another value or switch it off
  (`$se_failed_logins_limit = null;`) in `data/config.php`.
- **Login lock:** the unlock link in the e-mail is valid for one hour and only
  unlocks the account after clicking a button, so link previews and mail
  scanners no longer unlock it by just opening the link. Links from older
  e-mails no longer work; the next lock sends a new one.
- **Sessions:** the session cookie is set with `HttpOnly`, `SameSite=Lax`
  and, on https, `Secure`; unknown session ids are no longer accepted.
  Existing sessions keep their old cookie until the browser is closed.
- **Security headers:** SwiftyEdit sends `X-Content-Type-Options`,
  `Referrer-Policy` and `Permissions-Policy` (camera, microphone and
  geolocation off) itself, so they also work with nginx or Caddy. The
  backend can only be framed by itself (`frame-ancestors 'self'`).
- **Forms:** a missing or invalid CSRF token (usually an expired session)
  shows a short message with HTTP 403 instead of silently redirecting to
  the homepage, and is written to the log.
- **Errors:** serious PHP errors (fatal, parse, uncaught exceptions) are
  written to the PHP error log in production instead of being suppressed.
  They are still not shown on the page.
- **Backend:** uploads (media, branding) check the same session rules as the
  rest of the backend: maximum lifetime, idle timeout and account changes
  (new password, withdrawn rights). Uploading a logo, thumbnail or favicon
  requires the "system settings" permission.
- **Categories:** teaser and text are cleaned when saved (HTMLPurifier) -
  scripts, event handlers and `javascript:` links are removed, iframes are
  only kept for the sources in `$se_embed_hosts`. Existing texts change only
  when they are saved again.
- **Page passwords** still stored as MD5 are replaced with a secure hash
  the next time a visitor enters the right password.
- **Folders** created by SwiftyEdit get permissions `0755` instead of `0777`.
- **Files:** `data/site_secret.php` is written with permissions `0600`
  (existing files are adjusted). If it can't be written, the dashboard shows a
  warning.
- **Shop filters:** the counts in the filter sidebar are calculated with the
  product list and take the active filters of the other groups into account.
  Themes use `{$item.count}`; the endpoint `/xhr/se/counter/?filter=` is
  deprecated, but still works for custom themes.
- **Products** can't get a release date in the future any more (it would hide
  the product) - use the status to hide a product. Empty or future dates
  become the current time.
- **Product editor:** release date, comments and votings are collapsed at the
  bottom of the sidebar, with their current value shown. The product list in
  the backend works better on small screens.
- **Backend design:** flatter nested cards with fine borders.
- **Backend:** the URLs of the backend's CSS and JavaScript files carry a
  version, so browsers load the new files after an update instead of using
  cached ones.
- **Default theme:** the logo in the header keeps its size (at most 5rem
  high, 16rem wide) and the title takes the remaining width.
- **Themes - templates changed:** custom themes with an own copy should update
  it.
  - `header.tpl` - logo column and `.header-logo` class.
  - `sidebar-filter.tpl` - uses `{$item.count}` instead of one request per
    filter item.
  - `templates-mail/order-*.tpl` - new (see Added); without them, the default
    theme's files are used.
  - `php/tinymce-links.php`, `php/tinymce-images.php` - see Fixed.
- **Database:** new columns `user_unlock_expires`, `user_deleted_at` and
  `user_deleted_nick` in `se_user` (added automatically by the update). New
  installations no longer create the unused column `ba_sales_tax_id_number`.
- Updated translations and npm dependencies.

### Fixed

- **Page versions:** the "number of page versions" setting (default 25) is
  applied again - older versions of a page are removed when it is saved.
  Since 2.0 every version was kept, so the content database could grow to
  hundreds of MB. The update removes the surplus versions once; to make the
  database file smaller afterwards, use "Compact database" (Settings ›
  Database) - otherwise SQLite reuses the freed space for new data.
- **Deleting products and posts:** the XML sitemap is now updated when a
  product or a post is deleted in the backend. Deleting a product also
  removes the cache files of the product and its variants and updates the
  slug map - with the product cache switched on, a deleted product was
  still shown under its URL.
- Password protected pages with a list of products, posts or events showed
  the list (and comments) without the password - only the title changed.
  They now show the password form until the right password is entered.
  The password protects the page, not the entries themselves: products and
  posts stay reachable through search, other pages and the API.
- Comments: the comment endpoint didn't check whether comments are switched
  on for the page, post or product, so they could be read and written for
  any entry by id - including drafts and password protected pages. It now
  checks the comment setting of the entry, its visibility and the page
  password. Answers must belong to the same entry as the comment.
- The page and image lists for the editor (`tinymce-links.php`,
  `tinymce-images.php` in the default theme) were also delivered to logged-in
  frontend users, not only to administrators.
- Categories: the hash and the image paths were taken from the form
  unchecked. The hash of an existing category can no longer be changed.
- The backend user form showed the tax number and the VAT ID number, but
  didn't save them.
- Product editor: the votings setting showed the wrong value.
- Logout: a POST without form fields logged out without a CSRF token.
- The rate limit files in `data/cache/ratelimit/` were never removed; files
  older than one day are now cleaned up.
- File lists skip all hidden files and folders (names starting with a dot,
  e.g. the new `.htaccess` files in the upload folders), not only
  `.DS_Store`.

### Manual updates

The installer or the update in the backend writes the `.htaccess` files of
the upload folders (`assets/images`, `files`, `avatars`, `galleries`) and
renews the core block in `public/.htaccess` (e.g. passing on
`HTTP_AUTHORIZATION`, the `avatars` alias). After a **manual** update:

- open `/install/` once, so the `.htaccess` files of the upload folders are
  written and the database is updated,
- compare the core block in `public/.htaccess` with
  `install/contents/_htaccess.txt` and replace it if it differs.

## 2.1.2 - 2026-10-16 (Build 26-0224)

### Added

- **Sessions:** every login ends after a fixed time, however active the
  session is - 12 hours by default, `$se_session_max_lifetime` in
  `data/config.php` (`0` = no limit).
- **Two-factor authentication:** after 10 wrong codes, the second factor of an
  account is locked for 5 minutes; every further wrong code doubles the lock
  (at most 24 hours). A correct code resets the counter, trusted devices can
  still log in. The user management shows until when an account is locked;
  resetting 2FA removes the lock.
- **.htaccess:** a section "User rules before SwiftyEdit" at the top of
  `public/.htaccess` for own redirects and rewrites - rules after the core
  block never apply to SwiftyEdit URLs. Updates add the section to existing
  files.
- **.htaccess:** `$se_update_htaccess = false;` in `data/config.php` keeps
  updates from touching `public/.htaccess` (e.g. if it is managed elsewhere).
- **Upload folders:** the installer and every update write a small
  `.htaccess` into the upload folders (`assets/images`, `files`, `galleries`,
  ...) that blocks scripts and protects SVG files opened directly - also if
  `public/.htaccess` is outdated. **After a manual update, open `/install/`**
  so the files are written.
- **Help window:** plugins and themes can ship their own documentation
  (`readme.md` or `docs/{lang}/*.md`, sorted by the front matter `priority`).
  The help window then shows only the docs of that plugin or theme, and the
  addon and theme lists get a help button. Plugin pages show the plugin name
  with a help button next to the breadcrumb.

### Changed

- **Two-factor authentication:** the setup at login always starts with a code
  sent to the stored e-mail address; the method is chosen afterwards (with
  the e-mail method, the setup is done right away). This needs working
  e-mail delivery - otherwise another administrator or `$se_2fa_bypass`
  helps.
- **Two-factor authentication:** after a password reset with the "forgot
  password" link, the next backend login of an account with codes by e-mail
  needs one of its recovery codes. Keep them also with the e-mail method.
- **Backend accounts** can no longer change their e-mail address in the
  frontend profile - only in the backend.
- **Sessions:** a new password, withdrawn rights or a deactivated account end
  all other sessions of that account - in the backend and in the profile,
  cart, checkout, orders, wishlist, comments and votings right away, on
  other frontend pages within 5 minutes. Changing the own password keeps the
  current session.
- **Logout** only works with a button (POST with CSRF token). Opening
  `/logout` or `?goto=logout` shows a confirmation instead of logging out
  directly, so own links keep working.
- **Login:** with the login form switched off in the settings, the frontend
  login is switched off completely (the backend login and "forgot password"
  are not affected).
- **Login:** after too many failed logins, the counter decreases again over
  time (one attempt per 10 minutes), so single attempts can't keep an account
  locked permanently.
- **Login:** older password hashes are renewed at the next login.
- **Votings and guest lists** follow the setting of the entry (off,
  registered users only, everybody) - also for direct requests.
- **Anonymous votes and guest list confirmations:** the stored hash of the
  visitor's IP address is removed after 90 days; the vote keeps counting.
- **Updates:** the core block of `public/.htaccess` is still replaced, but the
  previous file is saved to `data/backups/` first, and the update page shows a
  note if the core block changed or the file had no SwiftyEdit markers
  (previously it was overwritten without a backup).
- **Addons:** loading addon files from other servers allows fewer address
  ranges, connects to exactly the checked address and limits the size
  (ZIP 50 MB, info.json 1 MB).
- **Backend:** the writers for users, groups, blog posts, events and products
  only take known form fields.
- **Backend design:** a lightly tinted background, calmer button colors and a
  new outline button style, used in the addon list.
- **Themes - templates changed:** custom themes with an own copy should update
  it.
  - `statusbox.tpl` - the logout entry is a small form now (`$hidden_csrf_token`).
    An old copy still works, with the confirmation step.
  - `loginbox.tpl` - the "stay logged in" checkbox is gone (see Removed).
  - `profile/change-mail.tpl` - new variable `mail_change_blocked`; backend
    accounts see a note instead of the form.
- **Database:** new columns `user_2fa_failed`, `user_2fa_locked_until`,
  `user_2fa_mail_blocked` and `user_failed_login_time` in `se_user` (added
  automatically by the update).
- **Files:** SwiftyEdit creates `data/backups/` (backups of `.htaccess`).
- Updated translations.

### Removed

- The "stay logged in" checkbox of the frontend login. It never kept anybody
  logged in. `$label_remember_me` is no longer assigned; the table
  `se_tokens` is no longer created, its rows are deleted by the update.

### Fixed

- Two-factor codes (app, e-mail and recovery codes) could be used twice by
  parallel requests.
- A request to `/xhr/se/login/` without a form caused an error 500.
- Folder names on the update page were not escaped.
- Saving an event set its release date to "now"; the field now shows the
  stored date.
- Saving a product emptied values that are not part of the form, e.g. the
  view counter, the download counters of attachments and notes.
- Guest lists: on MySQL, the same visitor could confirm several times.
- Settings › User: internal 2FA columns were offered as required fields for
  the registration.

## 2.1.1 - 2026-10-13 (Build 26-0223)

### Added

- **Addons:** the addon list can be filtered by type (plugins, payment,
  editors).

### Changed

- **Addons and updates:** loading the addon catalog and checking for updates
  give up after 5 seconds if the server doesn't answer, and no longer block
  other backend requests while they wait.
- Updated npm dependencies.

## 2.1.0 - 2026-10-10 (Build 26-0222)

### Added

- **Update notices:** the update page shows notices from swiftyedit.net (e.g.
  announcements of changes in upcoming versions). They come with the
  version information that the update page loads anyway - no additional
  request.
- **Two-factor authentication for the backend** (disabled by default). With
  `$se_2fa_required = true;` in `data/config.php`, every backend user has to
  confirm the login with a second factor - a code by e-mail or from an
  authenticator app (TOTP, e.g. Aegis, 2FAS, Google or Microsoft
  Authenticator). The setup runs at the next login (QR code generated
  locally, no external service) and ends with 10 one-time recovery codes. For emergencies,
  `$se_2fa_bypass` skips 2FA for one user until a given date (see
  `config.php`).
  - "Trust this device for 30 days" after the second factor - the password
    is still required. Trusted devices are listed in the personal settings
    and can be removed there; a new password or a new 2FA setup removes all.
  - Every backend user manages their own 2FA in the personal settings (user
    menu → Settings): set it up, change the method, create new recovery
    codes, or disable it while 2FA is not required.
  - In the user management, administrators with the user right see who has
    2FA set up and can reset it for other users.
  - The dashboard recommends enabling 2FA (can be hidden) and warns while
    the emergency switch is set.

### Changed

- **Themes - templates changed:** custom themes that ship their own copy of
  one of these templates have to update it, otherwise the function breaks.
  Themes without an own copy use the updated templates of the `default`
  theme automatically.
  - `password.tpl` - the link from the reset e-mail now opens a form for the
    new password (variables `reset_token`, `reset_done`, fields `new_psw`,
    `new_psw_repeat`, `reset_token`, button `set_new_psw`). With an old copy,
    passwords can't be reset anymore.
  - `profile/change-password.tpl` - new field `s_psw_current` (current
    password). With an old copy, changing the password in the profile always
    fails.
  - `registerform.tpl` - the live check of the password repeat uses
    `hx-post` and includes `csrf_token`; passwords are no longer filled back
    into the form (`send_psw`, `send_psw_repeat` are gone). With an old copy,
    the live check stays silent; the registration itself still works.

  Compare your copies with the templates of the `default` theme.
- **Comments:** the comment mode setting is now respected. With "All comments
  must be approved by an admin", new comments wait for approval in the inbox
  instead of appearing immediately. With "Deactivate the comment function",
  no new comments are accepted.
- **Password reset:** the link in the reset e-mail opens a form where users
  choose a new password themselves. No password is sent by e-mail anymore;
  afterwards users get a short confirmation e-mail. Reset links are valid for
  one hour and can be used once. Custom `mail_psw_updated` snippets that
  contain `{temp_psw}` should be updated - the placeholder stays empty now.
- **Profile:** changing the password requires the current password.
- **Login:** after too many failed attempts (`$se_failed_logins_limit`), an
  account is locked temporarily (1 minute, doubling up to 60 minutes) instead
  of until the unlock link is used. The unlock link still lifts the lock
  right away. Repeated failed logins from the same client are throttled.
- **Login:** administrator rights are only granted by the backend login
  (`/admin/`). Administrators who log in through the frontend get a regular
  user session (moderation rights are kept) - for draft previews, private
  pages and the edit helpers in the frontend, log in via `/admin/`.
- **Backend session:** the session lifetime from the settings is now also
  enforced on the server, not only by the countdown in the browser.
- **Addons:** with `$se_upload_addons = false`, updating addons from the
  backend is disabled as well, just like installing them. The addon list
  shows that an update is available.
- **Plugins:** backend writers (`/admin-xhr/<module>/write/`) only accept POST
  requests with a valid CSRF token.
- **Plugins:** the output of `[plugin=...]` and `[script]` is no longer parsed
  for `[image=]`, `[file=]` and `[mod=]` shortcodes.
- **Votes:** anonymous votes are identified differently. Visitors who voted
  anonymously before the update can vote once more.
- **Images:** uploaded raster images are limited to 50 megapixels.
- **Default theme:** jQuery and js-cookie are no longer included. Only htmx is
  loaded by the theme's core script - custom templates based on the default
  theme that use jQuery have to load it themselves.
- **Backend help:** front matter of the help pages is parsed with
  `symfony/yaml` instead of `mustangostang/spyc`. A broken front matter no
  longer breaks the page.
- **Dependencies:** `erusev/parsedown` updated to 1.8 and
  `erusev/parsedown-extra` to 0.9 (they have to stay paired).
- **Backend:** the plugin and theme lists and the addon catalog show a loading
  indicator while their content is loaded.
- **Update:** new order on the update page - notices from swiftyedit.net come
  first, the downloaded files follow directly below the channels. The result
  of a download and the installation protocol are shown in the same box, right
  below the button that started them.
- **Database:** new columns `user_locked_until` and `user_reset_psw_expires`
  in `se_user` (added automatically by the update).
- **Files:** SwiftyEdit now creates `data/site_secret.php` (keep it private,
  don't share it) and `data/cache/ratelimit/`.
- Updated translations.

### Removed

- The "remember me" checkbox of the backend login. It only turned off the
  automatic logout in the browser; the session lifetime is now enforced on
  the server. With 2FA, "trust this device" replaces it.
- The `[include]` shortcode (its source folder no longer exists since v2).
  Existing `[include]` tags are removed from the output.
- **Default theme:** the cookie notice that was shown for a `privacy_policy`
  snippet. It depended on jQuery, which the theme no longer loads.

### Fixed

- The personal backend settings (user menu → Settings) could only be opened
  and saved with the right to manage users.
- The backend login page did not use the timezone from the settings.
- Backend XHR readers were chosen by a substring match, so a plugin whose
  name contains a module name (e.g. "snap**shop**") was routed to the wrong
  reader.
- The `/avatars/` URL alias was missing from the `.htaccess` template, so
  profile avatars could be missing on new installations.
- Documentation links and heading anchors in the backend help.
- **Update:** on servers without PHP output buffering, the list of downloaded
  files was not refreshed after a download - the page had to be reloaded.
- **Update:** after a download, a second download only worked after reloading
  the page.

## 2.0.1 - 2026-10-06 (Build 26-0221)

### Changed

- **Update:** the update page lists the channels (stable, beta, alpha) in one
  overview with the build and date of each, marks the installed version and
  shows the "not for production" warning directly at beta and alpha entries.
- **API:** pagination is handled by one shared helper for all endpoints; the
  page number is capped at 1,000,000.
- Domain references changed from swiftyedit.org/.com to swiftyedit.dev.

### Removed

- **Smarty output cache**, including the "Smarty Cache" and "Smarty Cache
  lifetime" settings. It gave almost no speedup and could show the same
  content to every visitor (pagination, filters, sorting, voting state).
  Compiled templates (`templates_c/`) are not affected. On existing
  installations, `data/cache/cache/` is no longer used and can be deleted.

### Fixed

- Pages that show posts, products or events by type only (without selected
  categories) could answer sub-URLs with a 404.
- The system check on the dashboard flagged missing Smarty cache directories
  as an error, although Smarty creates them when needed. Only existing,
  non-writable directories are flagged now.
- Typo in the German welcome text of the installer.

## [2.0.0] - 2026-10-05 (Build 26-0220)

First release of the 2.x series. Highlights are listed in
[ROADMAP.md](ROADMAP.md), the documentation is in [docs/v2](docs/v2).
Since 2.0 the domain root has to point to `/public/`.

[2.0.0]: https://github.com/SwiftyEdit/SwiftyEdit/releases/tag/v2.0.0
