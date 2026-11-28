-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               8.4.3 - MySQL Community Server - GPL
-- Server OS:                    Win64
-- HeidiSQL Version:             12.8.0.6908
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

-- Dumping structure for table pkb_tire_inspection.audit_logs
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `action` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_type` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_id` bigint unsigned NOT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_foreign` (`user_id`),
  KEY `idx_audit_logs_target` (`target_type`,`target_id`),
  KEY `audit_logs_action_index` (`action`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pkb_tire_inspection.audit_logs: ~0 rows (approximately)

-- Dumping structure for table pkb_tire_inspection.cache
CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pkb_tire_inspection.cache: ~0 rows (approximately)

-- Dumping structure for table pkb_tire_inspection.cache_locks
CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pkb_tire_inspection.cache_locks: ~0 rows (approximately)

-- Dumping structure for table pkb_tire_inspection.failed_jobs
CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pkb_tire_inspection.failed_jobs: ~0 rows (approximately)

-- Dumping structure for table pkb_tire_inspection.inspections
CREATE TABLE IF NOT EXISTS `inspections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `inspection_code` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `vehicle_id` bigint unsigned NOT NULL,
  `inspector_id` bigint unsigned NOT NULL,
  `inspected_at` datetime NOT NULL,
  `overall_status` enum('LAYAK','PERLU_PERHATIAN','TIDAK_LAYAK') COLLATE utf8mb4_unicode_ci NOT NULL,
  `summary_notes` text COLLATE utf8mb4_unicode_ci,
  `standard_snapshot_json` json NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inspections_inspection_code_unique` (`inspection_code`),
  KEY `inspections_inspector_id_foreign` (`inspector_id`),
  KEY `idx_inspections_vehicle_date` (`vehicle_id`,`inspected_at`),
  KEY `idx_inspections_status_date` (`overall_status`,`inspected_at`),
  KEY `inspections_inspected_at_index` (`inspected_at`),
  KEY `inspections_overall_status_index` (`overall_status`),
  CONSTRAINT `inspections_inspector_id_foreign` FOREIGN KEY (`inspector_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `inspections_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pkb_tire_inspection.inspections: ~1 rows (approximately)
INSERT INTO `inspections` (`id`, `inspection_code`, `vehicle_id`, `inspector_id`, `inspected_at`, `overall_status`, `summary_notes`, `standard_snapshot_json`, `created_at`, `updated_at`) VALUES
	(1, 'PKB-20261127-0001', 1, 2, '2026-11-27 23:23:54', 'TIDAK_LAYAK', NULL, '{"captured_at": "2026-11-27T23:23:54+07:00", "standard_id": 1, "sidewall_rules": {"retak": {"label": "Retak Halus (Ozone Cracking)", "resulting_status": "PERLU_PERHATIAN"}, "sobek": {"label": "Sobek / Terbuka Hingga Kawat", "resulting_status": "TIDAK_LAYAK"}, "benjol": {"label": "Benjol (Bulging / Ply Separation)", "resulting_status": "TIDAK_LAYAK"}, "normal": {"label": "Normal (Tidak Ada Kerusakan)", "resulting_status": "LAYAK"}, "aus_tidak_merata": {"label": "Aus Tidak Merata (Uneven Wear)", "resulting_status": "PERLU_PERHATIAN"}}, "max_pressure_psi": "36.00", "min_pressure_psi": "30.00", "vehicle_category": "mobil_penumpang", "low_tolerance_psi": "27.00", "high_tolerance_psi": "39.60", "min_tread_depth_mm": "1.00", "warning_tread_depth_mm": "1.60", "pressure_tolerance_percent": "10.00"}', '2026-11-27 16:23:54', '2026-11-27 16:23:54');

-- Dumping structure for table pkb_tire_inspection.inspection_tire_items
CREATE TABLE IF NOT EXISTS `inspection_tire_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `inspection_id` bigint unsigned NOT NULL,
  `tire_position` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pressure_psi` decimal(6,2) NOT NULL,
  `pressure_kpa` decimal(6,2) NOT NULL,
  `tread_depth_mm` decimal(4,2) NOT NULL,
  `sidewall_condition` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `item_status` enum('LAYAK','PERLU_PERHATIAN','TIDAK_LAYAK') COLLATE utf8mb4_unicode_ci NOT NULL,
  `evaluation_notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_inspection_tire_pos` (`inspection_id`,`tire_position`),
  CONSTRAINT `inspection_tire_items_inspection_id_foreign` FOREIGN KEY (`inspection_id`) REFERENCES `inspections` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pkb_tire_inspection.inspection_tire_items: ~4 rows (approximately)
INSERT INTO `inspection_tire_items` (`id`, `inspection_id`, `tire_position`, `pressure_psi`, `pressure_kpa`, `tread_depth_mm`, `sidewall_condition`, `item_status`, `evaluation_notes`, `created_at`, `updated_at`) VALUES
	(1, 1, 'FL', 20.00, 137.90, 12.00, 'retak', 'TIDAK_LAYAK', 'Tekanan angin (20.00 PSI) sangat kurang dari batas toleransi (27.00 PSI); Kondisi dinding ban: Retak Halus (Ozone Cracking)', '2026-11-27 16:23:54', '2026-11-27 16:23:54'),
	(2, 1, 'FR', 189.00, 1303.11, 11.00, 'benjol', 'TIDAK_LAYAK', 'Tekanan angin (189.00 PSI) melebihi batas maksimum toleransi (39.60 PSI); Kondisi dinding ban: Benjol (Bulging / Ply Separation)', '2026-11-27 16:23:54', '2026-11-27 16:23:54'),
	(3, 1, 'RL', 12.00, 82.74, 12.00, 'normal', 'TIDAK_LAYAK', 'Tekanan angin (12.00 PSI) sangat kurang dari batas toleransi (27.00 PSI)', '2026-11-27 16:23:55', '2026-11-27 16:23:55'),
	(4, 1, 'RR', 12.00, 82.74, 12.00, 'normal', 'TIDAK_LAYAK', 'Tekanan angin (12.00 PSI) sangat kurang dari batas toleransi (27.00 PSI)', '2026-11-27 16:23:55', '2026-11-27 16:23:55');

-- Dumping structure for table pkb_tire_inspection.jobs
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pkb_tire_inspection.jobs: ~0 rows (approximately)

-- Dumping structure for table pkb_tire_inspection.job_batches
CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pkb_tire_inspection.job_batches: ~0 rows (approximately)

-- Dumping structure for table pkb_tire_inspection.migrations
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pkb_tire_inspection.migrations: ~9 rows (approximately)
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
	(1, '0001_01_01_000000_create_users_table', 1),
	(2, '0001_01_01_000001_create_cache_table', 1),
	(3, '0001_01_01_000002_create_jobs_table', 1),
	(4, '2026_11_26_000001_create_vehicles_table', 1),
	(5, '2026_11_26_000002_create_tire_standards_table', 1),
	(6, '2026_11_26_000003_create_sidewall_rules_table', 1),
	(7, '2026_11_26_000004_create_inspections_table', 1),
	(8, '2026_11_26_000005_create_inspection_tire_items_table', 1),
	(9, '2026_11_26_000006_create_audit_logs_table', 1);

-- Dumping structure for table pkb_tire_inspection.password_reset_tokens
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pkb_tire_inspection.password_reset_tokens: ~0 rows (approximately)

-- Dumping structure for table pkb_tire_inspection.sessions
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pkb_tire_inspection.sessions: ~1 rows (approximately)
INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
	('biintCNVdg1A1AtaImxiRzTwzdX1GeNGraa01Y35', 2, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'YTo0OntzOjY6Il90b2tlbiI7czo0MDoiSTNHY2cxWTVES0lNM0txeHRkRWhYNVdCYXVuREpmeUtDN21TZmd2dCI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJuZXciO2E6MDp7fXM6Mzoib2xkIjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MzE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9kYXNoYm9hcmQiO31zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToyO30=', 1795805054);

-- Dumping structure for table pkb_tire_inspection.sidewall_rules
CREATE TABLE IF NOT EXISTS `sidewall_rules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `condition_code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `label` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `resulting_status` enum('LAYAK','PERLU_PERHATIAN','TIDAK_LAYAK') COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sidewall_rules_condition_code_unique` (`condition_code`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pkb_tire_inspection.sidewall_rules: ~5 rows (approximately)
INSERT INTO `sidewall_rules` (`id`, `condition_code`, `label`, `resulting_status`, `description`, `created_at`, `updated_at`) VALUES
	(1, 'normal', 'Normal (Tidak Ada Kerusakan)', 'LAYAK', 'Dinding samping ban utuh tanpa retakan, benjolan, maupun sobekan.', '2026-11-27 16:14:36', '2026-11-27 16:14:36'),
	(2, 'retak', 'Retak Halus (Ozone Cracking)', 'PERLU_PERHATIAN', 'Terdapat retak rambut pada permukaan karet akibat penuaan/ozon tanpa menembus lapisan kawat.', '2026-11-27 16:14:36', '2026-11-27 16:14:36'),
	(3, 'aus_tidak_merata', 'Aus Tidak Merata (Uneven Wear)', 'PERLU_PERHATIAN', 'Keausan tapak/bahu ban tidak simetris yang mengindikasikan masalah spooring atau tekanan angin.', '2026-11-27 16:14:36', '2026-11-27 16:14:36'),
	(4, 'benjol', 'Benjol (Bulging / Ply Separation)', 'TIDAK_LAYAK', 'Struktur benang penguat dinding ban putus menyebabkan tonjolan berisiko pecah ban.', '2026-11-27 16:14:36', '2026-11-27 16:14:36'),
	(5, 'sobek', 'Sobek / Terbuka Hingga Kawat', 'TIDAK_LAYAK', 'Luka sobek dalam hingga terlihat lapisan kawat/benang penguat.', '2026-11-27 16:14:36', '2026-11-27 16:14:36');

-- Dumping structure for table pkb_tire_inspection.tire_standards
CREATE TABLE IF NOT EXISTS `tire_standards` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `vehicle_category` enum('mobil_penumpang','bus','mobil_barang','kereta_gandengan') COLLATE utf8mb4_unicode_ci NOT NULL,
  `min_tread_depth_mm` decimal(4,2) NOT NULL,
  `warning_tread_depth_mm` decimal(4,2) NOT NULL,
  `min_pressure_psi` decimal(6,2) NOT NULL,
  `max_pressure_psi` decimal(6,2) NOT NULL,
  `pressure_tolerance_percent` decimal(5,2) NOT NULL DEFAULT '10.00',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `updated_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tire_standards_updated_by_foreign` (`updated_by`),
  KEY `idx_tire_standards_cat_active` (`vehicle_category`,`is_active`),
  KEY `tire_standards_vehicle_category_index` (`vehicle_category`),
  CONSTRAINT `tire_standards_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pkb_tire_inspection.tire_standards: ~4 rows (approximately)
INSERT INTO `tire_standards` (`id`, `vehicle_category`, `min_tread_depth_mm`, `warning_tread_depth_mm`, `min_pressure_psi`, `max_pressure_psi`, `pressure_tolerance_percent`, `is_active`, `updated_by`, `created_at`, `updated_at`, `deleted_at`) VALUES
	(1, 'mobil_penumpang', 1.00, 1.60, 30.00, 36.00, 10.00, 1, 1, '2026-11-27 16:14:36', '2026-11-27 16:14:36', NULL),
	(2, 'bus', 1.00, 2.00, 95.00, 115.00, 10.00, 1, 1, '2026-11-27 16:14:36', '2026-11-27 16:14:36', NULL),
	(3, 'mobil_barang', 1.00, 2.00, 90.00, 120.00, 10.00, 1, 1, '2026-11-27 16:14:36', '2026-11-27 16:14:36', NULL),
	(4, 'kereta_gandengan', 1.00, 2.00, 95.00, 120.00, 10.00, 1, 1, '2026-11-27 16:14:36', '2026-11-27 16:14:36', NULL);

-- Dumping structure for table pkb_tire_inspection.users
CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `nip_nrp` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','petugas') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'petugas',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_username_unique` (`username`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_nip_nrp_index` (`nip_nrp`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pkb_tire_inspection.users: ~3 rows (approximately)
INSERT INTO `users` (`id`, `name`, `username`, `email`, `email_verified_at`, `nip_nrp`, `password`, `role`, `is_active`, `remember_token`, `created_at`, `updated_at`, `deleted_at`) VALUES
	(1, 'Supervisor UPT PKB', 'admin', 'admin@pkb.go.id', NULL, '198501012010011001', '$2y$12$tjFf6.A2DSaGpgTTjXBMa.j2ahNcn2Fqhj6lWUPasQJtN7mLl6HvG', 'admin', 1, '5MaC317rrK68HDaiTrMAV67hH3TPeBzPbdBVUndtFHcheAqUo0u28EfW9tua', '2026-11-27 16:14:36', '2026-11-27 16:14:36', NULL),
	(2, 'Budi Santoso', 'petugas1', 'petugas1@pkb.go.id', NULL, '199204152018031002', '$2y$12$gvUsEUVgRSDf1Vywg/wRMegkKeP55KfR6O1vhzihqMZCez7RvxU2K', 'petugas', 1, NULL, '2026-11-27 16:14:36', '2026-11-27 16:14:36', NULL),
	(3, 'Siti Rahmawati', 'petugas2', 'petugas2@pkb.go.id', NULL, '199508202020012004', '$2y$12$QjWuVCNkm/m/HOz/wFipn.hTfHyGIN4hcTwZJGvRHhsodxb2wYa/6', 'petugas', 1, NULL, '2026-11-27 16:14:36', '2026-11-27 16:14:36', NULL);

-- Dumping structure for table pkb_tire_inspection.vehicles
CREATE TABLE IF NOT EXISTS `vehicles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `test_number` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `plate_number` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `chassis_number` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `vehicle_category` enum('mobil_penumpang','bus','mobil_barang','kereta_gandengan') COLLATE utf8mb4_unicode_ci NOT NULL,
  `brand` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `manufacture_year` smallint unsigned NOT NULL,
  `axle_count` tinyint unsigned NOT NULL DEFAULT '2',
  `tire_count` tinyint unsigned NOT NULL DEFAULT '4',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `vehicles_test_number_unique` (`test_number`),
  UNIQUE KEY `vehicles_plate_number_unique` (`plate_number`),
  UNIQUE KEY `vehicles_chassis_number_unique` (`chassis_number`),
  KEY `idx_vehicles_test_plate` (`test_number`,`plate_number`),
  KEY `vehicles_vehicle_category_index` (`vehicle_category`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table pkb_tire_inspection.vehicles: ~5 rows (approximately)
INSERT INTO `vehicles` (`id`, `test_number`, `plate_number`, `chassis_number`, `vehicle_category`, `brand`, `model`, `manufacture_year`, `axle_count`, `tire_count`, `created_at`, `updated_at`, `deleted_at`) VALUES
	(1, 'JKT-20260001', 'B 1420 PKB', 'MHKM5EA3JKJ001122', 'mobil_penumpang', 'Toyota', 'HiAce Commuter', 2022, 2, 4, '2026-11-27 16:14:37', '2026-11-27 16:14:37', NULL),
	(2, 'JKT-20260002', 'B 7890 TJA', 'MHMOH1626PK004411', 'bus', 'Mercedes-Benz', 'OH 1626', 2023, 2, 6, '2026-11-27 16:14:37', '2026-11-27 16:14:37', NULL),
	(3, 'JKT-20260003', 'B 9104 UXT', 'MJEC1JG43N5098765', 'mobil_barang', 'Hino', 'Dutro 130 HD', 2021, 2, 6, '2026-11-27 16:14:37', '2026-11-27 16:14:37', NULL),
	(4, 'JKT-20260004', 'B 9455 KGD', 'MHCFVZ34PMK002210', 'mobil_barang', 'Mitsubishi Fuso', 'Canter FE 74 HD', 2024, 2, 6, '2026-11-27 16:14:37', '2026-11-27 16:14:37', NULL),
	(5, 'JKT-20260005', 'B 9981 TRL', 'MHITR40FTPK007788', 'kereta_gandengan', 'Patria', 'Flatbed Trailer 20ft', 2020, 2, 6, '2026-11-27 16:14:37', '2026-11-27 16:14:37', NULL);

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
