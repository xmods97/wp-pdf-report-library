=== PDF Report Library ===
Contributors: open-source-contributors
Requires at least: 5.8
Requires PHP: 7.4
Stable tag: 1.0.0

Automatically collects PDF files from WordPress posts and groups them by year.

== Встановлення ==

1. Upload the plugin ZIP in WordPress Plugins → Add New → Upload Plugin.
2. Activate the plugin.
3. Add the shortcode to any page:

[pdf_report_library]

== Параметри шорткоду ==

[pdf_report_library]
All published posts containing at least one PDF.

[pdf_report_library category="zvitnist"]
Only posts from a category with the given slug.

[pdf_report_library category_ids="139,141,143"]
Only posts from the specified category IDs.

[pdf_report_library years="2022,2023,2024"]
Only the specified years.

[pdf_report_library open_year="none"]
All years initially collapsed. By default, the latest year is expanded.

== Year detection ==

The plugin checks the post title and then its category names/slugs for a four-digit year.
If no year is found, it uses the post publication year.

== Supported PDF sources ==

PDF URLs are detected in:

* посиланнях `<a href="...pdf">`;
* блоках WordPress File `<object data="...pdf">`;
* `<embed src="...pdf">`;
* звичайних текстових URL, що закінчуються на `.pdf`.

Multiple PDFs in one post are displayed separately. Duplicate URLs are removed.
