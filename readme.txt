=== Memory Health ===

Contributors: BudComSol, SnappaGuy
Tags: memory, memory usage, memory limit, memory health, memory inspector
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Monitor your WordPress memory usage with a clean, lightweight dashboard.

== Description ==

Monitor your WordPress memory usage with a clean, lightweight dashboard.

Memory Health helps you monitor your website memory usage in real time.

Memory Health is designed to stay lightweight and fast.

No telemetry, tracking, external API requests, heavy JavaScript frameworks, or scheduled background tasks.

Memory Health works immediately after activation with no complicated setup required.


Features:

* Real-time memory usage dashboard.
* Health status indicators.
* Memory thresholds, limits, and recommendations.
* Read-only PHP memory, object cache, OPcache, garbage collection, and extension diagnostics.
* On-demand analysis of the stored size of autoloaded options.
* Live admin bar memory indicator. 

* Dashboard widget.
* Review and copy a server report with autoloaded option size and object cache status.
* Admin memory threshold alerts.
* Lightweight and fast.                               



== Why Use Memory Health? ==

High memory usage can cause:

* Failed plugin updates.
* Slow admin pages.
* Backup failures.
* WooCommerce instability.
* White screen errors.

Memory Health helps you quickly understand whether your site memory usage is healthy.

Built for WordPress users who want a simple, modern, and lightweight way to monitor memory health.


== Installation ==

1. Upload the `memory-health` folder to `/wp-content/plugins/`.
2. Activate Memory Health from the Plugins screen.
3. Open Memory Health in the WordPress admin sidebar.

When installing from a repository archive, rename the extracted folder to `memory-health` before uploading or running Plugin Check. The plugin's text domain is `memory-health`.


== Frequently Asked Questions ==

Q1 - Does Memory Health track data?

A1 - No, Memory Health does not send telemetry, tracking data, or external API requests.

Q2 - Does Memory Health store historical memory data?

A2 - No, current versions focus on current memory usage, peak usage, health status, server information, and a copyable report.

Q3 - Who can view Memory Health?

A3 - Administrators with the `manage_options` capability can access Memory Health.

Q4 - How do the status thresholds relate to admin alerts?

A4 - Dashboard status levels begin at 70% (warning), 85% (danger), and 90% (critical). The admin notice has a separate configurable trigger. Percentages use the WordPress default memory limit, falling back to the PHP runtime limit if necessary.

Q5 - What does the Diagnose tab measure?

A5 - It shows a snapshot of the current admin request and available PHP runtime settings. The OPcache health summary shows shared PHP code-cache memory, not request memory. It flags at most 10% free memory as nearing capacity, and reports a full cache when OPcache says it is full or no memory remains. A full cache can also be caused by exhausted cache keys. Statistics may be unavailable or shared between sites and requests.

Q6 - What does the Autoloaded Options tab show?

A6 - It shows the total stored size and the 10 largest autoloaded option values for the current site, without displaying the values. On multisite, network-level options and other sites are excluded. Stored size is not the same as PHP memory usage. Option names do not reliably identify their owner; consult the relevant plugin or theme author before changing or deleting options. The full analysis runs only when this tab is opened; the Support Report tab separately queries the total. These queries can take longer on large databases.

Q7 - What does the support report include?

A7 - It includes server and memory details, external object cache status, and the total stored size of autoloaded options. It does not include option names or values. The server IP is included only if enabled in settings. Review the report before sharing it.

Q8 - How do I hide the review request?

A8 - Dismiss it for the current page view, or select "I've already reviewed it" to hide it for your account. The plugin cannot verify WordPress.org reviews.


== Screenshots ==

1. Main Dashboard.
2. Admin Bar Indicator.
3. Settings & Notifications.
4. Dashboard Widget.

== Changelog ==

= = 1.0.1 = Edit readme.txt, include missing images.

= = 1.0.0 = Initial release.
