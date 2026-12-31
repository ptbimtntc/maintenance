-- PM C&B Inspection - Belt LL BFOLD
-- Select the application's database in phpMyAdmin before running this script.
-- This script creates only the four PM C&B tables. It does not modify the
-- shared machines table or any PM Motor Vacuum tables.

CREATE TABLE IF NOT EXISTS `belt_ll_bfold_machines` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `machine_no` VARCHAR(50) NOT NULL,
    `machine_type` VARCHAR(50) NOT NULL,
    `belt_used` VARCHAR(50) NULL,
    `tension_unit` VARCHAR(20) NULL,
    `tension_390h` DECIMAL(12,3) NULL,
    `tension_1400xpz` DECIMAL(12,3) NULL,
    `tension_480h_gb` DECIMAL(12,3) NULL,
    `tension_480h_ll` DECIMAL(12,3) NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `belt_ll_bfold_machines_machine_no_unique` (`machine_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `belt_ll_bfold_inspection_items` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(60) NOT NULL,
    `section` VARCHAR(100) NOT NULL,
    `label` VARCHAR(255) NOT NULL,
    `input_type` VARCHAR(20) NOT NULL,
    `options` JSON NULL,
    `standard` TEXT NULL,
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `belt_ll_bfold_inspection_items_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `belt_ll_bfold_cycles` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `cycle_number` INT UNSIGNED NOT NULL,
    `start_date` DATE NOT NULL,
    `end_date` DATE NOT NULL,
    `inspection_items_snapshot` JSON NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `belt_ll_bfold_cycles_cycle_number_unique` (`cycle_number`),
    UNIQUE KEY `belt_ll_bfold_cycles_start_date_unique` (`start_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `belt_ll_bfold_cycle_machines` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `cycle_id` BIGINT UNSIGNED NOT NULL,
    `machine_no` VARCHAR(50) NOT NULL,
    `machine_type` VARCHAR(50) NOT NULL,
    `belt_used` VARCHAR(50) NULL,
    `tension_unit` VARCHAR(20) NULL,
    `tension_390h` DECIMAL(12,3) NULL,
    `tension_1400xpz` DECIMAL(12,3) NULL,
    `tension_480h_gb` DECIMAL(12,3) NULL,
    `tension_480h_ll` DECIMAL(12,3) NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'OPEN',
    `inspected_by` BIGINT UNSIGNED NULL,
    `pic_name` VARCHAR(150) NULL,
    `inspected_at` DATE NULL,
    `order_number` VARCHAR(100) NULL,
    `action_note` TEXT NULL,
    `inspection_data` JSON NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `belt_ll_bfold_cycle_machine_unique` (`cycle_id`, `machine_no`),
    KEY `belt_ll_bfold_cycle_machine_status_idx` (`status`),
    KEY `belt_ll_bfold_cycle_status_machine_idx` (`cycle_id`, `status`, `machine_no`),
    CONSTRAINT `belt_ll_bfold_cycle_machines_cycle_id_foreign`
        FOREIGN KEY (`cycle_id`) REFERENCES `belt_ll_bfold_cycles` (`id`) ON DELETE CASCADE,
    CONSTRAINT `belt_ll_bfold_cycle_machines_inspected_by_foreign`
        FOREIGN KEY (`inspected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Copy existing C&B machines into the PM-specific master once.
-- INSERT IGNORE leaves any PM C&B master entries already present unchanged.
INSERT IGNORE INTO `belt_ll_bfold_machines`
    (`machine_no`, `machine_type`, `created_at`, `updated_at`)
SELECT `machine_no`, `machine_type`, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
FROM `machines`
WHERE `unit` = 'CB';

-- Seed the initial inspection form; repeated execution does not overwrite edits.
INSERT IGNORE INTO `belt_ll_bfold_inspection_items`
    (`code`, `section`, `label`, `input_type`, `options`, `standard`, `sort_order`, `is_active`, `created_at`, `updated_at`)
VALUES
    ('belt_condition', 'Kondisi Belt', 'Kondisi Belt', 'select',
     JSON_ARRAY('OK (ALL)', 'NOT OK (BELT 390H)', 'NOT OK (BELT 1400XPZ)', 'NOT OK (BELT 480H GB)', 'NOT OK (BELT 480H LL)'),
     NULL, 10, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('tension_390h', 'Tension Belt', 'Tension 390H', 'number', NULL, NULL, 20, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('tension_1400xpz', 'Tension Belt', 'Tension 1400XPZ', 'number', NULL, NULL, 30, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('tension_480h_gb', 'Tension Belt', 'Tension 480H GB', 'number', NULL, NULL, 40, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('tension_480h_ll', 'Tension Belt', 'Tension 480H LL', 'number', NULL, NULL, 50, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('pulley_condition', 'Kondisi Timing Pulley', 'Kondisi Timing Pulley', 'select',
     JSON_ARRAY('OK (ALL)', 'NOT OK (T.PULLEY MAINSHAFT KECIL)', 'NOT OK (T.PULLEY ADJUSTER GB)', 'NOT OK (T.PULLEY ADJUSTER LL)', 'NOT OK (T.PULLEY GEARBOX BESAR)', 'NOT OK (T.PULLEY GEARBOX KECIL)'),
     NULL, 60, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('bearing_condition', 'Kondisi Bearing Adjuster', 'Kondisi Bearing Adjuster', 'select',
     JSON_ARRAY('OK (ALL)', 'NOT OK (BEARING ADJUSTER GB)', 'NOT OK (BEARING ADJUSTER LL)'),
     NULL, 70, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);

-- Record the migration so a later `php artisan migrate` will not try to
-- recreate tables that were created here. Laravel's migrations table must exist.
INSERT INTO `migrations` (`migration`, `batch`)
SELECT
    '2026_12_31_000000_create_belt_ll_bfold_inspection_tables',
    COALESCE(MAX(`batch`), 0) + 1
FROM `migrations`
HAVING NOT EXISTS (
    SELECT 1
    FROM `migrations`
    WHERE `migration` = '2026_12_31_000000_create_belt_ll_bfold_inspection_tables'
);
