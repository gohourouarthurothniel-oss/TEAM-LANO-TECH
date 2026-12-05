CREATE DATABASE IF NOT EXISTS sentinelle
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE sentinelle_sante;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS alert_events;
DROP TABLE IF EXISTS message_localities;
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS alerts;
DROP TABLE IF EXISTS reports;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS syndromes;
DROP TABLE IF EXISTS localities;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Localités (zones de surveillance)
CREATE TABLE localities (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL UNIQUE,
    district VARCHAR(80) NULL,
    latitude DECIMAL(9, 6) NULL,
    longitude DECIMAL(9, 6) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Syndromes surveillés
CREATE TABLE syndromes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    label VARCHAR(80) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Utilisateurs authentifiés (ASC, Superviseur, Admin)
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('asc', 'superviseur', 'admin') NOT NULL DEFAULT 'asc',
    locality_id BIGINT UNSIGNED NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    CONSTRAINT fk_users_locality
        FOREIGN KEY (locality_id) REFERENCES localities (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Signalements anonymisés (citoyen ou ASC)
CREATE TABLE reports (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    public_token CHAR(36) NOT NULL UNIQUE,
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
    INDEX idx_reports_loc_syn_reported (locality_id, syndrome_id, reported_on),
    INDEX idx_reports_reported_on (reported_on),
    INDEX idx_reports_vigilance (vigilance_level),
    CONSTRAINT fk_reports_locality
        FOREIGN KEY (locality_id) REFERENCES localities (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_reports_syndrome
        FOREIGN KEY (syndrome_id) REFERENCES syndromes (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_reports_reporter
        FOREIGN KEY (reporter_user_id) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Alertes détectées et suivies par les superviseurs
CREATE TABLE alerts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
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
    INDEX idx_alerts_status_detected (status, detected_at),
    INDEX idx_alerts_pair_status (locality_id, syndrome_id, status),
    CONSTRAINT fk_alerts_locality
        FOREIGN KEY (locality_id) REFERENCES localities (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_alerts_syndrome
        FOREIGN KEY (syndrome_id) REFERENCES syndromes (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_alerts_decider
        FOREIGN KEY (decided_by) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Journal d'audit des décisions et transitions d'alerte
CREATE TABLE alert_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    alert_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    from_status VARCHAR(20) NULL,
    to_status VARCHAR(20) NOT NULL,
    comment TEXT NULL,
    snapshot JSON NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_alert_events_alert (alert_id, created_at),
    CONSTRAINT fk_alert_events_alert
        FOREIGN KEY (alert_id) REFERENCES alerts (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_alert_events_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Messages de prévention / sensibilisation
CREATE TABLE messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    body TEXT NOT NULL,
    syndrome_id BIGINT UNSIGNED NULL,
    alert_id BIGINT UNSIGNED NULL,
    author_id BIGINT UNSIGNED NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    published_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_messages_published (is_published, published_at),
    CONSTRAINT fk_messages_syndrome
        FOREIGN KEY (syndrome_id) REFERENCES syndromes (id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_messages_alert
        FOREIGN KEY (alert_id) REFERENCES alerts (id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_messages_author
        FOREIGN KEY (author_id) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Ciblage géographique des messages
CREATE TABLE message_localities (
    message_id BIGINT UNSIGNED NOT NULL,
    locality_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (message_id, locality_id),
    CONSTRAINT fk_msg_loc_message
        FOREIGN KEY (message_id) REFERENCES messages (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_msg_loc_locality
        FOREIGN KEY (locality_id) REFERENCES localities (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Paramètres configurables de détection
CREATE TABLE settings (
    `key` VARCHAR(50) PRIMARY KEY,
    `value` VARCHAR(100) NOT NULL,
    updated_by BIGINT UNSIGNED NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    CONSTRAINT fk_settings_updater
        FOREIGN KEY (updated_by) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;