=== Web Barracks Speed Engine ===
Contributors: webbarracks, mayurptl1994, vkeval
Tags: cache, performance, speed, pagespeed, optimization
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Speed up WordPress with page cache, Core Web Vitals, CSS/JS minify, lazy load, database optimizer, Redis, CDN & Google PageSpeed Insights.

== Description ==

**Web Barracks Speed Engine** is an all-in-one WordPress caching and speed optimization plugin built to accelerate page load times, reduce Server Response Time (TTFB), eliminate render-blocking CSS and JavaScript, and boost Google PageSpeed Insights and Core Web Vitals scores (`LCP`, `INP`, `CLS`).

Instead of installing separate plugins for static page caching, CSS/JS minification, lazy loading, database cleanup, heartbeat control, and CDN cache purging, Web Barracks Speed Engine gives you every essential performance tool inside one lightweight, conflict-safe dashboard—without modifying WordPress core files.

### Why Web Barracks Speed Engine?

* **All-in-One WordPress Performance Suite**: Static disk HTML page caching, `advanced-cache.php` drop-in, browser caching, Gzip/Brotli compression, Redis/Memcached object caching, HTML/CSS/JS minify & combine, defer/delay JavaScript, lazy load images & videos, database cleaner, CDN rewriting, and Cloudflare cache purge.
* **Built-In Google PageSpeed Insights & Core Web Vitals Monitor**: Automatically discovers your site pages and tracks Mobile & Desktop Lighthouse scores, `LCP`, `INP / TBT`, `CLS`, `FCP`, Speed Index, and `TTFB` directly inside WordPress.
* **Safe for WooCommerce & Page Builders**: Automatically bypasses cache for logged-in users, WooCommerce cart, checkout, my-account, and login pages, includes a zero-risk **Basic Safe** preset, and provides **Safe Mode (Emergency Pause)** plus granular CSS/JS/lazy-load exclusion rules.

### Key Features

* **1-Click Speed Optimization Presets & Comparison Matrix**:
  * **Basic Safe (6 Options)**: High-stability static HTML caching, browser cache headers, Gzip compression, and header/emoji bloat removal with zero CSS/JS conflict risk.
  * **Balanced — Recommended (18 Options)**: Optimal Core Web Vitals profile adding dedicated mobile cache, CSS/JS minification, script deferral, image/iframe lazy loading, missing dimensions guard, instant page hover prefetch, and font-display swap.
  * **Maximum Turbo (23 Options)**: Aggressive PageSpeed 95+ profile enabling CSS/JS file combination, async CSS preload, Delay JS Until User Interaction, and WebP delivery.
  * **Custom Tuning**: Fine-tune every toggle individually with a side-by-side Detailed Options Comparison Matrix.

* **Website Speed Insights & Core Web Vitals Dashboard**:
  * Automatic site page discovery and Page Inventory tracking with Desktop and Mobile PageSpeed scores.
  * Overall Core Web Vitals pass-rate monitoring for **LCP** (Largest Contentful Paint), **INP / TBT** (Responsiveness), and **CLS** (Cumulative Layout Shift).
  * Detailed per-page audit modal featuring Mobile/Desktop score switching, Core Web Vitals metrics, Opportunities & Diagnostics, and Historical Trends powered by the Google PageSpeed Insights API (with local benchmark mode for local development environments).
  * Live status cards for Page Cache disk usage, `WP_CACHE` / `advanced-cache.php` drop-in status, Operational Mode (`Turbo Mode` / `Safe Mode`), Active Preset, PHP/WordPress environment checks, and active cache plugin conflict detection.

* **High-Performance Full-Page Caching Engine**:
  * **Disk Page Cache**: Pre-renders and stores static HTML files on disk for near-instant responses.
  * **Early Cache Drop-in (`advanced-cache.php`)**: Optional `WP_CACHE` integration (edits `wp-config.php` only after explicit confirmation, storing a backup first) to serve cached pages before WordPress core boots.
  * **Separate Mobile Cache**: Dedicated cached HTML copies for mobile visitors and mobile-specific themes.
  * **Flexible Cache Controls**: Optional caching for logged-in users, query string (GET) parameters, public REST API responses, and RSS/Atom feeds.
  * **Smart Exclusions & Marketing Parameter Stripping**: Automatically skips cart, checkout, account, and login URLs; ignores marketing query parameters (`utm_*`, `fbclid`, `gclid`, `msclkid`, `_ga`, `_gl`, etc.) so URLs share a single cached copy; and supports custom excluded paths, cookies, and User-Agents.

* **Cache Expiry (TTL) & Automated Purge Rules**:
  * Configurable default page lifetime (hours), Front Page TTL, and 404 Error Pages TTL.
  * Automatic cache purging on post publish/update (Front Page & Home, Category & Tag Archives, and WordPress/theme/plugin upgrades), plus one-click **Purge All Cache**.

* **Browser Caching & Server Compression**:
  * Configures long-lived `Expires` and `Cache-Control` headers with adjustable TTL (in days) for static assets.
  * Enables server Gzip and Brotli compression rules to shrink outgoing HTML, CSS, JS, JSON, and SVG payloads.

* **Object Cache Configuration (Redis & Memcached)**:
  * Connect WordPress object caching to your **Redis** or **Memcached** server with custom Host IP/Socket, Port, optional Password, Redis Database Index, and built-in server connection testing.

* **HTML, CSS & JavaScript Optimization**:
  * **HTML & CSS**: HTML minification, CSS minification, CSS file combining, asynchronous CSS loading (eliminating render-blocking stylesheets with `preload` and `noscript` fallbacks), `font-display: swap` (preventing invisible text/FOIT), and custom CSS URL/substring exclusions.
  * **JavaScript**: JS minification, same-origin JS file combining, deferred loading (`defer`), **Delay JS Execution** until first user interaction (scroll, touch, click, or configurable fallback timeout), removal of static resource query strings (`?ver=`), and script/keyword exclusion lists.

* **Media & Image Optimizations (Core Web Vitals)**:
  * **Image Lazy Loading**: Defers off-screen images until they approach the viewport, with exclusions for above-the-fold hero images and logos.
  * **Auto Missing Image Dimensions (Fix CLS)**: Automatically adds missing `width` and `height` attributes so browsers reserve layout space and prevent layout shifts.
  * **Iframe & Video Lazy Loading**: Delays YouTube, Vimeo, and embedded iframes until scrolled into view.
  * **WebP Delivery**: Serves existing `.webp` image alternatives on supported browsers when available in uploads.

* **Instant Page Preload & DNS Resource Hints**:
  * **Instant Page**: Lightweight (`<1KB`) hover and touch preloading for near-instant internal page transitions.
  * **Resource Hints**: Configurable **DNS Prefetch**, **Preconnect External Origins**, custom hostname list, and **Preload Webfonts** (`WOFF2` URLs).

* **Database Cleaner & Optimizer**:
  * Inspect counts and clean **Post Revisions**, **Auto Drafts**, **Trash Posts**, **Spam Comments**, and **Expired Transients**, plus defragment and optimize MySQL/MariaDB tables—individually or in one click.

* **CDN & Cloudflare API Integration**:
  * **Static CDN Rewriting**: Rewrites `wp-content` and `wp-includes` asset URLs to your custom CDN hostname with configurable exclusions.
  * **Cloudflare Remote Purge**: Connect your Cloudflare Zone ID and API Token (`Zone.Cache Purge`) to automatically or manually purge Cloudflare edge cache alongside WordPress cache purges.

* **WordPress Heartbeat & Bloat Removal**:
  * Disable WordPress Emojis, disable WordPress oEmbeds (`wp-embed.min.js`), and strip head tag bloat (WP generator, RSD, WLW manifest, shortlinks).
  * Independently set **Frontend Heartbeat** and **Post Editor Heartbeat** frequency (`Default`, `Throttle 60s`, or `Disable`) to reduce background AJAX CPU usage.

* **Safety, Diagnostics & Portability**:
  * **Safe Mode (Emergency Pause)**: Temporarily pause front-end optimizations while preserving your saved settings and snapshot.
  * **Import / Export / Reset**: Export settings as portable JSON, import configurations across sites, or reset safely.
  * **Conflict Protection**: Detects other active page-cache plugins and never overwrites a foreign `advanced-cache.php` drop-in.
  * **Privacy-Safe Debug Logging & System Report**: Debug logs are written only when explicitly enabled and automatically redact tokens, cookies, and passwords.

== Installation ==

1. Upload the `web-barracks-speed-engine` folder to `/wp-content/plugins/`, or install the plugin directly from the WordPress **Plugins** screen.
2. Activate **Web Barracks Speed Engine** from the **Plugins** screen.
3. Open **WB Speed Engine** in the WordPress admin menu.
4. Choose a 1-Click Preset (`Basic Safe`, `Balanced`, or `Maximum Turbo`) or customize individual tabs, then click **Save Changes**.

Activation stores safe default settings and does not modify your public pages until you enable optimizations or apply a preset.

== Frequently Asked Questions ==

= Does this plugin make my site faster immediately after activation? =

Upon activation, Web Barracks Speed Engine keeps front-end optimizations turned off so your live site is never changed unexpectedly. Open **WB Speed Engine > Presets** and apply **Balanced (Recommended)** or **Maximum Turbo** (or enable **Disk Page Cache** and file optimizations manually) to start improving Server Response Time (TTFB) and Core Web Vitals.

= Which 1-Click Optimization Preset should I choose? =

* **Basic Safe (6 Options):** Ideal for complex page builders, WooCommerce stores, or legacy themes where zero CSS/JS risk is desired.
* **Balanced — Recommended (18 Options):** Best for most WordPress sites, enabling page caching, mobile cache, CSS/JS minification, script deferral, lazy loading, missing image dimensions, font-display swap, and hover prefetch.
* **Maximum Turbo (23 Options):** Built for maximum PageSpeed 95+ scores, adding CSS/JS file combining, async CSS, Delay JS Execution until user interaction, and WebP delivery.
* **Custom Tuning:** Automatically activates whenever you customize individual toggles beyond a preset.

= How does Disk Page Cache work, and what is Early Cache Drop-in (advanced-cache.php)? =

**Disk Page Cache** saves rendered HTML copies of anonymous public pages to disk so repeat visitors do not trigger full PHP and database queries. Enabling **Early Cache Drop-in (`advanced-cache.php`)** sets `WP_CACHE` to `true` and serves cached HTML files before WordPress core loads, keeping CPU usage minimal.

= Does enabling Early Cache Drop-in safely edit wp-config.php? =

Yes. `wp-config.php` is modified only after you explicitly enable and confirm the **Early Cache Drop-in (`advanced-cache.php`)** toggle, and a backup is stored first.

= Will this plugin conflict with another caching plugin? =

No. The dashboard automatically scans for other active page-cache plugins and existing `advanced-cache.php` drop-ins. A foreign drop-in is never overwritten without your action.

= Are WooCommerce carts, checkouts, and logged-in pages cached? =

No. Logged-in visitors, WooCommerce cart, checkout, my-account, and WordPress login URLs are excluded from page caching by default so private customer and session data is never exposed.

= When should I enable Separate Mobile Cache? =

Enable **Separate Mobile Cache** if your theme or page builder outputs different HTML markup for smartphones compared to desktop browsers. Responsive themes that serve identical HTML to all devices can keep it off to save disk space.

= How do marketing query parameters (utm_source, fbclid, gclid) affect caching? =

By default, Web Barracks Speed Engine ignores common marketing tracking parameters (`utm_source`, `utm_medium`, `utm_campaign`, `utm_term`, `utm_content`, `fbclid`, `gclid`, `gclsrc`, `msclkid`, `mc_cid`, `mc_eid`, `_ga`, `_gl`) so visitors arriving from ad campaigns share the primary cached page instead of bypassing cache.

= How does Cache Expiry (TTL) and automatic purging work? =

Under **Purge & TTL**, you can configure the default cache lifetime (hours), Front Page TTL, and 404 Error Page TTL. Automatic purge rules clear your Front Page, Home, Category/Tag archives, or entire cache whenever posts are published/updated or WordPress, themes, or plugins are upgraded.

= How do CSS Minify, Combine, Async CSS, and Font Display Swap improve Core Web Vitals? =

CSS minification and combination shrink stylesheet payloads and reduce HTTP requests, **Asynchronous CSS** removes render-blocking stylesheet delays via `preload` with `noscript` fallbacks (improving FCP and LCP), and **Font Display Swap** appends `display=swap` so text stays visible while web fonts load.

= What is the difference between Defer JS and Delay JS Execution? =

**Load JS Deferred** adds the HTML `defer` attribute so scripts download in parallel without blocking HTML parsing. **Delay JS Execution** holds non-critical or heavy third-party scripts (such as analytics or chat widgets) until the visitor first scrolls, moves the mouse, touches, or clicks—or after a configurable fallback timeout—greatly improving INP and Total Blocking Time (TBT).

= What should I do if an aggressive CSS or JS setting affects my site layout? =

Turn on **Safe Mode (Emergency Pause)** under **Tools & System** to immediately pause front-end optimizations while keeping all your settings intact. You can also exclude specific CSS/JS files or inline script keywords under the **Exclude CSS** and **Exclude JS** fields, or switch to the **Basic Safe** preset.

= How does Image & Video Lazy Loading prevent Cumulative Layout Shift (CLS)? =

Image and iframe lazy loading defers off-screen media and heavy YouTube/Vimeo embeds until they scroll near the viewport, while **Add Missing Image Dimensions (Fix CLS)** automatically injects missing `width` and `height` attributes so the browser reserves exact space before images finish loading. You can also exclude above-the-fold hero images and logos from lazy loading.

= Does WebP Image Delivery convert images automatically? =

The built-in **WebP Image Delivery** option serves existing `.webp` image files found alongside your JPG/PNG uploads to browsers that support WebP. It does not alter or delete your original uploaded media files.

= How does Object Cache work with Redis or Memcached? =

If your hosting server has the PHP `redis` or `memcached` extension installed, you can configure your Host IP/Socket, Port, optional Password, and Redis Database Index under **Object Cache**, test the server connection directly from the settings screen, and cache repeated database queries in RAM.

= How do Instant Page Preload and DNS Resource Hints speed up navigation? =

**Instant Page** loads a tiny (`<1KB`) script that prefetches internal links when a visitor hovers or touches them, making page transitions feel instant. **DNS Prefetch**, **Preconnect External Origins**, and **Preload Webfonts** (`WOFF2`) resolve external domains and key fonts early to reduce connection latency.

= What does the Database Cleaner remove, and is it safe? =

The **Database Cleaner & Optimization Tool** lets you inspect live counts and remove old **Post Revisions**, **Auto Drafts**, **Trash Posts**, **Spam Comments**, and **Expired Transients**, as well as run table defragmentation/optimization (`OPTIMIZE TABLE`) on MySQL/MariaDB tables—either per item or all at once.

= How does Website Speed Insights work, and do I need a Google API Key? =

**Website Speed Insights** automatically discovers public pages on your site and runs Mobile and Desktop performance audits via the Google PageSpeed Insights v5 API (showing LCP, INP/TBT, CLS, FCP, Speed Index, and TTFB). A Google API Key is optional—leave it blank to use the public quota, or add your free API key under **Tools & System** for higher limits. On local or private hosts, the plugin automatically uses its built-in local benchmark mode.

= How do I connect a CDN or Cloudflare edge cache purge? =

Under **CDN & Cloudflare**, enter your CDN URL (`https://cdn.example.com`) and enable **Static CDN Rewriting** to serve `wp-content` and `wp-includes` assets from your CDN. To purge Cloudflare automatically whenever WordPress cache clears, enable **Cloudflare Remote Purge** and enter your Cloudflare Zone ID and an API Token with `Zone.Cache Purge` permission.

= Can I migrate my settings to another site, and what happens on uninstall? =

Yes. Use **Tools & System > Export Plugin Settings** to download a JSON configuration file and **Import Settings** to restore it on another WordPress site. When uninstalling the plugin, temporary cache and log directories and owned drop-ins are cleaned up; saved settings and Speed Insights tables are removed only if you explicitly enable the uninstall data-removal option.

== External Services ==

This plugin can optionally connect to the following third-party external services:

1. **Google PageSpeed Insights API**
   * **Service URL:** `https://www.googleapis.com/pagespeedonline/v5/runPagespeed`
   * **Purpose:** Provides on-demand and scheduled performance benchmarking, Core Web Vitals scoring (`LCP`, `INP`, `CLS`), and optimization diagnostics for pages monitored in your Page Inventory.
   * **When and What Data is Sent:** Connects only when an administrator clicks **Audit Page**, **Audit All**, or triggers PageSpeed scanning in the admin dashboard. Only the publicly accessible URL of the tested webpage is sent to Google's PageSpeed API endpoint. No personal visitor data, cookies, passwords, or private user credentials are ever transmitted. Local or private development hosts automatically use the built-in local benchmark engine instead.
   * **Service Provider:** Google LLC
   * **Terms of Service:** [https://policies.google.com/terms](https://policies.google.com/terms)
   * **Privacy Policy:** [https://policies.google.com/privacy](https://policies.google.com/privacy)

2. **Cloudflare API**
   * **Service URL:** `https://api.cloudflare.com/client/v4/zones/{zone_id}/purge_cache`
   * **Purpose:** Automatically or manually purges edge cache stored on Cloudflare's Content Delivery Network (CDN) when site content changes or when **Clear Cache** / **Purge Cloudflare Cache Now** is triggered from WordPress.
   * **When and What Data is Sent:** Active only if the site administrator explicitly enables **Enable Cloudflare Remote Purge** in **CDN & Cloudflare** settings and enters their own Cloudflare Zone ID and API Token (`Zone.Cache Purge`). Sends an authorized HTTP `POST` purge request to Cloudflare's API endpoint. No visitor, user, or customer personal data is transmitted.
   * **Service Provider:** Cloudflare, Inc.
   * **Terms of Service:** [https://www.cloudflare.com/terms/](https://www.cloudflare.com/terms/)
   * **Privacy Policy:** [https://www.cloudflare.com/privacypolicy/](https://www.cloudflare.com/privacypolicy/)

== Screenshots ==

1. Dashboard & Website Speed Insights overview with Core Web Vitals and PageSpeed scores.
2. 1-Click Optimization Presets (Basic Safe, Balanced, Maximum Turbo, and Custom Tuning) with options matrix.
3. Page Cache configuration with disk static HTML caching, early drop-in, and ignored marketing parameters.
4. Cache Expiry (TTL) settings and automatic purge rules on post publish or update.
5. Browser Caching (Expires & Cache-Control) and server Gzip/Brotli compression settings.
6. Object Cache configuration for Redis and Memcached memory drivers.
7. CSS Stylesheet Optimization with minify, combine, asynchronous CSS, and font-display swap.
8. JavaScript Optimization with deferred loading, delay execution, minification, and exclusions.
9. Media & Image Optimizations including lazy loading, missing dimensions guard, WebP delivery, and iframe lazy loading.
10. Instant Page Preload (hover & touch preload), DNS prefetch, and preconnect hostnames.
11. Preload Webfonts and external resource hints configuration.
12. Database Cleaner & Optimization Tool for revisions, auto-drafts, trash posts, transients, and database tables.
13. Content Delivery Network (CDN) static URL rewriting and Cloudflare API cache purge integration.
14. WordPress Heartbeat API frequency control and bloat removal (emojis, oEmbeds, head tags).
15. System Diagnostics, Safe Mode, debug logging, Google PageSpeed API key, and JSON settings import/export.
16. Detailed Google PageSpeed Insights report modal with Mobile/Desktop scores and Core Web Vitals metrics.

== Changelog ==

= 1.0.0 =
* Initial public release with full-page caching, CSS/JS optimizations, Speed Insights performance testing, database cleaner, CDN support, and instant preload.
