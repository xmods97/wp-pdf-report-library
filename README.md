# PDF Report Library

A small WordPress plugin that automatically collects PDF files from published posts, groups them by year, and displays them through the `[pdf_report_library]` shortcode.

## Features

- Finds PDFs in links, WordPress File blocks, embeds, and plain PDF URLs.
- Supports multiple PDFs in a single post.
- Groups reports by detected year.
- Lazy-loads PDF viewers only after a visitor clicks the view button.
- Includes a simple GitHub-based update manifest.

## Shortcode

```text
[pdf_report_library]
[pdf_report_library category="reports"]
[pdf_report_library category_ids="12,34"]
[pdf_report_library years="2022,2023,2024"]
[pdf_report_library open_year="none"]
```

## Updates

The plugin checks `update.json` on the default GitHub branch. For a new release, update the plugin version in `wp-pdf-report-library.php` and the `version` value in `update.json`.
