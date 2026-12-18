-- ============================================================
-- Test table for Adminer plugin: color-for-column-type
-- Database: MySQL / MariaDB
-- Date: 2026-12-18
-- Author: Olaf Nöhring, https://datenbank-projekt.de (with ChatGPT)
-- ============================================================

DROP TABLE IF EXISTS test_column_types;

CREATE TABLE test_column_types
(
    -- Primary key
    id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    -- Integer types
    tinyint_value       TINYINT,
    smallint_value      SMALLINT,
    mediumint_value     MEDIUMINT,
    int_value           INT,
    bigint_value        BIGINT,
    unsigned_value      INT UNSIGNED,

    -- Decimal and floating point
    decimal_value       DECIMAL(12,2),
    numeric_value       NUMERIC(10,4),
    float_value         FLOAT,
    double_value        DOUBLE,

    -- Boolean / bit
    boolean_value       BOOLEAN,
    bit_value           BIT(8),

    -- ENUM and SET
    enum_value          ENUM('new', 'active', 'inactive', 'deleted'),
    set_value           SET('read', 'write', 'delete', 'admin'),

    -- Date and time
    date_value          DATE,
    time_value          TIME,
    datetime_value      DATETIME,
    timestamp_value     TIMESTAMP NULL DEFAULT NULL,
    year_value          YEAR,

    -- Character types
    char_value          CHAR(10),
    varchar_value       VARCHAR(255),
    tinytext_value      TINYTEXT,
    text_value          TEXT,
    mediumtext_value    MEDIUMTEXT,
    longtext_value      LONGTEXT,

    -- Binary types
    binary_value        BINARY(8),
    varbinary_value     VARBINARY(255),
    tinyblob_value      TINYBLOB,
    blob_value          BLOB,
    mediumblob_value    MEDIUMBLOB,
    longblob_value      LONGBLOB,

    -- JSON
    json_value          JSON,

    -- Spatial
    point_value         POINT,
    geometry_value      GEOMETRY,

    -- Generated / calculated column
    generated_value     BIGINT
                        GENERATED ALWAYS AS (int_value * 2) STORED,

    -- UUID represented as character data
    uuid_value          CHAR(36),

    -- Primary key constraint
    PRIMARY KEY (id),

    -- Additional index
    INDEX idx_test_enum (enum_value),
    INDEX idx_test_date (date_value)

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;



INSERT INTO test_column_types
(
    tinyint_value,
    smallint_value,
    mediumint_value,
    int_value,
    bigint_value,
    unsigned_value,

    decimal_value,
    numeric_value,
    float_value,
    double_value,

    boolean_value,
    bit_value,

    enum_value,
    set_value,

    date_value,
    time_value,
    datetime_value,
    timestamp_value,
    year_value,

    char_value,
    varchar_value,
    tinytext_value,
    text_value,
    mediumtext_value,
    longtext_value,

    binary_value,
    varbinary_value,
    tinyblob_value,
    blob_value,
    mediumblob_value,
    longblob_value,

    json_value,

    point_value,
    geometry_value,

    uuid_value
)
VALUES

-- Record 1: Normal values
(
    100, 1000, 100000, 1000000, 10000000000, 4000000000,
    12345.67, 1234.5678, 12.34, 123456.789,
    TRUE, b'10101010',
    'active', 'read,write',
    '2026-12-18', '12:30:45', '2026-12-18 12:30:45',
    '2026-12-18 12:30:45', 2026,
    'CHAR TEST', 'VARCHAR test value',
    'Tiny text example',
    'This is a longer text value for testing.',
    'Medium text example',
    'Long text example',
    '12345678', 'Binary test',
    X'414243', X'444546', X'474849', X'4A4B4C',
    '{"name":"Alpha","active":true,"count":10}',
    ST_GeomFromText('POINT(7.1 50.7)'),
    ST_GeomFromText('POINT(7.1 50.7)'),
    '550e8400-e29b-41d4-a716-446655440000'
),

-- Record 2: NULL values
(
    NULL, NULL, NULL, NULL, NULL, NULL,
    NULL, NULL, NULL, NULL,
    NULL, NULL,
    NULL, NULL,
    NULL, NULL, NULL, NULL, NULL,
    NULL, NULL, NULL, NULL, NULL, NULL,
    NULL, NULL, NULL, NULL, NULL, NULL,
    NULL,
    NULL, NULL,
    NULL
),

-- Record 3: Empty strings and zero values
(
    0, 0, 0, 0, 0, 0,
    0.00, 0.0000, 0, 0,
    FALSE, b'00000000',
    'new', '',
    '2000-01-01', '00:00:00', '2000-01-01 00:00:00',
    NULL, 2000,
    '', '', '', '', '', '',
    '', '', X'', X'', X'', X'',
    '{"empty":"","number":0,"boolean":false}',
    NULL, NULL,
    '00000000-0000-0000-0000-000000000000'
),

-- Record 4: Larger values
(
    127, 32767, 8388607, 2147483647,
    9223372036854775807, 4294967295,
    9999999999.99, 999999.9999,
    3.40282e+38, 1.7976931348623157e+308,
    TRUE, b'11111111',
    'deleted', 'read,write,delete,admin',
    '9999-12-31', '23:59:59', '9999-12-31 23:59:59',
    NULL, 2155,
    'MAX VALUE', 'Maximum test value',
    'Maximum tiny text',
    'Maximum-oriented text test',
    'Medium text test',
    'Long text test',
    'ABCDEFGH', 'Maximum binary test',
    X'414243444546',
    X'414243444546',
    X'414243444546',
    X'414243444546',
    '{"maximum":true,"value":999999999}',
    ST_GeomFromText('POINT(180 90)'),
    ST_GeomFromText('POINT(180 90)'),
    'ffffffff-ffff-ffff-ffff-ffffffffffff'
),

-- Record 5: Mixed values
(
    -100, -1000, -100000, -1000000, -10000000000, 123,
    -12345.67, -1234.5678, -12.34, -123456.789,
    FALSE, b'00001111',
    'inactive', 'read,delete',
    '1980-05-12', '08:15:30', '1980-05-12 08:15:30',
    '2020-01-01 00:00:00', 1980,
    'MIXED', 'Mixed value test',
    'Another tiny text',
    'Another text example with special characters: äöüß',
    'Medium text with multiple words.',
    'Long text with multiple words and additional content.',
    '87654321', 'Another binary value',
    X'313233', X'343536', X'373839', X'414243',
    '{"nested":{"key":"value"},"array":[1,2,3]}',
    ST_GeomFromText('POINT(6.96 50.94)'),
    ST_GeomFromText('POINT(6.96 50.94)'),
    '123e4567-e89b-12d3-a456-426614174000'
);

-- ============================================================
-- Reference table for foreign key tests
-- ============================================================

DROP TABLE IF EXISTS test_column_types_reference;

CREATE TABLE test_column_types_reference
(
    reference_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    reference_code VARCHAR(20) NOT NULL,
    reference_name VARCHAR(100) NOT NULL,
    reference_description TEXT NULL,

    PRIMARY KEY (reference_id),

    UNIQUE KEY uq_reference_code (reference_code)

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- Reference data
-- ============================================================

INSERT INTO test_column_types_reference
(
    reference_code,
    reference_name,
    reference_description
)
VALUES
(
    'CAT-001',
    'Category Alpha',
    'First reference category'
),
(
    'CAT-002',
    'Category Beta',
    'Second reference category'
),
(
    'CAT-003',
    'Category Gamma',
    'Third reference category'
),
(
    'CAT-004',
    'Category Delta',
    'Fourth reference category'
),
(
    'CAT-005',
    'Category Epsilon',
    'Fifth reference category'
);


-- ============================================================
-- Extend test_column_types
-- Add foreign key test columns
-- ============================================================

ALTER TABLE test_column_types

    ADD COLUMN reference_id BIGINT UNSIGNED NULL
        AFTER id,

    ADD COLUMN reference_code VARCHAR(20) NULL
        AFTER reference_id,

    ADD COLUMN reference_note VARCHAR(255) NULL
        AFTER reference_code;


-- ============================================================
-- Add foreign key constraints
-- ============================================================

ALTER TABLE test_column_types

    ADD CONSTRAINT fk_test_column_types_reference_id
        FOREIGN KEY (reference_id)
        REFERENCES test_column_types_reference (reference_id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    ADD CONSTRAINT fk_test_column_types_reference_code
        FOREIGN KEY (reference_code)
        REFERENCES test_column_types_reference (reference_code)
        ON UPDATE CASCADE
        ON DELETE SET NULL;



-- ============================================================
-- Assign foreign key values to existing records
-- ============================================================

UPDATE test_column_types
SET
    reference_id = 1,
    reference_code = 'CAT-001',
    reference_note = 'First reference'
WHERE id = 1;


UPDATE test_column_types
SET
    reference_id = 2,
    reference_code = 'CAT-002',
    reference_note = 'Second reference'
WHERE id = 2;


UPDATE test_column_types
SET
    reference_id = NULL,
    reference_code = NULL,
    reference_note = 'No reference assigned'
WHERE id = 3;


UPDATE test_column_types
SET
    reference_id = 4,
    reference_code = 'CAT-004',
    reference_note = 'Fourth reference'
WHERE id = 4;


UPDATE test_column_types
SET
    reference_id = 5,
    reference_code = 'CAT-005',
    reference_note = 'Fifth reference'
WHERE id = 5;


SELECT
    t.id,
    t.reference_id,
    r1.reference_name AS reference_name_by_id,

    t.reference_code,
    r2.reference_name AS reference_name_by_code,

    t.reference_note

FROM test_column_types t

LEFT JOIN test_column_types_reference r1
    ON t.reference_id = r1.reference_id

LEFT JOIN test_column_types_reference r2
    ON t.reference_code = r2.reference_code

ORDER BY t.id;
