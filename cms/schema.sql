CREATE TABLE IF NOT EXISTS bt_articles (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  section ENUM('blog','guides') NOT NULL,
  slug VARCHAR(160) NOT NULL,
  title VARCHAR(255) NOT NULL,
  seo_title VARCHAR(255) NOT NULL,
  description VARCHAR(320) NOT NULL,
  category VARCHAR(80) NOT NULL DEFAULT '',
  tags VARCHAR(255) NOT NULL DEFAULT '',
  cover VARCHAR(255) NOT NULL DEFAULT '',
  cover_alt VARCHAR(255) NOT NULL DEFAULT '',
  body MEDIUMTEXT NOT NULL,
  legacy_html MEDIUMTEXT NULL,
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  publish_at DATETIME NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY section_slug (section, slug),
  KEY publication (section, status, publish_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bt_login_attempts (
  fingerprint CHAR(64) NOT NULL PRIMARY KEY,
  window_start DATETIME NOT NULL,
  attempts INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
