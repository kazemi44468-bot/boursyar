-- Migration 001: operational workspace modules
-- Run once only when upgrading a database created before these tables existed.

CREATE TABLE IF NOT EXISTS user_watchlists (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 user_id BIGINT UNSIGNED NOT NULL,
 instrument_code VARCHAR(32) NOT NULL,
 symbol VARCHAR(40) NOT NULL,
 title VARCHAR(190) NULL,
 sort_order INT NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 UNIQUE KEY uq_watchlist_user_instrument (user_id,instrument_code),
 KEY ix_watchlist_user_sort (user_id,sort_order),
 CONSTRAINT fk_watchlist_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS trade_journal (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 user_id BIGINT UNSIGNED NOT NULL,
 instrument_code VARCHAR(32) NULL,
 symbol VARCHAR(40) NOT NULL,
 side ENUM('buy','sell','watch','other') NOT NULL DEFAULT 'watch',
 thesis TEXT NOT NULL,
 entry_price DECIMAL(24,6) NULL,
 exit_price DECIMAL(24,6) NULL,
 quantity DECIMAL(24,6) NULL,
 risk_note TEXT NULL,
 emotion_code VARCHAR(40) NULL,
 outcome_note TEXT NULL,
 status ENUM('open','closed','cancelled') NOT NULL DEFAULT 'open',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 KEY ix_journal_user_time (user_id,created_at),
 KEY ix_journal_user_status (user_id,status),
 CONSTRAINT fk_journal_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_portfolios (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 user_id BIGINT UNSIGNED NOT NULL,
 portfolio_name VARCHAR(120) NOT NULL,
 currency_code CHAR(3) NOT NULL DEFAULT 'IRR',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 KEY ix_portfolios_user (user_id),
 CONSTRAINT fk_portfolios_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS portfolio_positions (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 portfolio_id BIGINT UNSIGNED NOT NULL,
 instrument_code VARCHAR(32) NOT NULL,
 symbol VARCHAR(40) NOT NULL,
 quantity DECIMAL(24,6) NOT NULL,
 average_cost DECIMAL(24,6) NOT NULL,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 UNIQUE KEY uq_portfolio_position (portfolio_id,instrument_code),
 CONSTRAINT fk_positions_portfolio FOREIGN KEY (portfolio_id) REFERENCES user_portfolios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
