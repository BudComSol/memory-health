<div align="center">
  <img src="assets/banner-772x250.webp" alt="Memory Health for WordPress" width="772">
</div>

# Memory Health

**A clear, lightweight way to understand WordPress memory health.**

Memory Health puts real-time memory information into your WordPress admin, so you can spot trouble early, diagnose a slower or unstable site, and share useful server details without hunting through configuration files.

It is fast, focused, and designed to stay out of your site's way:

- No telemetry or tracking
- No external API requests
- No heavy JavaScript frameworks
- No scheduled background tasks
- No historical data collection

## See what is happening

Memory Health gives you a clean dashboard for the memory available to the current WordPress request, with a visual usage gauge and plain-language health status.

| Status | Usage threshold |
| --- | --- |
| Healthy | Below 70% |
| Warning | 70% and above |
| Danger | 85% and above |
| Critical | 90% and above |

The dashboard shows current usage, peak usage, the WordPress memory limit, and the PHP memory limit. Because memory use changes between requests and screens, the plugin also makes clear that dashboard figures are measurements of the current admin page load.

## Built for useful answers

### Five focused views

- **Dashboard** - See current usage, peak usage, health status, server details, and WordPress/PHP limits at a glance.
- **Thresholds** - Configure optional admin bar, dashboard widget, footer, alert, refresh, and notification settings.
- **Diagnose** - Inspect PHP limits and functions, OPCache availability and memory health, garbage collection, extensions, object cache status, and other runtime details.
- **Autoloaded Options** - Review the stored size of autoloaded options and identify the ten largest values on the current site.
- **Support Report** - Generate a copyable report with memory, server, theme, database, object cache, and autoloaded-option details.

### Keep an eye on the rest of WordPress

- Optional live memory indicator in the WordPress admin bar
- Optional WordPress dashboard widget
- Optional memory details in the admin footer
- Optional configurable admin notices for administrators and selected roles
- Configurable warning thresholds at 70%, 80%, or 90%
- Session or daily notice dismissal
- Automatic dashboard refresh at 30, 60, or 120-second intervals

The Plugins page includes a review request. Dismissing it hides it for the current page view; choose **I've already reviewed it** to stop showing it for your account. The plugin cannot verify reviews on WordPress.org.

### Diagnose without changing anything

Memory Health's diagnostic views are read-only snapshots. It does not modify PHP settings, clear caches, delete options, or rewrite configuration files.

The Autoloaded Options view runs its database analysis only when opened. For the largest options, names are shown but values are never displayed. Option ownership is not inferred: consult the relevant plugin or theme author before changing or deleting an option.

## Requirements

- WordPress 6.0 or newer
- PHP 7.4 or newer

## Installation

### From WordPress

1. Search for **Memory Health** in **Plugins > Add Plugin**.
2. Install and activate the plugin.
3. Open **Memory Health** from the WordPress admin sidebar.

### From a repository archive

1. Download or clone this repository.
2. Rename the extracted directory to `memory-health`.
3. Upload it to `/wp-content/plugins/`.
4. Activate **Memory Health** in the WordPress admin.

## Privacy and sharing

Memory Health makes no external requests and stores no historical memory data.

The plugin can generate a support report for sharing, but it only includes the server IP when you enable **Show server IP** in the settings. The report does not include autoloaded option names or values. Review every report before sharing it.

## Frequently asked questions

### Does Memory Health track website visitors or send telemetry?

No. It does not use tracking, telemetry, or external API requests.

### Does it monitor memory continuously?

No. Measurements are captured when WordPress renders a dashboard, widget, admin bar, footer, or alert view. This keeps the plugin lightweight and avoids background work.

### Which users can open the plugin?

The Memory Health pages require the `manage_options` capability.

### What do the status thresholds mean?

The dashboard status changes at 70% (Warning), 85% (Danger), and 90% (Critical). Admin alerts use a separate configurable threshold of 70%, 80%, or 90%.

Percentages use `WP_MEMORY_LIMIT` when available, with the PHP runtime memory limit as a fallback.

### What does the Diagnose tab measure?

It snapshots the current admin request and available PHP runtime settings. OPCache data describes shared PHP code-cache memory, not WordPress request memory. Statistics may be unavailable or shared between sites and requests.

### What does the support report include?

It includes WordPress, PHP, memory, database, server, theme, external object cache, and current-site autoloaded-option size information.

## License

Memory Health is licensed under the [GNU General Public License v2 or later](LICENSE).
