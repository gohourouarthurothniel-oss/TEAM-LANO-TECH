-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 06, 2026 at 08:11 AM
-- Server version: 8.4.3
-- PHP Version: 8.4.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sentinelle`
--

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `otp_code_hash` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `otp_expires_at` timestamp NULL DEFAULT NULL,
  `role` enum('asc','superviseur','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'asc',
  `locality_id` bigint UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `otp_code_hash`, `otp_expires_at`, `role`, `locality_id`, `is_active`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Administrateur Sentinelle', 'admin@sentinelle-sante.ci', '2026-12-06 07:08:15', '$2y$12$YGI7DhZBJNIihfZleDDXD./52T3HSwKhh1WtDrMqnIO9Ld.2MO0K2', NULL, NULL, 'admin', NULL, 1, NULL, '2026-12-06 06:31:58', '2026-12-06 07:08:15'),
(2, 'Aïcha Koné', 'superviseur@sentinelle-sante.ci', '2026-12-06 07:40:44', '$2y$12$Mwv1Urw39NQr2oofOh.ieu4gevNPycIN41JPXS0l.BXQ98dg9XjCG', NULL, NULL, 'superviseur', NULL, 1, NULL, '2026-12-06 06:31:58', '2026-12-06 07:40:44'),
(3, 'Ibrahim Konaté', 'aicha.kone@sentinelle-sante.ci', '2026-12-06 06:31:58', '$2y$12$WvuhAJiI2ahCtTmf3SoJP.zSZQODxZdyNrG4LGHE5JlEWdss1OUkm', NULL, NULL, 'superviseur', NULL, 1, NULL, '2026-12-06 06:31:58', '2026-12-06 06:31:58'),
(4, 'Awa Cissé', 'asc.yamoussoukro@sentinelle-sante.ci', '2026-12-06 06:31:58', '$2y$12$nmSkEbijv/OJg5WSy8lb7OxL9tnGZI3qaYqoAUb2TbmI0BbolK8hO', NULL, NULL, 'asc', 4, 1, NULL, '2026-12-06 06:31:58', '2026-12-06 06:31:58'),
(5, 'Yao Kouassi', 'asc.bouake@sentinelle-sante.ci', '2026-12-06 06:31:58', '$2y$12$BMVN96WZ5CS89dwVokHtv.v2yOxJKgV2AkyZDPR1X7VUjtOEp3xWq', NULL, NULL, 'asc', 5, 1, NULL, '2026-12-06 06:31:58', '2026-12-06 06:31:58'),
(11, 'Gohourou', 'gohourouarthurothniel@gmail.com', '2026-12-06 07:54:04', '$2y$12$yTBtWQt7zEjbY.wLv9yBn.SIDzzipi7uBWCyW4YzOaU6xgb7xLNHa', NULL, NULL, 'superviseur', NULL, 1, NULL, '2026-12-06 07:52:09', '2026-12-06 07:54:04');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD KEY `users_locality_id_foreign` (`locality_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_locality_id_foreign` FOREIGN KEY (`locality_id`) REFERENCES `localities` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
