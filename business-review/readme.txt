=== Business Reviews – build trust with real customer feedback ===
Contributors: bplugins, abuhayat, btechnologies
Donate link: https://www.buymeacoffee.com/abuhayat
Tags: block, reviews, business, Facebook, Google
Requires at least: 6.5
Tested up to: 7.2
Stable tag: 1.2.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Display your Google, Facebook and Yelp reviews on your WordPress site to build trust and boost your business reputation.

== Description ==

Business Reviews shows real customer feedback from Google, Facebook Pages and Yelp on your WordPress website, with a block or a shortcode.

[Business Reviews](https://bplugins.com/products/business-reviews/) | [Documentation](https://bplugins.com/docs/business-reviews/) | [Support](https://wordpress.org/support/plugin/business-review/) | [Demo](https://bplugins.com/products/business-reviews/#demos)

https://youtu.be/izJKf8Lj1xE

Present real customer experiences in a responsive layout that fits your site's design. Whether you run a restaurant, an online store or a local business, showing verified reviews builds trust and encourages new customers to get in touch.

Business Reviews needs your own Google Places API key, Yelp API key or Facebook Page connection to read the reviews. See **External Services** below for what is sent to each service, and when.

=== Features ===

- **Google, Facebook and Yelp**: show reviews from Google, from your Facebook Page and from Yelp, in one place.
- **Choose what to show**: turn each platform on or off and choose its order.
- **Layouts**: Default, Grid 1, Grid 2 and Grid 3, with columns for desktop, tablet and mobile, and a column gap and row gap.
- **Design**:
 - Wrapper background and padding.
 - Card background, padding, border, radius, shadow and hover shadow.
 - Reviewer picture padding, border, radius, background and shadow.
- **Colors**: reviewer name (and its hover color), time, review text, "Posted on" line and rating icons.
- **Element visibility**: show or hide the reviewer picture, name, time, icon, rating and review text.
- **Google review language**: choose the language of the Google reviews, or let Google translate them.
- **Shortcode**: save a review display under Business Reviews and show it anywhere with `[business-review id="123"]`.
- **Responsive and lightweight**: works on all devices and with any standard theme.

=== Business Reviews Pro ===

[Business Reviews Pro](https://bplugins.com/products/business-reviews/) is a separate plugin. It adds:

- Grid 4, Masonry and Carousel layouts.
- Reviews as toast pop-ups, with position, duration and animation.
- Typography controls for the reviewer name, time, review text and "Posted on" line.
- A review text limit with a Show More button.

=== Getting Started ===

1. Install and activate Business Reviews.
2. Open a post or page in the block editor, click **+** and add the **Business Review** block.
3. Open the **Business Review** sidebar (the plugin's icon at the top right of the editor) and add your Google, Facebook or Yelp details, then click **Save Information**.
4. Choose the layout and design in the block settings, then publish.

To use the shortcode, go to **Business Reviews → Add New**, set up the reviews, publish, and copy the shortcode from **Business Reviews → All Reviews**.

== Installation ==

= From the WordPress dashboard =
1. Go to **Plugins → Add New**.
2. Search for "Business Reviews".
3. Click **Install Now**, then **Activate**.

= Manually =
1. Download the plugin zip file from WordPress.org and upload the `business-review` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the **Plugins** screen in WordPress.

== Frequently Asked Questions ==

= Why are only 5 Google reviews showing? =

The Google Places API returns at most 5 reviews for a business.

= Why are only 3 Yelp reviews showing? =

The Yelp API returns 3 reviews on its free plan.

= How often are the reviews updated? =

The reviews are kept for a day, then fetched again. Clicking **Save Information** in the Business Review sidebar fetches them again right away.

= Is Business Reviews free? =

Yes. Everything described above is free. Business Reviews Pro is a separate plugin with the extra features listed under "Business Reviews Pro".

= Does it work with any WordPress theme? =

Yes, it works with any standard WordPress theme.

= What happens to my data when I delete the plugin? =

Nothing is deleted unless you turn on **Delete data on uninstall** under **Business Reviews → Help & Demos → Settings**. While Business Reviews Pro is installed, nothing is deleted either.

= Where can I get support? =

Ask on the [support forum](https://wordpress.org/support/plugin/business-review/).

== Screenshots ==

1. General settings
2. Style settings
3. Default layout
4. Grid 1 layout
5. Grid 2 layout
6. Grid 3 layout
7. Grid 4 layout (Pro)
8. Masonry layout (Pro)
9. Toast pop-ups (Pro)

== Changelog ==

= 1.2.0 - 12 December, 2026 =
* Update: Facebook reviews are no longer limited to six.
* Update: The whole review text is shown.
* Update: Blocks saved with a Pro layout or Pro typography show with the Default layout and the default typography.
* Update: Nothing is deleted on uninstall unless you turn it on under Help & Demos → Settings.
* Update: Removed the usage-data opt-in and the sale notices.
* Fix: The shortcode output is filtered, and every request is checked.
* Fix: The Help & Demos pages send no request; their prices and pictures ship with the plugin.
* Fix: The block's styles no longer change the rest of the page.
* Fix: Facebook Graph API updated to v21.0.

= 1.0.23 - 2 December, 2026 =
* Update: Sale notice changes.

= 1.0.22 - 17 November, 2026 =
* Update: Sale notice.

= 1.0.21 - 19 August, 2026 =
* Fix: Resolved Plugin Check (PCP) escaping, parse_url(), suppress_filters, and global-variable-prefix issues.

= 1.0.20 - 17 August, 2026 =
* Update: Compatibility check.
* Update: Bumped version to 1.0.20.

= 1.0.19 - 1 August, 2026 =
* New: Added a "Review Language" option for Google reviews so you can choose which language's reviews are shown.
* New: Added a "Translate reviews" toggle to display Google reviews in their original language or translated into the selected language.
* Fix: Google reviews were being auto-translated to English; they now show in their original language by default.

= 1.0.18 - 8 July, 2026 =
* Enhancement: If an API call fails, a user-friendly error message will be displayed.
* New: We have added three new layouts: Grid1, Grid2, and Grid3.
* Fix: The Yelp API issue has been resolved; the reason it was failing was that it could not fetch the reviews.
* Update: Redesigned the shortcode and authorization areas.
* Update: A new dashboard has been added.

= 1.0.17 - 12 April, 2026 =
* Shortcode feature added.
* New modern dashboard added.

= 1.0.16 - 17 Nov, 2025 =
* sdk updated;

= 1.0.15 - 31 Oct, 2025 =
* fix all issues;

= 1.0.14 - 30 Oct, 2025 =
* Fixed trademark issues

= 1.0.13 - 11 April, 2025 =
* Some problem fixed;

= 1.0.12 - 24 Feb, 2025 =
* Solved Layout Problem and shadow control.

= 1.0.11 - 19 Feb, 2025 =
* ShortCode problem solved;

= 1.0.10 - 18 Dec, 2024 =
* singleton patters implement

= 1.0.9 - 23 Nov, 2024 =
* _load_textdomain_just_in_time notice solved

= 1.0.8- 19 Nov,24 =
* Removed extra code and updated the layout design.

= 1.0.7- 9 Nov,24 =
* WordPress version update

= 1.0.6 - 27 sept,24 = 
* We removed unused code.

= 1.0.5 =
* Some issues have been resolved.

= 1.0.4 =
* Google reviews are returned in their original language 

= 1.0.3 =
* The plugin problem is fixed.
* Toastify is working nicely now (Pro).

= 1.0.2 =
* Typography device added (Pro)

= 1.0.1 =
* Configure API key

= 1.0.0 =
* Initial Release

== Upgrade Notice ==

= 1.2.0 =
Facebook reviews are no longer limited to six, and the plugin no longer deletes data on uninstall unless you turn it on.

== Source Code ==

You can find the source code, report bugs, and contribute to the development of this plugin on our GitHub repository:
[**Business Reviews on GitHub**](https://github.com/bPlugins/business-review-free)

The JavaScript and CSS in `build/` are compiled from the `src/` folder. It is also on GitHub: [the source of this version](https://github.com/bPlugins/business-review-free/tree/v1.2.0/src). To build them yourself (Node.js 22 or newer):

1. In an empty folder, clone [business-review-free](https://github.com/bPlugins/business-review-free) at tag `v1.2.0` into a folder named `business-review`, and the shared bPlugins editor library [bpl-tools](https://github.com/bPlugins/bpl-tools/tree/v2.3.0) at tag `v2.3.0` into a folder named `bpl-tools` next to it.
2. In the `bpl-tools` folder, run `npm install --omit=dev --legacy-peer-deps`.
3. In the `business-review` folder, run `npm install --legacy-peer-deps`, then `npm run build`.

The build uses [@wordpress/scripts](https://www.npmjs.com/package/@wordpress/scripts) (webpack). The release contains every file the build writes.

* **Shared components that `src` imports:** [bpl-tools v2.3.0](https://github.com/bPlugins/bpl-tools/tree/v2.3.0)

== External Services ==

Business Reviews reads your reviews from the services below. Each one is contacted only for the reason described, and never just because the plugin is active. Requests made by your server carry the User-Agent `BusinessReviews/<version>`, so your site's address is not sent in it.

= Google Places API (Google reviews) =
Used only after you enter a Google Places API key and a Place ID in the Business Review sidebar of the block editor.

* **What is sent:** your server sends the Place ID, your API key and the review language you chose to Google.
* **When:** when a page with a Business Review block or shortcode is viewed and the reviews kept by the plugin are older than a day, or after you click Save Information.
* **Endpoint:** `https://maps.googleapis.com/maps/api/place/details/json`
* **Terms:** https://cloud.google.com/maps-platform/terms — **Privacy:** https://policies.google.com/privacy

= Yelp Fusion API (Yelp reviews) =
Used only after you enter a Yelp API key and a Yelp business URL in the Business Review sidebar.

* **What is sent:** your server sends the business name from the Yelp URL and your API key to Yelp.
* **When:** as for Google above, at most once a day.
* **Endpoint:** `https://api.yelp.com/v3/businesses/`
* **Terms:** https://terms.yelp.com/developers/api_terms/ — **Privacy:** https://terms.yelp.com/privacy/en_us/

= Facebook Graph API (Facebook reviews) =
Used only after a site administrator clicks **Login with facebook** in the Business Review sidebar and approves access to a Facebook Page.

* **What is sent:** your server sends the Facebook access token, the Page ID and the Page's access token to Facebook, to read the Page's list and its reviews (ratings).
* **When:** as for Google above, at most once a day. **Remove Authorization** in the sidebar deletes the tokens from your site.
* **Endpoint:** `https://graph.facebook.com/v21.0/` (`me/accounts` and `{page-id}/ratings`)
* **Terms:** https://developers.facebook.com/terms/ — **Privacy:** https://www.facebook.com/privacy/policy/

= bPlugins Facebook connector (Facebook login) =
Facebook only gives Page tokens to a registered Facebook app, so the Facebook login runs through bPlugins' app. It is used only when a site administrator clicks **Login with facebook**.

* **What is sent:** a pop-up opens `https://api.bplugins.com/facebook-auth/` with a random code made in your browser, and you log in to Facebook there. After you approve, Facebook hands bPlugins' app the access tokens for the Page you chose. Your server then sends the same random code to `https://api.bplugins.com/wp-json/facebook/v1/get-token` and receives those tokens, which are saved in your site's settings. Nothing about your posts, your users or your visitors is sent.
* **Terms:** https://bplugins.com/terms-of-service/ — **Privacy:** https://bplugins.com/privacy-policy/

= Reviewer pictures and profile links =
The reviews include each reviewer's picture and, for Google and Yelp, a link to their profile.

* **What is sent:** your visitors' browsers (and yours in the editor) load the reviewer pictures from Google (`*.googleusercontent.com`), Facebook (`*.fbsbx.com`, `*.fbcdn.net`) and Yelp (`*.yelpcdn.com`). Like any web request, this tells those services the visitor's IP address and browser. A profile is opened only when a visitor clicks a reviewer's name.
* **When:** on pages that show a Business Review block or shortcode with the reviewer picture turned on. Turn off **Image** under Elements to show no pictures.
* **Privacy:** https://policies.google.com/privacy, https://www.facebook.com/privacy/policy/ and https://terms.yelp.com/privacy/en_us/

= bPlugins, YouTube and Freemius links (Help & Demos pages) =
Used only on the Help & Demos pages under the Business Reviews admin menu, while an administrator has one open. Nothing is loaded on your site's front end.

* **Pricing and Compare pages:** the plans, prices and features they show ship with the plugin, so these pages contact no server. No Help & Demos page sends a request on its own; the plugin's logo, banner and pictures ship with the plugin too.
* **Links:** a site is contacted only when you click a link to it. The Demos page links to demo pages on `https://bblockswp.com`, which open in a new tab. The tutorial video on the Welcome page shows a picture that ships with the plugin; clicking it opens the video on youtube.com in a new tab.
* **Checkout:** nothing loads until you click a Buy button. Each Buy button is a plain link that opens the Freemius checkout at `https://checkout.freemius.com` in a new browser tab; the link carries only the plan, the number of sites and the billing cycle. What you type there goes to Freemius and to the payment provider you choose.
* **Terms:** https://bplugins.com/terms-of-service/ and https://freemius.com/terms/ — **Privacy:** https://bplugins.com/privacy-policy/ and https://freemius.com/privacy/

== Third-Party Libraries ==

This plugin bundles the following libraries, compiled into `build/`.

* **timeago.js 4.3.1** (MIT): shows how long ago a review was written. https://github.com/hustcc/timeago.js
* **React Router 7.18.7** (MIT): moves between the Help & Demos pages. https://github.com/remix-run/react-router
* **bpl-tools v2.3.0** (GPL-2.0-or-later): dashboard components and shared editor controls. In Business Reviews it contacts no server. https://github.com/bPlugins/bpl-tools
