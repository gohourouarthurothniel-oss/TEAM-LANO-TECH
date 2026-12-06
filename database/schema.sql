-- =====================================================================
--  Sentinelle Santé — Schéma de base de données
--  MySQL 8 / MariaDB 10.6+ · utf8mb4_unicode_ci
--
--  Ce fichier décrit la base telle qu'elle est réellement créée par les
--  migrations Laravel (database/migrations) et utilisée par l'application.
--  Dernière mise à jour : 06/12/2026.
--
--  Import :
--      mysql -u root -p < database/schema.sql
--      php artisan db:seed
--
--  ATTENTION : ce script supprime puis recrée les tables de la base
--  `sentinelle`. À réserver à une installation neuve ou à une base de test.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS sentinelle
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE sentinelle;

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
--  Suppression des tables existantes (ordre compatible avec les FK)
-- ---------------------------------------------------------------------
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS alert_events;
DROP TABLE IF EXISTS message_localities;
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS report_syndrome;
DROP TABLE IF EXISTS alerts;
DROP TABLE IF EXISTS reports;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS sessions;
DROP TABLE IF EXISTS password_reset_tokens;
DROP TABLE IF EXISTS jobs;
DROP TABLE IF EXISTS job_batches;
DROP TABLE IF EXISTS failed_jobs;
DROP TABLE IF EXISTS cache_locks;
DROP TABLE IF EXISTS cache;
DROP TABLE IF EXISTS migrations;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS syndromes;
DROP TABLE IF EXISTS localities;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
--  1. TABLES MÉTIER
-- =====================================================================

-- ---------------------------------------------------------------------
--  Localités surveillées (villes, quartiers, zones de santé)
-- ---------------------------------------------------------------------
CREATE TABLE localities (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(80) NOT NULL,
    district VARCHAR(80) NULL,
    latitude DECIMAL(9, 6) NULL,
    longitude DECIMAL(9, 6) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY localities_name_unique (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Syndromes surveillés (référentiel piloté par l'administrateur)
-- ---------------------------------------------------------------------
CREATE TABLE syndromes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(30) NOT NULL,
    label VARCHAR(80) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY syndromes_code_unique (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Comptes professionnels (ASC, superviseur, administrateur)
--  L'espace citoyen est anonyme : aucun compte citoyen n'est stocké ici.
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    email_verified_at TIMESTAMP NULL DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    otp_code_hash VARCHAR(255) NULL,
    otp_expires_at TIMESTAMP NULL DEFAULT NULL,
    role ENUM('asc', 'superviseur', 'admin') NOT NULL DEFAULT 'asc',
    locality_id BIGINT UNSIGNED NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY users_email_unique (email),
    KEY users_locality_id_foreign (locality_id),
    CONSTRAINT users_locality_id_foreign
        FOREIGN KEY (locality_id) REFERENCES localities (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Signalements anonymes (citoyen ou ASC)
--  `syndrome_id` conserve le syndrome principal historique tandis que la
--  table pivot `report_syndrome` porte la sélection complète.
--  Un signalement est immuable : il n'a volontairement pas de updated_at.
-- ---------------------------------------------------------------------
CREATE TABLE reports (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    public_token CHAR(36) NOT NULL,
    locality_id BIGINT UNSIGNED NOT NULL,
    syndrome_id BIGINT UNSIGNED NOT NULL,
    onset_date DATE NOT NULL,
    reported_on DATE NOT NULL,
    age_group ENUM('0-4', '5-14', '15-49', '50-64', '65+') NOT NULL,
    sex ENUM('F', 'M') NOT NULL,
    household_count TINYINT UNSIGNED NOT NULL DEFAULT 1,
    source ENUM('citoyen', 'asc') NOT NULL DEFAULT 'citoyen',
    reporter_user_id BIGINT UNSIGNED NULL,
    severity_signs JSON NULL,
    vigilance_level ENUM('faible', 'modere', 'eleve') NULL,
    is_demo TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY reports_public_token_unique (public_token),
    KEY idx_reports_loc_syn_reported (locality_id, syndrome_id, reported_on),
    KEY idx_reports_reported_on (reported_on),
    KEY idx_reports_vigilance (vigilance_level),
    KEY reports_syndrome_id_foreign (syndrome_id),
    KEY reports_reporter_user_id_foreign (reporter_user_id),
    CONSTRAINT reports_locality_id_foreign
        FOREIGN KEY (locality_id) REFERENCES localities (id)
        ON DELETE RESTRICT,
    CONSTRAINT reports_syndrome_id_foreign
        FOREIGN KEY (syndrome_id) REFERENCES syndromes (id)
        ON DELETE RESTRICT,
    CONSTRAINT reports_reporter_user_id_foreign
        FOREIGN KEY (reporter_user_id) REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Pivot signalement <-> syndromes (multi-syndromes)
--  Une ligne par syndrome observé lors d'un signalement.
-- ---------------------------------------------------------------------
CREATE TABLE report_syndrome (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    report_id BIGINT UNSIGNED NOT NULL,
    syndrome_id BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY report_syndrome_report_id_syndrome_id_unique (report_id, syndrome_id),
    KEY report_syndrome_syndrome_id_foreign (syndrome_id),
    CONSTRAINT report_syndrome_report_id_foreign
        FOREIGN KEY (report_id) REFERENCES reports (id)
        ON DELETE CASCADE,
    CONSTRAINT report_syndrome_syndrome_id_foreign
        FOREIGN KEY (syndrome_id) REFERENCES syndromes (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Alertes détectées par la règle statistique P-O4
--  (fenêtre récente J-7 → J-1, référence J-35 → J-8)
-- ---------------------------------------------------------------------
CREATE TABLE alerts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    locality_id BIGINT UNSIGNED NOT NULL,
    syndrome_id BIGINT UNSIGNED NOT NULL,
    status ENUM('detectee', 'validee', 'rejetee', 'cloturee', 'obsolete') NOT NULL DEFAULT 'detectee',
    recent_cases INT UNSIGNED NOT NULL,
    ref_mean DECIMAL(8, 2) NOT NULL,
    threshold DECIMAL(8, 2) NOT NULL,
    params_snapshot JSON NOT NULL,
    detected_at TIMESTAMP NOT NULL,
    decided_by BIGINT UNSIGNED NULL,
    decided_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_alerts_status_detected (status, detected_at),
    KEY idx_alerts_pair_status (locality_id, syndrome_id, status),
    KEY alerts_syndrome_id_foreign (syndrome_id),
    KEY alerts_decided_by_foreign (decided_by),
    CONSTRAINT alerts_locality_id_foreign
        FOREIGN KEY (locality_id) REFERENCES localities (id)
        ON DELETE RESTRICT,
    CONSTRAINT alerts_syndrome_id_foreign
        FOREIGN KEY (syndrome_id) REFERENCES syndromes (id)
        ON DELETE RESTRICT,
    CONSTRAINT alerts_decided_by_foreign
        FOREIGN KEY (decided_by) REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Journal d'audit des décisions et transitions d'alerte
-- ---------------------------------------------------------------------
CREATE TABLE alert_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    alert_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    from_status VARCHAR(20) NULL,
    to_status VARCHAR(20) NOT NULL,
    comment TEXT NULL,
    snapshot JSON NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_alert_events_alert (alert_id, created_at),
    KEY alert_events_user_id_foreign (user_id),
    CONSTRAINT alert_events_alert_id_foreign
        FOREIGN KEY (alert_id) REFERENCES alerts (id)
        ON DELETE CASCADE,
    CONSTRAINT alert_events_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Messages de prévention / sensibilisation publiés par les superviseurs
-- ---------------------------------------------------------------------
CREATE TABLE messages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(150) NOT NULL,
    body TEXT NOT NULL,
    syndrome_id BIGINT UNSIGNED NULL,
    alert_id BIGINT UNSIGNED NULL,
    author_id BIGINT UNSIGNED NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    published_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_messages_published (is_published, published_at),
    KEY messages_syndrome_id_foreign (syndrome_id),
    KEY messages_alert_id_foreign (alert_id),
    KEY messages_author_id_foreign (author_id),
    CONSTRAINT messages_syndrome_id_foreign
        FOREIGN KEY (syndrome_id) REFERENCES syndromes (id)
        ON DELETE SET NULL,
    CONSTRAINT messages_alert_id_foreign
        FOREIGN KEY (alert_id) REFERENCES alerts (id)
        ON DELETE SET NULL,
    CONSTRAINT messages_author_id_foreign
        FOREIGN KEY (author_id) REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Ciblage géographique des messages de prévention
-- ---------------------------------------------------------------------
CREATE TABLE message_localities (
    message_id BIGINT UNSIGNED NOT NULL,
    locality_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (message_id, locality_id),
    KEY message_localities_locality_id_foreign (locality_id),
    CONSTRAINT message_localities_message_id_foreign
        FOREIGN KEY (message_id) REFERENCES messages (id)
        ON DELETE CASCADE,
    CONSTRAINT message_localities_locality_id_foreign
        FOREIGN KEY (locality_id) REFERENCES localities (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Paramètres de détection configurables par le superviseur
-- ---------------------------------------------------------------------
CREATE TABLE settings (
    `key` VARCHAR(50) NOT NULL,
    `value` VARCHAR(100) NOT NULL,
    updated_by BIGINT UNSIGNED NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`key`),
    KEY settings_updated_by_foreign (updated_by),
    CONSTRAINT settings_updated_by_foreign
        FOREIGN KEY (updated_by) REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  2. TABLES TECHNIQUES LARAVEL
--  Incluses pour que ce fichier décrive exactement la base courante.
-- =====================================================================

-- Suivi des migrations exécutées
CREATE TABLE migrations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    migration VARCHAR(255) NOT NULL,
    batch INT NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Réinitialisation de mot de passe (espace professionnel)
CREATE TABLE password_reset_tokens (
    email VARCHAR(255) NOT NULL,
    token VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sessions (si SESSION_DRIVER=database)
CREATE TABLE sessions (
    id VARCHAR(255) NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    payload LONGTEXT NOT NULL,
    last_activity INT NOT NULL,
    PRIMARY KEY (id),
    KEY sessions_user_id_index (user_id),
    KEY sessions_last_activity_index (last_activity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cache applicatif (si CACHE_STORE=database)
CREATE TABLE cache (
    `key` VARCHAR(255) NOT NULL,
    `value` MEDIUMTEXT NOT NULL,
    expiration BIGINT NOT NULL,
    PRIMARY KEY (`key`),
    KEY cache_expiration_index (expiration)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Verrous de cache
CREATE TABLE cache_locks (
    `key` VARCHAR(255) NOT NULL,
    owner VARCHAR(255) NOT NULL,
    expiration BIGINT NOT NULL,
    PRIMARY KEY (`key`),
    KEY cache_locks_expiration_index (expiration)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- File d'attente (si QUEUE_CONNECTION=database)
CREATE TABLE jobs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    queue VARCHAR(255) NOT NULL,
    payload LONGTEXT NOT NULL,
    attempts SMALLINT UNSIGNED NOT NULL,
    reserved_at INT UNSIGNED NULL,
    available_at INT UNSIGNED NOT NULL,
    created_at INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    KEY jobs_queue_index (queue)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Lots de jobs
CREATE TABLE job_batches (
    id VARCHAR(255) NOT NULL,
    name VARCHAR(255) NOT NULL,
    total_jobs INT NOT NULL,
    pending_jobs INT NOT NULL,
    failed_jobs INT NOT NULL,
    failed_job_ids LONGTEXT NOT NULL,
    options MEDIUMTEXT NULL,
    cancelled_at INT NULL,
    created_at INT NOT NULL,
    finished_at INT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Jobs échoués
CREATE TABLE failed_jobs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    uuid VARCHAR(255) NOT NULL,
    connection VARCHAR(255) NOT NULL,
    queue VARCHAR(255) NOT NULL,
    payload LONGTEXT NOT NULL,
    exception LONGTEXT NOT NULL,
    failed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY failed_jobs_uuid_unique (uuid),
    KEY failed_jobs_connection_queue_failed_at_index (connection, queue, failed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  Les données de référence et de démonstration sont chargées par les
--  seeders : database/seeders/BaseSeeder.php et DemoSeeder.php.
-- =====================================================================
