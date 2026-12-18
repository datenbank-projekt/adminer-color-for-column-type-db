<?php
/**
 * Adminer plugin: Color for column types and database properties.
 *
 * The plugin uses Adminer's database-driver metadata functions.
 * It supports the metadata structures provided by the installed
 * Adminer drivers instead of querying database-specific catalogs.
 *
 * Features:
 * - Data type classification
 * - Primary key identification
 * - Foreign key identification
 * - Auto-generated column identification
 * - NULL value identification
 * - Zebra-striped backgrounds
 *
 * Tested against the Adminer 6.3.2 API.
 *
 * @category Plugin
 * @author Olaf Nöhring, https://datenbank-projekt.de (with ChatGPT), based on color-for-column-type.php from https://github.com/dungsaga/adminer-plugins
 * @date 2026-12-18
 * @license GNU General Public License, version 3
 */

class AdminerColorForColumnTypeDB
{
    /**
     * Prints CSS and JavaScript for the selected table.
     *
     * Adminer's tablesPrint() hook is called while printing the
     * navigation menu. The metadata is therefore collected here
     * and applied to the data table after DOMContentLoaded.
     *
     * @param array $tables Available tables
     */
    function tablesPrint($tables)
    {
        $columnClasses = array();

        /*
         * Read metadata only on the data selection page.
         */
        if (
            isset($_GET["select"])
            && $_GET["select"] !== ""
            && function_exists('Adminer\\fields')
        ) {
            $table = $_GET["select"];

            try {
                /*
                 * --------------------------------------------------
                 * 1. Read field metadata from the active DB driver
                 * --------------------------------------------------
                 */
                $fields = Adminer\fields($table);

                /*
                 * --------------------------------------------------
                 * 2. Read indexes, if supported by the driver
                 * --------------------------------------------------
                 */
                $indexes = array();

                if (function_exists('Adminer\\indexes')) {
                    $indexes = Adminer\indexes($table);
                }

                /*
                 * --------------------------------------------------
                 * 3. Read foreign keys, if supported by the driver
                 * --------------------------------------------------
                 */
                $foreignKeys = array();

                if (function_exists('Adminer\\foreign_keys')) {
                    $foreignKeys = Adminer\foreign_keys($table);
                }

                /*
                 * --------------------------------------------------
                 * 4. Collect primary key columns
                 * --------------------------------------------------
                 *
                 * The field metadata is preferred. The index metadata
                 * provides an additional fallback.
                 */
                $primaryColumns = array();

                foreach ($fields as $fieldName => $field) {
                    if (!empty($field["primary"])) {
                        $primaryColumns[$fieldName] = true;
                    }
                }

                foreach ($indexes as $index) {
                    if (
                        isset($index["type"])
                        && $index["type"] === "PRIMARY"
                        && !empty($index["columns"])
                    ) {
                        foreach ($index["columns"] as $column) {
                            $primaryColumns[$column] = true;
                        }
                    }
                }

                /*
                 * --------------------------------------------------
                 * 5. Collect foreign key source columns
                 * --------------------------------------------------
                 */
                $foreignColumns = array();

                foreach ($foreignKeys as $foreignKey) {
                    if (!empty($foreignKey["source"])) {
                        foreach ($foreignKey["source"] as $column) {
                            $foreignColumns[$column] = true;
                        }
                    }
                }

                /*
                 * --------------------------------------------------
                 * 6. Classify every field
                 * --------------------------------------------------
                 */
                foreach ($fields as $fieldName => $field) {

                    $classes = array();

                    $type = strtolower(
                        isset($field["type"])
                            ? trim($field["type"])
                            : ""
                    );

                    $fullType = strtolower(
                        isset($field["full_type"])
                            ? trim($field["full_type"])
                            : $type
                    );

                    
                    /*
                     * --------------------------------------------------
                     * DATA TYPE CLASSIFICATION
                     * Supports MySQL/MariaDB and other Adminer drivers.
                     * --------------------------------------------------
                     */

                    // Normalize type name.
                    $type = strtolower(trim($type));

                    /*
                     * BOOLEAN
                     */
                    if (in_array($type, array(
                        'bool',
                        'boolean'
                    ), true)) {

                        $classes[] = 'boolean';

                    }
                    elseif (
                        $type === 'tinyint'
                        && preg_match(
                            '/^tinyint\s*\(\s*1\s*\)/i',
                            $fullType
                        )
                    ) {

                        $classes[] = 'boolean';

                    }

                    /*
                     * ENUM / SET
                     */
                    elseif (
                        in_array($type, array(
                            'enum',
                            'set'
                        ), true)
                        || (
                            isset($field['typcategory'])
                            && $field['typcategory'] === 'E'
                        )
                    ) {

                        $classes[] = 'enum';

                    }

                    /*
                     * DATE / TIME
                     */
                    elseif (in_array($type, array(
                        'date',
                        'time',
                        'timetz',
                        'datetime',
                        'datetime2',
                        'smalldatetime',
                        'datetimeoffset',
                        'timestamp',
                        'timestamptz',
                        'year',
                        'interval'
                    ), true)) {

                        $classes[] = 'datetime';

                    }

                    /*
                     * JSON
                     */
                    elseif (in_array($type, array(
                        'json',
                        'jsonb'
                    ), true)) {

                        $classes[] = 'json';

                    }

                    /*
                     * BINARY / BLOB
                     */
                    elseif (in_array($type, array(
                        'binary',
                        'varbinary',
                        'tinyblob',
                        'blob',
                        'mediumblob',
                        'longblob',
                        'bytea',
                        'raw',
                        'image',
                        'bfile',
                        'long raw'
                    ), true)) {

                        $classes[] = 'binary';

                    }

                    /*
                     * SPATIAL / GEOMETRY
                     */
                    elseif (in_array($type, array(
                        'geometry',
                        'point',
                        'linestring',
                        'polygon',
                        'multipoint',
                        'multilinestring',
                        'multipolygon',
                        'geometrycollection',
                        'geography'
                    ), true)) {

                        $classes[] = 'spatial';

                    }

                    /*
                     * UUID / GUID
                     */
                    elseif (in_array($type, array(
                        'uuid',
                        'uniqueidentifier',
                        'guid'
                    ), true)) {

                        $classes[] = 'uuid';

                    }

                    /*
                     * NETWORK ADDRESS
                     */
                    elseif (in_array($type, array(
                        'inet',
                        'inet4',
                        'inet6',
                        'cidr',
                        'macaddr',
                        'macaddr8'
                    ), true)) {

                        $classes[] = 'network';

                    }

                    /*
                     * VECTOR
                     */
                    elseif ($type === 'vector') {

                        $classes[] = 'vector';

                    }

                    /*
                     * NUMERIC
                     */
                    elseif (in_array($type, array(
                        'tinyint',
                        'smallint',
                        'mediumint',
                        'int',
                        'integer',
                        'bigint',
                        'decimal',
                        'numeric',
                        'float',
                        'double',
                        'real',
                        'number',
                        'serial',
                        'smallserial',
                        'bigserial',
                        'money',
                        'smallmoney',
                        'bit'
                    ), true)) {

                        $classes[] = 'number';

                    }

                    /*
                     * TEXT / CHARACTER
                     */
                    elseif (in_array($type, array(
                        'char',
                        'varchar',
                        'nchar',
                        'nvarchar',
                        'tinytext',
                        'text',
                        'mediumtext',
                        'longtext',
                        'clob',
                        'nclob',
                        'varchar2',
                        'nvarchar2',
                        'xml',
                        'string',
                        'long',
                        'character',
                        'character varying',
                        'national character varying'
                    ), true)) {

                        $classes[] = 'text';

                    }

                    /*
                     * OTHER / UNKNOWN TYPES
                     */
                    else {

                        $classes[] = 'other';

                    }


                    /*
                     * Primary key.
                     */
                    if (isset($primaryColumns[$fieldName])) {
                        $classes[] = "primary_key";
                    }

                    /*
                     * Foreign key.
                     */
                    if (isset($foreignColumns[$fieldName])) {
                        $classes[] = "fk_value";
                    }

                    /*
                     * Automatically generated values.
                     *
                     * auto_increment covers MySQL/MariaDB identity
                     * columns and the corresponding driver metadata.
                     *
                     * generated covers computed/generated columns.
                     */
                    if (
                        !empty($field["auto_increment"])
                        || !empty($field["generated"])
                    ) {
                        $classes[] = "auto_generated";
                    }

                    /*
                     * Store the classes under the exact header ID
                     * generated by Adminer.
                     *
                     * Adminer uses:
                     * th id='th[bracket_escape(column_name)]'
                     */
                    if ($classes) {
                        $headerId = "th["
                            . Adminer\bracket_escape($fieldName)
                            . "]";

                        $columnClasses[$headerId] = array_values(
                            array_unique($classes)
                        );
                    }
                }

            } catch (\Throwable $e) {

                /*
                 * Do not interrupt Adminer's normal page rendering
                 * if a driver does not provide particular metadata.
                 */
                $columnClasses = array();
            }
        }

        /*
         * ----------------------------------------------------------
         * CSS
         * ----------------------------------------------------------
         */
        ?>
        <style>

						
			/* =================================================
			   DATA TYPE COLORS
			   All backgrounds use zebra stripes.
			   ================================================= */

			/* NUMBER */
			#content #table td.number {
				color: purple;
			}

			#content #table tr:nth-child(odd) td.number {
				background-color: #FFFFF0;
			}

			#content #table tr:nth-child(even) td.number {
				background-color: #FFFFE0;
			}


			/* BOOLEAN */
			#content #table td.boolean {
				color: darkblue;
			}

			#content #table tr:nth-child(odd) td.boolean {
				background-color: #F0F8FF;
			}

			#content #table tr:nth-child(even) td.boolean {
				background-color: #E6F2FF;
			}


			/* ENUM / SET */
			#content #table td.enum {
				color: green;
			}

			#content #table tr:nth-child(odd) td.enum {
				background-color: #F5FFFA;
			}

			#content #table tr:nth-child(even) td.enum {
				background-color: #E8FFF5;
			}


			/* DATE / TIME */
			#content #table td.datetime {
				color: darkred;
				white-space: nowrap;
			}

			#content #table tr:nth-child(odd) td.datetime {
				background-color: #FFFACD;
			}

			#content #table tr:nth-child(even) td.datetime {
				background-color: #FFF4B8;
			}


			/* TEXT */
			#content #table td.text {
				color: #795548;
			}

			#content #table tr:nth-child(odd) td.text {
				background-color: #FFF8E1;
			}

			#content #table tr:nth-child(even) td.text {
				background-color: #FFF2CC;
			}


			/* BINARY */
			#content #table td.binary {
				color: #555;
			}

			#content #table tr:nth-child(odd) td.binary {
				background-color: #F0F0F0;
			}

			#content #table tr:nth-child(even) td.binary {
				background-color: #E5E5E5;
			}


			/* JSON */
			#content #table td.json {
				color: #795548;
			}

			#content #table tr:nth-child(odd) td.json {
				background-color: #FFF3E0;
			}

			#content #table tr:nth-child(even) td.json {
				background-color: #FFE9CC;
			}


			/* SPATIAL */
			#content #table td.spatial {
				color: #00695C;
			}

			#content #table tr:nth-child(odd) td.spatial {
				background-color: #E0F2F1;
			}

			#content #table tr:nth-child(even) td.spatial {
				background-color: #CDEAE7;
			}


			/* UUID */
			#content #table td.uuid {
				color: #4527A0;
				white-space: nowrap;
			}

			#content #table tr:nth-child(odd) td.uuid {
				background-color: #F3E5F5;
			}

			#content #table tr:nth-child(even) td.uuid {
				background-color: #EADCF0;
			}


			/* NETWORK */
			#content #table td.network {
				color: #1565C0;
			}

			#content #table tr:nth-child(odd) td.network {
				background-color: #E3F2FD;
			}

			#content #table tr:nth-child(even) td.network {
				background-color: #D2E8FA;
			}


			/* VECTOR */
			#content #table td.vector {
				color: #6A1B9A;
			}

			#content #table tr:nth-child(odd) td.vector {
				background-color: #F3E5F5;
			}

			#content #table tr:nth-child(even) td.vector {
				background-color: #EADCF0;
			}


			/* OTHER / UNKNOWN TYPES */
			#content #table td.other {
				color: #555;
			}


			/* =================================================
			   DATABASE FUNCTION MARKERS
			   These markers supplement the type colors.
			   ================================================= */

			/* Primary key */
			#content #table td.primary {
				font-weight: bold;
				border-left: 3px solid #1976D2;
			}

			/* Foreign key */
			#content #table td.foreign-key {
				border-right: 2px dashed orange;
			}

			/* AUTO_INCREMENT */
			#content #table td.auto-increment {
				text-decoration: underline;
				text-decoration-style: dotted;
				text-decoration-color: #555;
			}

			/* Generated column */
			#content #table td.generated {
				border-bottom: 2px dotted #795548;
			}


			/* =================================================
			   ADDITIONAL METADATA MARKERS
			   ================================================= */

			/* Primary key (database-independent metadata class) */
			#content #table td.primary_key {
				font-weight: bold;
				border-left: 3px solid #1976D2;
			}

			/* Automatically generated value
			   (AUTO_INCREMENT, IDENTITY, generated expression) */
			#content #table td.auto_generated {
				text-decoration: underline;
				text-decoration-style: dotted;
				text-decoration-color: #555;
			}


			/* =================================================
			   NULL VALUES
			   ================================================= */

			#content #table td.null {
				font-style: italic;
				color: #999;
			}


			/* Foreign key values */
			#content #table td.fk_value {
				border: 1px dashed orange;
			}


			/* =================================================
			   ROW HOVER HIGHLIGHT
			   Highlight the entire row on mouse over.
			   ================================================= */

			#content #table tbody tr:hover > td {
				background-image: linear-gradient(
					rgba(0, 0, 0, 0.08),
					rgba(0, 0, 0, 0.08)
				) !important;
			}

        </style>

        <script <?php echo Adminer\nonce(); ?>>
        document.addEventListener('DOMContentLoaded', function () {

            const table = document.querySelector('#table');

            if (!table) {
                return;
            }

            /*
             * Header cells include the optional leading selection
             * column. This is important because td.cellIndex uses
             * the same table-column numbering.
             */
            const headers = Array.from(
                table.querySelectorAll('thead td, thead th')
            );

            /*
             * Metadata generated by the PHP database-driver layer.
             */
            const columnClasses = <?php
                echo json_encode(
                    $columnClasses,
                    JSON_HEX_TAG
                    | JSON_HEX_APOS
                    | JSON_HEX_QUOT
                    | JSON_HEX_AMP
                );
            ?>;

            /*
             * Apply metadata-based classes to every data cell.
             */
            table.querySelectorAll('tbody td').forEach(function (td) {

                const header = headers[td.cellIndex];

                if (header) {

                    const classes = columnClasses[header.id];

                    if (classes) {
                        classes.forEach(function (className) {
                            td.classList.add(className);
                        });
                    }
                }

                /*
                 * Adminer renders an actual SQL NULL as:
                 *
                 * <i>NULL</i>
                 *
                 * This is more reliable than comparing innerText,
                 * because a normal text value could also be "NULL".
                 */
                const nullElement = td.querySelector('i');

                if (
                    nullElement
                    && nullElement.textContent.trim() === 'NULL'
                ) {
                    td.classList.add('null');
                }
            });
        });
        </script>
        <?php
    }
}
