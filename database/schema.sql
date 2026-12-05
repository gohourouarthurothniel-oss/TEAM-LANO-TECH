CREATE DATABASE IF NOT EXISTS sentinelle_sante
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE sentinelle_sante;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS message_localities;
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS alert_events;
DROP TABLE IF EXISTS alerts;
DROP TABLE IF EXISTS reports;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS syndromes;
DROP TABLE IF EXISTS localities;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Localités (niveau géographique le plus fin conservé — NF-Confidentialité)
CREATE TABLE localities (
  id         SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(80) NOT NULL UNIQUE,
  district   VARCHAR(80) NULL,
  latitude   DECIMAL(9,6) NULL,
  longitude  DECIMAL(9,6) NULL,
  is_active  TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
) ENGINE=InnoDB;

-- 2. Syndromes surveillés
CREATE TABLE syndromes (
  id         TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code       VARCHAR(30) NOT NULL UNIQUE,
  label      VARCHAR(80) NOT NULL,
  is_active  TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
) ENGINE=InnoDB;

-- 3. Comptes utilisateurs avec rôles (P-O7)
CREATE TABLE users (
  id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name           VARCHAR(100) NOT NULL,
  email          VARCHAR(120) NOT NULL UNIQUE,
  password       VARCHAR(255) NOT NULL,
  role           ENUM('asc', 'superviseur', 'admin') NOT NULL,
  locality_id    SMALLINT UNSIGNED NULL,
  is_active      TINYINT(1) NOT NULL DEFAULT 1,
  remember_token VARCHAR(100) NULL,
  created_at     TIMESTAMP NULL,
  updated_at     TIMESTAMP NULL,
  CONSTRAINT fk_users_locality FOREIGN KEY (locality_id) REFERENCES localities(id) ON DELETE RESTRICT,
  INDEX idx_users_role (role)
) ENGINE=InnoDB;

-- 4. Signalements anonymisés (P-O1, P-O2, NF-Confidentialité)
-- Aucune colonne nom, téléphone, adresse précise, IP ou user-agent.
CREATE TABLE reports (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_token     CHAR(36) NOT NULL UNIQUE,
  locality_id      SMALLINT UNSIGNED NOT NULL,
  syndrome_id      TINYINT UNSIGNED NOT NULL,
  onset_date       DATE NOT NULL,
  reported_on      DATE NOT NULL,
  age_group        ENUM('0-4', '5-14', '15-49', '50-64', '65+') NOT NULL,
  sex              ENUM('F', 'M') NOT NULL,
  household_count  TINYINT UNSIGNED NOT NULL DEFAULT 1,
  source           ENUM('citoyen', 'asc') NOT NULL DEFAULT 'citoyen',
  reporter_user_id BIGINT UNSIGNED NULL,
  severity_signs   JSON NULL,
  vigilance_level  ENUM('faible', 'modere', 'eleve') NULL,
  is_demo          TINYINT(1) NOT NULL DEFAULT 0,
  created_at       TIMESTAMP NULL,
  CONSTRAINT fk_rep_loc FOREIGN KEY (locality_id) REFERENCES localities(id),
  CONSTRAINT fk_rep_syn FOREIGN KEY (syndrome_id) REFERENCES syndromes(id),
  CONSTRAINT fk_rep_usr FOREIGN KEY (reporter_user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT chk_rep_dates CHECK (onset_date <= reported_on),
  CONSTRAINT chk_rep_house CHECK (household_count BETWEEN 1 AND 50),
  INDEX idx_rep_detect (locality_id, syndrome_id, reported_on),
  INDEX idx_rep_date (reported_on)
) ENGINE=InnoDB;

-- 5. Alertes épidémiologiques détectées et traitées (P-O4, P-O5)
CREATE TABLE alerts (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  locality_id     SMALLINT UNSIGNED NOT NULL,
  syndrome_id     TINYINT UNSIGNED NOT NULL,
  status          ENUM('detectee', 'validee', 'rejetee', 'cloturee', 'obsolete') NOT NULL DEFAULT 'detectee',
  recent_cases    SMALLINT UNSIGNED NOT NULL,
  ref_mean        DECIMAL(6,2) NOT NULL,
  threshold       DECIMAL(6,2) NOT NULL,
  params_snapshot JSON NOT NULL,
  detected_at     DATETIME NOT NULL,
  decided_by      BIGINT UNSIGNED NULL,
  decided_at      DATETIME NULL,
  created_at      TIMESTAMP NULL,
  updated_at      TIMESTAMP NULL,
  CONSTRAINT fk_al_loc FOREIGN KEY (locality_id) REFERENCES localities(id),
  CONSTRAINT fk_al_syn FOREIGN KEY (syndrome_id) REFERENCES syndromes(id),
  CONSTRAINT fk_al_usr FOREIGN KEY (decided_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_al_pair (locality_id, syndrome_id, status),
  INDEX idx_al_status (status)
) ENGINE=InnoDB;

-- 6. Journal d'audit des changements d'état des alertes (P-O5)
CREATE TABLE alert_events (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  alert_id    BIGINT UNSIGNED NOT NULL,
  user_id     BIGINT UNSIGNED NULL,
  from_status ENUM('detectee', 'validee', 'rejetee', 'cloturee', 'obsolete') NULL,
  to_status   ENUM('detectee', 'validee', 'rejetee', 'cloturee', 'obsolete') NOT NULL,
  comment     TEXT NULL,
  snapshot    JSON NULL,
  created_at  TIMESTAMP NULL,
  CONSTRAINT fk_ev_alert FOREIGN KEY (alert_id) REFERENCES alerts(id) ON DELETE CASCADE,
  CONSTRAINT fk_ev_user  FOREIGN KEY (user_id)  REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_ev_alert (alert_id, created_at)
) ENGINE=InnoDB;

-- 7. Messages de sensibilisation validés (P-O6)
CREATE TABLE messages (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title        VARCHAR(150) NOT NULL,
  body         TEXT NOT NULL,
  syndrome_id  TINYINT UNSIGNED NULL,
  alert_id     BIGINT UNSIGNED NULL,
  author_id    BIGINT UNSIGNED NOT NULL,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  published_at DATETIME NOT NULL,
  created_at   TIMESTAMP NULL,
  updated_at   TIMESTAMP NULL,
  CONSTRAINT fk_msg_syn   FOREIGN KEY (syndrome_id) REFERENCES syndromes(id),
  CONSTRAINT fk_msg_alert FOREIGN KEY (alert_id)    REFERENCES alerts(id) ON DELETE SET NULL,
  CONSTRAINT fk_msg_auth  FOREIGN KEY (author_id)   REFERENCES users(id),
  INDEX idx_msg_pub (is_published, published_at)
) ENGINE=InnoDB;

-- 8. Ciblage géographique des messages (P-O6)
CREATE TABLE message_localities (
  message_id  BIGINT UNSIGNED NOT NULL,
  locality_id SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (message_id, locality_id),
  CONSTRAINT fk_ml_msg FOREIGN KEY (message_id)  REFERENCES messages(id)   ON DELETE CASCADE,
  CONSTRAINT fk_ml_loc FOREIGN KEY (locality_id) REFERENCES localities(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 9. Paramètres dynamiques de détection d'alerte (P-O4)
CREATE TABLE settings (
  `key`      VARCHAR(40) PRIMARY KEY,
  `value`    VARCHAR(100) NOT NULL,
  updated_by BIGINT UNSIGNED NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT fk_set_usr FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;