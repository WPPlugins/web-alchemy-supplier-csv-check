=== Web Alchemy Supplier CSV Check ===
Contributors: webalchemy
Tags: csv, supplier, catalog, preview
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Check a supplier CSV in WordPress before importing it. Preview rows and find column or encoding problems without changing products.

== Description ==

Open Tools > Supplier CSV Check and choose a local file. See the detected separator, data-row count, and the first eight data rows. The check examines the entire file, not just the preview. It reports missing or duplicate column names, mismatched field counts, and invalid or oversized text.

Accepts UTF-8 CSV with a header, comma or semicolon separators, standard double-quoted fields, and optional UTF-8 BOM. Limits: 10 MiB or the site's lower limit, 5,000 data rows, 100 columns, and 64 KiB per field. Record numbers include the header and continue across blank records. Cells and column labels in the preview are shortened to 160 characters where needed.

The tool checks CSV structure, not product identifiers, prices, image links, or importer-specific mappings. It does not import, edit, or publish products.

== Installation ==

1. Install and activate Web Alchemy Supplier CSV Check.
2. As a site administrator, open Tools > Supplier CSV Check.
3. Choose a UTF-8 CSV and select Check CSV.

== Frequently Asked Questions ==

= Does it require WooCommerce? =

No. It checks the file without connecting to a product catalog.

= Where is the file stored? =

The plugin reads the temporary file supplied by PHP. It does not save the file or its content to the Media Library, database, or an external service.

= Does passing guarantee a successful import? =

No. The check is structural. Your importer may require SKU, price, and other particular values or columns.

= Where are the import and automation tools? =

The separate paid WA Product Feeds plugin provides mapped CSV, XML and XLSX import, supplier tools, scheduling and feed generation. The Free plugin has no license or locked controls. Both plugins can be installed together without moving or changing settings.

== Changelog ==

= 1.0.0 =
* Initial release with local CSV inspection and a bounded preview.
