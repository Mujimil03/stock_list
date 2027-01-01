CREATE DATABASE IF NOT EXISTS stock_list_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE stock_list_db;

CREATE TABLE IF NOT EXISTS stock_items (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category VARCHAR(120) NOT NULL,
    item_name VARCHAR(120) NOT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 0,
    unit VARCHAR(120) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_stock_items_category (category),
    INDEX idx_stock_items_item_name (item_name)
) ENGINE=InnoDB;

-- Rename the earlier application's item column without discarding existing stock rows.
SET @has_old_name = (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'stock_items' AND column_name = 'name'
);
SET @has_item_name = (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'stock_items' AND column_name = 'item_name'
);
SET @rename_item_sql = IF(
    @has_old_name > 0 AND @has_item_name = 0,
    'ALTER TABLE stock_items CHANGE COLUMN name item_name VARCHAR(120) NOT NULL',
    'SELECT 1'
);
PREPARE rename_item_stmt FROM @rename_item_sql;
EXECUTE rename_item_stmt;
DEALLOCATE PREPARE rename_item_stmt;

-- Keep legacy price/supplier values, while allowing new rows to use the leaner schema.
SET @has_price = (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'stock_items' AND column_name = 'price'
);
SET @price_sql = IF(
    @has_price > 0,
    'ALTER TABLE stock_items MODIFY COLUMN price DECIMAL(12,2) UNSIGNED NOT NULL DEFAULT 0.00',
    'SELECT 1'
);
PREPARE price_stmt FROM @price_sql;
EXECUTE price_stmt;
DEALLOCATE PREPARE price_stmt;

SET @has_supplier = (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'stock_items' AND column_name = 'supplier_name'
);
SET @supplier_sql = IF(
    @has_supplier > 0,
    'ALTER TABLE stock_items MODIFY COLUMN supplier_name VARCHAR(120) NOT NULL DEFAULT ''''',
    'SELECT 1'
);
PREPARE supplier_stmt FROM @supplier_sql;
EXECUTE supplier_stmt;
DEALLOCATE PREPARE supplier_stmt;

-- Example inventory from the supplied product list; existing matching rows are left alone.
INSERT INTO stock_items (category, item_name, quantity, unit)
SELECT 'Ghee & other items', 'Viraly Ghee', 1, '1 kg'
WHERE NOT EXISTS (
    SELECT 1 FROM stock_items WHERE category = 'Ghee & other items' AND item_name = 'Viraly Ghee'
);
INSERT INTO stock_items (category, item_name, quantity, unit)
SELECT 'Ghee & other items', 'Glass', 8, '500 gms'
WHERE NOT EXISTS (
    SELECT 1 FROM stock_items WHERE category = 'Ghee & other items' AND item_name = 'Glass'
);
INSERT INTO stock_items (category, item_name, quantity, unit)
SELECT 'Ghee & other items', 'PET', 4, '500 ml'
WHERE NOT EXISTS (
    SELECT 1 FROM stock_items WHERE category = 'Ghee & other items' AND item_name = 'PET'
);
INSERT INTO stock_items (category, item_name, quantity, unit)
SELECT 'Oils', 'Groundnut Oil', 4, '1 Ltr'
WHERE NOT EXISTS (
    SELECT 1 FROM stock_items WHERE category = 'Oils' AND item_name = 'Groundnut Oil'
);
INSERT INTO stock_items (category, item_name, quantity, unit)
SELECT 'Oils', 'Sesame Oil', 5, '1 Ltr'
WHERE NOT EXISTS (
    SELECT 1 FROM stock_items WHERE category = 'Oils' AND item_name = 'Sesame Oil'
);
INSERT INTO stock_items (category, item_name, quantity, unit)
SELECT 'Oils', 'Coconut Oil', 4, '1 Ltr'
WHERE NOT EXISTS (
    SELECT 1 FROM stock_items WHERE category = 'Oils' AND item_name = 'Coconut Oil'
);
