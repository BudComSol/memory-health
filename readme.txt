=== Memory Health ===

Contributors: SnappaGuy

Tags: memory, memory usage, memory limith, server, admin
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Monitor your WordPress memory usage with a clean, lightweight dashboard.

== Description ==
Monitor your WordPress memory usage with a clean, lightweight dashboard.
Memory Health helps you monitor your website memory usage in real time. It is designed to stay lightweight and fast—with no telemetry, tracking, external API requests, heavy JavaScript frameworks, or scheduled background tasks.
Memory Health works immediately after activation with no complicated setup required.

= Features =
• Real-time memory usage dashboard.
• Health status indicators.
• Memory thresholds, limits, and recommendations.
• Read-only PHP memory, object cache, OPcache, garbage collection, and extension diagnostics.
• On-demand analysis of the stored size of autoloaded options.
• Live admin bar memory indicator.
• Dashboard widget.
• Review and copy a server report with autoloaded option size and object cache status.
• Admin memory threshold alerts.
• Lightweight and fast.

= Why Use Memory Health? =
High memory usage can cause:
• Failed plugin updates.
• Slow admin pages.
• Backup failures.
• WooCommerce instability.
• White screen errors.

Memory Health helps you quickly understand whether your site memory usage is healthy. Built for WordPress users who want a simple, modern, and lightweight way to monitor memory health.

= Got A Suggestion? =
Like to see a new feature added—something you consider beneficial to all plugin users? Just click the support button (top right) and send me a message and I will do my very best to accommodate you.

== Installation ==
1. Upload the memory-health folder to /wp-content/plugins/.
2. Activate Memory Health from the Plugins screen.
3. Open Memory Health in the WordPress admin sidebar.
When installing from a repository archive, rename the extracted folder to memory-health before uploading or running Plugin Check. The plugin's text domain is memory-health.

== Frequently Asked Questions ==
= Does Memory Health track data? =
No. Memory Health does not send telemetry, tracking data, or external API requests.
= Does Memory Health store historical memory data? =
No. Current versions focus on current memory usage, peak usage, health status, server information, and a copyable report.
= Who can view Memory Health? =
Administrators with the manage_options capability can access Memory Health.
= How do the status thresholds relate to admin alerts? =
Dashboard status levels begin at 70% (warning), 85% (danger), and 90% (critical). The admin notice has a separate configurable trigger. Percentages use the WordPress default memory limit, falling back to the PHP runtime limit if necessary.
= What does the Diagnose tab measure? =
It shows a snapshot of the current admin request and available PHP runtime settings. The OPcache health summary shows shared PHP code-cache memory, not request memory. It flags at most 10% free memory as nearing capacity, and reports a full cache when OPcache says it is full or no memory remains. A full cache can also be caused by exhausted cache keys. Statistics may be unavailable or shared between sites and requests.
= What does the Autoloaded Options tab show? =
It shows the total stored size and the 10 largest autoloaded option values for the current site, without displaying the values. On multisite, network-level options and other sites are excluded. Stored size is not the same as PHP memory usage. Option names do not reliably identify their owner; consult the relevant plugin or theme author before changing or deleting options. The full analysis runs only when this tab is opened; the Support Report tab separately queries the total. These queries can take longer on large databases.
= What does the support report include? =
It includes server and memory details, external object cache status, and the total stored size of autoloaded options. It does not include option names or values. The server IP is included only if enabled in settings. Review the report before sharing it.
= How do I hide the review request? =
Dismiss it for the current page view, or select "I've already reviewed it" to hide it for your account. The plugin cannot verify WordPress.org reviews.

== Screenshots ==
1. Main Dashboard.
2. Admin Bar Indicator.
3. Settings & Notifications.
4. Dashboard Widget.

== Changelog ==
= 1.0.3 =
• Bug fixes, cosmetic changes, and new features.
= 1.0.2 =
• Bug fixes, cosmetic changes, and new features.
= 1.0.1 =
• Edit readme.txt and include missing images.
= 1.0.0 =
• Initial release.
