-- =====================================================================
--  SKEMA E BAZËS  |  PHP + MySQL
--
--  Zakonisht NUK duhet ta importosh vetë: faqja /install.php e ekzekuton
--  këtë skedar automatikisht. Mund ta importosh dhe manualisht
--  (phpMyAdmin / Wasmer DB Explorer -> Import), pastaj shto adminin nga install.php.
--
--  Nuk përmban CREATE DATABASE / USE: përdoret baza që ke zgjedhur ti.
--  Është i sigurt për t'u ekzekutuar sërish (nuk fshin asgjë).
-- =====================================================================

SET NAMES utf8mb4;

-- Adminët (hyrja në panel)
CREATE TABLE IF NOT EXISTS admins (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username      VARCHAR(50)  NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admins_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Kategoritë e menusë (Pijet, Pica, Ëmbëlsira ...)
CREATE TABLE IF NOT EXISTS categories (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name       VARCHAR(100) NOT NULL,
  sort_order INT          NOT NULL DEFAULT 0,
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Artikujt e menusë (pjatat dhe pijet)
CREATE TABLE IF NOT EXISTS menu_items (
  id           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  category_id  INT UNSIGNED  NOT NULL,
  name         VARCHAR(150)  NOT NULL,
  description  TEXT          NULL,
  price        DECIMAL(8,2)  NOT NULL DEFAULT 0.00,
  image        VARCHAR(255)  NULL,
  is_available TINYINT(1)    NOT NULL DEFAULT 1,
  created_at   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_items_category (category_id),
  CONSTRAINT fk_items_category FOREIGN KEY (category_id)
    REFERENCES categories (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fotot e ngarkuara (përdoret vetëm kur STORAGE_DRIVER = 'db', p.sh. në Wasmer)
CREATE TABLE IF NOT EXISTS images (
  name       CHAR(20)     NOT NULL,
  mime       VARCHAR(50)  NOT NULL,
  data       MEDIUMBLOB   NOT NULL,
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
