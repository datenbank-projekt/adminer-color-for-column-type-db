# Adminer: Color for Column Types (Database-Aware)

`color-for-column-type-db` is an Adminer plugin that adds visual cues to the data
displayed on Adminer's table-selection page. It colors cells according to their
database column types and adds additional markers for primary keys, foreign keys,
automatically generated values, and SQL `NULL` values.

The plugin is designed to use metadata exposed by Adminer's active database driver
rather than querying a database vendor's system catalog directly. Its aim is to be
DBMS-independent wherever the installed Adminer driver exposes the required
metadata. Actual metadata availability and type names vary between drivers, so
support for a particular DBMS/driver should be verified in that environment.

The plugin builds on the work of **[dungsaga](https://github.com/dungsaga)**, in particular the
[`color-for-column-type.php`](https://github.com/dungsaga/adminer-plugins)
plugin and the related
[Adminer plugin commits by dungsaga](https://github.com/dungsaga/adminer-plugins/commits?author=dungsaga).
This version extends the approach by deriving column information from Adminer's
database-driver metadata and by recognizing additional database properties.

## Features

- Classifies column types and applies corresponding foreground and background colors.
- Uses alternating (zebra-striped) background shades for most data-type categories.
- Identifies primary-key columns.
- Identifies columns that are the source of a foreign-key relationship.
- Marks auto-increment/identity and generated columns.
- Identifies actual SQL `NULL` values in Adminer's rendered output.
- Highlights the complete row under the mouse pointer by darkening the existing
  cell backgrounds.
- Keeps Adminer's normal page rendering intact if metadata retrieval is unavailable
  or fails.

## Data-type color scheme

The colors below are the defaults defined in the plugin's CSS. “Odd” and “even”
refer to the matching table-row selectors (`nth-child(odd)` and `nth-child(even)`).

| Data category | Typical types recognized | Text color | Odd-row background | Even-row background |
|---|---|---:|---:|---:|
| Number (`number`) | `tinyint`, `smallint`, `mediumint`, `int`, `integer`, `bigint`, `decimal`, `numeric`, `float`, `double`, `real`, `number`, `serial`, `smallserial`, `bigserial`, `money`, `smallmoney`, `bit` | `purple` | `#FFFFF0` | `#FFFFE0` |
| Boolean (`boolean`) | `bool`, `boolean`; `tinyint(1)` | `darkblue` | `#F0F8FF` | `#E6F2FF` |
| Enum / Set (`enum`) | `enum`, `set`; PostgreSQL enum metadata (`typcategory = E`) | `green` | `#F5FFFA` | `#E8FFF5` |
| Date / Time (`datetime`) | `date`, `time`, `timetz`, `datetime`, `datetime2`, `smalldatetime`, `datetimeoffset`, `timestamp`, `timestamptz`, `year`, `interval` | `darkred` | `#FFFACD` | `#FFF4B8` |
| Text (`text`) | `char`, `varchar`, `nchar`, `nvarchar`, `tinytext`, `text`, `mediumtext`, `longtext`, `clob`, `nclob`, `varchar2`, `nvarchar2`, `xml`, `string`, `long`, `character`, `character varying`, `national character varying` | `#795548` | `#FFF8E1` | `#FFF2CC` |
| Binary (`binary`) | `binary`, `varbinary`, `tinyblob`, `blob`, `mediumblob`, `longblob`, `bytea`, `raw`, `image`, `bfile`, `long raw` | `#555` | `#F0F0F0` | `#E5E5E5` |
| JSON (`json`) | `json`, `jsonb` | `#795548` | `#FFF3E0` | `#FFE9CC` |
| Spatial (`spatial`) | `geometry`, `point`, `linestring`, `polygon`, `multipoint`, `multilinestring`, `multipolygon`, `geometrycollection`, `geography` | `#00695C` | `#E0F2F1` | `#CDEAE7` |
| UUID (`uuid`) | `uuid`, `uniqueidentifier`, `guid` | `#4527A0` | `#F3E5F5` | `#EADCF0` |
| Network (`network`) | `inet`, `inet4`, `inet6`, `cidr`, `macaddr`, `macaddr8` | `#1565C0` | `#E3F2FD` | `#D2E8FA` |
| Vector (`vector`) | `vector` | `#6A1B9A` | `#F3E5F5` | `#EADCF0` |
| Other / unknown (`other`) | Types not matched by the classifier | `#555` | No category background is specified | No category background is specified |

The list describes the type names explicitly handled by the current classifier. A
driver may report a type using a different name or metadata representation. In
that case, the column may be assigned to `other` until the classifier is extended.

### Additional cell markers

These markers supplement the type color; they do not replace the data-type class.

| Database property | CSS class added by the plugin | Default appearance |
|---|---|---|
| Primary key | `primary_key` | Bold text and a 3 px solid blue left border (`#1976D2`) |
| Foreign-key source column | `fk_value` | 1 px dashed orange border |
| Auto-increment / identity column | `auto_generated` | Dotted underline |
| Generated/computed column | `auto_generated` | Dotted underline |
| SQL `NULL` value | `null` | Italic, gray text (`#999`) |

A column can receive more than one class. For example, a numeric primary-key
column can have both `number` and `primary_key`; a foreign-key column can have
its normal type color as well as `fk_value`.

`auto_generated` is used for both auto-increment/identity metadata and generated
columns. The current CSS therefore gives both properties the same dotted
underline.

### Row hover

When the pointer moves over a data row, the plugin overlays a translucent black
gradient on each cell:

```css
#content #table tbody tr:hover > td {
    background-image: linear-gradient(
        rgba(0, 0, 0, 0.08),
        rgba(0, 0, 0, 0.08)
    ) !important;
}
```

This approach darkens the existing cell backgrounds instead of replacing them.
Consequently, the data-type colors remain visible while the hovered row is
highlighted. Change the alpha value (`0.08`) to adjust the effect: a larger value
produces stronger darkening.

## How it works

1. The plugin's `tablesPrint()` hook checks whether Adminer is displaying a
   selected table (`$_GET["select"]`).
2. It obtains column metadata through `Adminer\\fields($table)`.
3. If available, it also reads index metadata through `Adminer\\indexes($table)`
   and foreign-key metadata through `Adminer\\foreign_keys($table)`.
4. It classifies each column using the reported type and, where relevant, the
   driver's metadata. Primary-key columns are identified from field metadata
   and, as a fallback/additional source, primary-index metadata. Foreign-key
   source columns are identified from foreign-key metadata.
5. The resulting classes are associated with Adminer's column-header IDs.
6. JavaScript runs after `DOMContentLoaded`, matches each body cell to its
   corresponding header (using `cellIndex`), and adds the classes to the cell.
   This accounts for Adminer's optional leading row-selection column.
7. SQL `NULL` is detected from Adminer's rendered `<i>NULL</i>` element rather
   than by comparing cell text. This avoids treating an ordinary text value
   containing the word `NULL` as a database null.

Metadata access is guarded. If the driver does not provide a metadata function,
or metadata processing raises an exception, the plugin avoids interrupting
Adminer's normal page rendering. In such a case, some or all metadata-based
formatting may not be applied.

## Installation

The plugin file is:

```text
color-for-column-type-db.php
```

Install it using the plugin-loading mechanism of your Adminer setup, alongside
your other Adminer plugins. The plugin defines the class
`AdminerColorForColumnTypeDB`; make sure your plugin loader includes the file and
registers/instantiates that class in the same way as the other plugins in your
installation.

The implementation was developed against the **Adminer 6.3.2 API**. Compatibility
with other Adminer versions and database drivers has not been established by
that statement and should be tested.

## Customizing the colors and appearance

All visual formatting is defined in the `<style>` block in
`color-for-column-type-db.php`. To customize the appearance:

1. Find the CSS rule for the relevant class, for example `td.number` or
   `td.spatial`.
2. Change its `color` property to change the text color.
3. Change the `background-color` values in the `nth-child(odd)` and
   `nth-child(even)` rules to change the alternating cell backgrounds.
4. Adjust the row-hover alpha value in the `rgba(0, 0, 0, 0.08)` gradient.
5. Modify the marker rules (`primary_key`, `fk_value`, `auto_generated`, `null`)
   independently of the data-type colors.

For example, to make numeric cells use a different text color and softer
backgrounds, edit the corresponding rules:

```css
#content #table td.number {
    color: #5e35b1;
}

#content #table tr:nth-child(odd) td.number {
    background-color: #faf7ff;
}

#content #table tr:nth-child(even) td.number {
    background-color: #f0eaff;
}
```

The CSS selectors are scoped to Adminer's `#content #table` data table. Keep the
selectors scoped in this way to avoid unintentionally changing other Adminer
tables or page elements.

### Adding or changing type mappings

Type recognition is implemented in the data-type classification section of
`color-for-column-type-db.php`. To add a type:

1. Determine the type name returned by the relevant Adminer driver in the
   `$field["type"]` metadata.
2. Add that normalized name to the appropriate `in_array()` list, or add a
   dedicated classification condition if the metadata requires it.
3. Add or adjust the CSS rules for the class if a new category is introduced.

The classifier uses the normalized type name and, for selected cases, additional
metadata such as `full_type` and PostgreSQL's `typcategory`. A type's availability
and exact reported name depend on the driver.

## Demo SQL

The file `color-for-column-type-db_demoSQL.sql` contains a **MySQL/MariaDB**
demonstration schema and sample data. It creates:

- `test_column_types`, covering numeric, boolean/bit, enum/set, date/time,
  character, binary/BLOB, JSON, spatial, generated, and UUID-as-character
  columns;
- `test_column_types_reference`, a reference table used to demonstrate foreign
  keys;
- foreign-key constraints and sample reference values.

The script also includes `SELECT` output joining the test table to its reference
table. The demo SQL is intended for MySQL/MariaDB; it is not a DBMS-neutral
installation script. Review the `DROP TABLE` statements before running it,
because they remove existing tables with those names.

## Screenshot

<img width="6499" height="397" alt="image" src="https://github.com/user-attachments/assets/89f7cea1-3ab6-4f0e-8670-00947c23ed62" />

Better resolution image:

<img width="858" height="1570" alt="image" src="https://github.com/user-attachments/assets/1523ec38-2d43-473b-b552-b77938c351c6" />


## Compatibility and limitations

- The plugin relies on metadata functions exposed by Adminer's active driver.
  DBMS independence is therefore conditional on the driver's metadata support;
  it does not mean every DBMS and every type is automatically supported.
- The classifier recognizes the type names listed above. Vendor-specific aliases
  or driver-specific metadata formats may require additional mappings.
- Primary-key, foreign-key, and generated-value markers are only available when
  the driver exposes the relevant metadata fields.
- The implementation was tested against the Adminer 6.3.2 API. The included demo
  SQL specifically targets MySQL/MariaDB.
- If metadata retrieval fails, the plugin is designed to fail safely rather than
  stop Adminer's page rendering; the expected consequence is missing metadata
  styling for that page.

## License

The PHP file declares the **GNU General Public License, version 3 (GPL-3.0)**.
