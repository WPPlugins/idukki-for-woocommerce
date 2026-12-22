=== Idukki for WooCommerce ===
Contributors: idukki
Tags: ugc, shoppable video, instagram feed, product gallery, woocommerce
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Shoppable UGC galleries and video for WooCommerce. Show customer photos and social posts, and see which orders they bring in.

== Description ==

https://www.youtube.com/watch?v=H7aeyrdfAwA

Turn customer photos, videos and reviews into shoppable galleries on your
WooCommerce store. Shoppers tap a post and see the products in it. They
add them to the cart without leaving the page.

= What shoppers see =

* **Gallery layouts**: carousel, grid, masonry, lookbook, bento grid,
  stories, shoppable reels and more. You pick the layout in Idukki. The
  plugin places it.
* **Shoppable video**: vertical videos with the tagged products beside them.
* **Product page galleries**: each product page shows only the posts tagged
  with that product.
* **Add to cart in the gallery**: simple products go straight to the cart.
  Variable products open the product page to pick options.

= What you get =

* **Sales you can prove**: each order keeps the gallery visitor ID. Idukki
  matches it to gallery clicks, so you see which orders came from a gallery.
* **Content in one place**: Instagram, TikTok, YouTube and reviews go into one
  library. You approve each post and tag its products.
* **No code**: use the block or the shortcode. Product and category page
  galleries are on from the start.

What the plugin does:

* **Idukki gallery block** for the block editor and Site Editor. Each block
  has its own gallery ID and product filter.
* **Shortcode** `[idukki_gallery guid="..."]` for classic content.
* **Product pages**: insert a gallery on every product page, filtered to
  that product (on by default for new installs).
* **Category pages**: insert the gallery below the product grid on product
  category and tag pages (on by default for new installs).
* **Cookie consent**: optionally wait for statistics consent through the
  WP Consent API before loading the gallery.
* **Order attribution**: saves the gallery visitor ID on each new order
  (classic checkout and Cart & Checkout blocks) so Idukki can prove a sale
  came from a gallery visitor.
* **Order webhook helper**: creates the WooCommerce webhooks Idukki uses to
  receive orders, with a generated secret.

An Idukki account is required. Products are imported by Idukki with a
read-only WooCommerce REST API key you save in the Idukki dashboard.

= External services =

This plugin relies on Idukki, a third-party service:

* The storefront loads `https://idukki-cdn.com/dist/loader.js`, which
  renders galleries, stores a random visitor ID (cookie and local storage
  `idk-vid`) and sends gallery analytics to Idukki. It loads only on pages
  that show a gallery, and only after consent when Cookie consent is on.
* "Test connection" sends your store connection key to
  `https://api.idukki.io/webhooks/partner/ping`.
* If you create the order webhooks, WooCommerce sends each new or updated
  order (as WooCommerce's REST API formats it, including customer contact
  and address fields) to `https://api.idukki.io/webhooks/woocommerce/orders`.

Idukki terms: https://idukki.io/terms . Privacy policy: https://idukki.io/privacy-policy .

== Installation ==

1. In wp-admin, open **Plugins > Add New**, search for **Idukki for
   WooCommerce**, then install and activate it.
2. Go to **WooCommerce > Settings > Idukki** and enter your Business ID and
   a default gallery ID from the Idukki embed code.
3. New installs already show galleries on product pages and category pages
   (classic themes). Add the **Idukki gallery** block or `[idukki_gallery]`
   anywhere else, such as the home page.
4. In the **Order webhook** section, click **Create the order webhook for
   me** and copy the secret into Idukki's WooCommerce integration together
   with a read-only REST API key.

== Frequently Asked Questions ==

= Which gallery layouts can I use? =

Every Idukki layout works, including carousel, grid, masonry, lookbook,
bento grid, stories and shoppable reels. Change the layout in the Idukki
dashboard. The page updates without touching WordPress.

= Can galleries show videos? =

Yes. Video posts play in the gallery. Their tagged products show beside them
with an add-to-cart button.

= Do shoppers leave my store? =

No. The post opens on the same page, and add to cart uses the WooCommerce
cart.

= Which product ID does the gallery filter on? =

The WooCommerce product ID (the parent product for variable products), the
same ID Idukki's catalogue sync stores.

= The product-page gallery is empty but the home page gallery works. Why? =

The product-page gallery shows only posts tagged with that product, and it
matches products by WooCommerce product ID. Products imported by Idukki's
WooCommerce catalogue sync already use that ID. Products added to Idukki by
hand (for example with your own SKUs) do not match: import the catalogue with
the sync instead, then tag posts to those products.

= Does it slow the store down? =

The loader is a single async script, added only to pages that show a gallery.

= Does it work with the block checkout and HPOS? =

Yes. The visitor ID is saved through the WooCommerce order API on both the
classic and block checkout, with or without High-Performance Order Storage.

= I started the old magic-link pairing. What now? =

It was removed in 1.1.1 because it could not be completed, and the update
deletes its leftover settings. Paste a store connection key in
WooCommerce > Settings > Idukki instead, then follow the installation steps
above for orders and the catalogue.

== Screenshots ==

1. WooCommerce > Settings > Idukki.
2. The Idukki gallery block settings.
3. The Order webhook section.

== Changelog ==

= 1.2.0 =
* New **Category pages** setting: shows the default gallery below the product grid on product category and tag pages (classic themes).
* New installs start with the product-page and category-page galleries switched on, so a store only needs its Business ID and gallery ID. Existing stores keep their settings.
* Ready for the WordPress.org directory: text domain idukki-for-woocommerce, gallery block on block API version 3, tested up to WordPress 7.2.

= 1.1.2 =
* The order webhooks the plugin creates now send only what Idukki needs (ids, status, dates, totals, customer id, line items, Idukki meta, and the IP and user agent Idukki hashes for attribution). No billing or shipping name, email, phone or address.
* The API base URL must be an Idukki API host over https.

= 1.1.1 =
* Removed the magic-link pairing, which could not be completed: the Legacy pairing section, the pairing callback REST route and the hourly catalogue push.
* The update deletes the old pairing settings and its scheduled event.

= 1.1.0 =
* New WooCommerce > Settings > Idukki tab (Business ID, default gallery, product pages, cookie consent, connection key).
* New Idukki gallery block and [idukki_gallery] shortcode; optional product-page gallery filtered to the product.
* Saves the gallery visitor ID on orders as _idk_vid (classic and block checkout) for proven attribution.
* "Create the order webhook for me" helper.
* Optional store connection key with Test connection.
* WP Consent API support.
* Magic-link pairing moved to a Legacy pairing section; it keeps working.
* Uninstall also removes the webhooks the plugin created.

= 1.0.0 =
* Initial release with the magic-link pair flow.

== Upgrade Notice ==

= 1.2.0 =
Adds an optional gallery on category pages. Nothing changes on your store until you tick it.

= 1.1.2 =
Order webhooks created by the plugin stop sending customer names, emails, phone numbers and addresses to Idukki.

= 1.1.1 =
Removes the old magic-link pairing, which could not be completed. If you started it, paste a store connection key in WooCommerce > Settings > Idukki instead.

= 1.1.0 =
Adds galleries, order attribution and the webhook helper. Existing pairings keep working.
