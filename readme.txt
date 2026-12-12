=== Site Memory Inspector ===

Contributors: BudComSol
Tags: memory, memory usage, memory limit, memory health, memory inspector
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Monitor your WordPress memory usage with a clean, lightweight dashboard.

== Description ==

Monitor your WordPress memory usage with a clean, lightweight dashboard.

Site Memory Inspector helps you monitor your website memory usage in real time.

Site Memory Inspector is designed to stay lightweight and fast.

No telemetry, tracking, external API requests, heavy JavaScript frameworks, or scheduled background tasks.

Site Memory Inspector works immediately after activation with no complicated setup required.


Features:

* Real-time memory usage dashboard.
* Health status indicators.
* Memory thresholds, limits, and recommendations.
* Read-only PHP memory, OPcache, garbage collection, and extension diagnostics.
* On-demand plugin-by-plugin homepage peak memory comparisons.
* Live admin bar memory indicator. 

* Dashboard widget.
* Copy server report.                                        
* Admin memory threshold alerts.
* Lightweight and fast.                               



== Why Use Site Memory Inspector? ==

High memory usage can cause:

* Failed plugin updates.
* Slow admin pages.
* Backup failures.
* WooCommerce instability.
* White screen errors.

Site Memory Inspector helps you quickly understand whether your site memory usage is healthy.

Built for WordPress users who want a simple, modern, and lightweight way to monitor memory health.


== Installation ==

1. Upload the `memory-health` folder to `/wp-content/plugins/`.
2. Activate Site Memory Inspector from the Plugins screen.
3. Open Site Memory Inspector in the WordPress admin sidebar.


== Frequently Asked Questions ==

Q1 - Does Site Memory Inspector track data?

A1 - No, Site Memory Inspector does not send telemetry, tracking data, or external API requests.

Q2 - Does Site Memory Inspector store historical memory data?

A2 - No, current versions focus on current memory usage, peak usage, health status, server information, and a copyable report.

Q3 - Who can view Site Memory Inspector?

A3 - Administrators with the `manage_options` capability can access Site Memory Inspector.

Q4 - How do the status thresholds relate to admin alerts?

A4 - Dashboard status levels begin at 70% (warning), 85% (danger), and 90% (critical). The admin notice has a separate configurable trigger. Percentages use the WordPress default memory limit, falling back to the PHP runtime limit if necessary.

Q5 - What does the Diagnose tab measure?

A5 - It shows a snapshot of the current admin request and available PHP runtime settings. Other requests may use different amounts of memory or different settings. OPcache statistics may be unavailable or shared between requests.

Q6 - How does the Plugin Profiler work?

A6 - An administrator starts anonymous loopback homepage requests: one baseline and one with each active plugin excluded from that request. The peak difference is an estimate, not the plugin's own allocation. Caching, plugin dependencies and request variation affect results; other URLs and admin requests may differ. Testing can cause errors or side effects, so use a staging site first. Must-use plugins are not tested. Multisite profiling requires a super administrator. The profiler requires loopback requests, direct access to its PHP endpoint, and a plugin URL on the same origin as the WordPress site URL; unusual WordPress directory layouts or server restrictions may prevent it from running.


== Screenshots ==

1. Main Dashboard.
2. Admin Bar Indicator.
3. Settings & Notifications.
4. Dashboard Widget.

== Changelog ==

= = 1.0.1 = Edit readme.txt, include missing images.

= = 1.0.0 = Initial release.
