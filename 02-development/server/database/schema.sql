-- بورس‌یار | ساختار کامل پایگاه داده MySQL/MariaDB
-- زمان‌ها UTC؛ نمایش شمسی در رابط کاربری انجام شود.
SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS users (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 username VARCHAR(80) NOT NULL,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('admin','user') NOT NULL DEFAULT 'user',
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 must_change_password TINYINT(1) NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 last_login_at DATETIME NULL,
 PRIMARY KEY (id), UNIQUE KEY uq_users_username (username), KEY ix_users_role_active (role,is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_sessions_audit (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 user_id BIGINT UNSIGNED NULL,
 event_type VARCHAR(40) NOT NULL,
 ip_hash CHAR(64) NULL,
 user_agent VARCHAR(255) NULL,
 details_json JSON NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id), KEY ix_audit_user_time (user_id,created_at),
 CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_settings (
 setting_key VARCHAR(100) NOT NULL,
 setting_value_json JSON NOT NULL,
 updated_by BIGINT UNSIGNED NULL,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (setting_key),
 CONSTRAINT fk_settings_user FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS instruments (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 symbol VARCHAR(40) NOT NULL,
 title VARCHAR(190) NULL,
 instrument_type VARCHAR(40) NOT NULL DEFAULT 'equity',
 market_code VARCHAR(40) NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id), UNIQUE KEY uq_instruments_symbol (symbol)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS market_quotes (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 instrument_id BIGINT UNSIGNED NOT NULL,
 price DECIMAL(24,6) NOT NULL,
 currency_code CHAR(3) NOT NULL DEFAULT 'IRR',
 source_name VARCHAR(190) NOT NULL,
 source_timestamp DATETIME NULL,
 received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 quality_code VARCHAR(40) NULL,
 raw_payload JSON NULL,
 PRIMARY KEY (id), KEY ix_quotes_instrument_time (instrument_id,source_timestamp),
 CONSTRAINT fk_quotes_instrument FOREIGN KEY (instrument_id) REFERENCES instruments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS analysis_decisions (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 user_id BIGINT UNSIGNED NOT NULL,
 instrument_id BIGINT UNSIGNED NOT NULL,
 action_code VARCHAR(24) NOT NULL,
 reference_price DECIMAL(24,6) NOT NULL,
 target_price DECIMAL(24,6) NULL,
 invalidation_price DECIMAL(24,6) NULL,
 horizon_days SMALLINT UNSIGNED NULL,
 confidence TINYINT UNSIGNED NULL,
 rationale TEXT NULL,
 evidence_json JSON NULL,
 data_as_of DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id), KEY ix_decisions_user_time (user_id,created_at),
 CONSTRAINT fk_decisions_user FOREIGN KEY (user_id) REFERENCES users(id),
 CONSTRAINT fk_decisions_instrument FOREIGN KEY (instrument_id) REFERENCES instruments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS simulator_accounts (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 user_id BIGINT UNSIGNED NOT NULL,
 account_name VARCHAR(120) NOT NULL DEFAULT 'حساب آزمایشی',
 initial_cash DECIMAL(24,2) NOT NULL,
 cash_balance DECIMAL(24,2) NOT NULL,
 currency_code CHAR(3) NOT NULL DEFAULT 'IRR',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (id), KEY ix_sim_accounts_user (user_id),
 CONSTRAINT fk_sim_accounts_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS simulator_ledger (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 account_id BIGINT UNSIGNED NOT NULL,
 instrument_id BIGINT UNSIGNED NOT NULL,
 decision_id BIGINT UNSIGNED NULL,
 side ENUM('buy','sell') NOT NULL,
 quantity DECIMAL(24,6) NOT NULL,
 unit_price DECIMAL(24,6) NOT NULL,
 fee_amount DECIMAL(24,2) NOT NULL DEFAULT 0,
 gross_amount DECIMAL(24,2) NOT NULL,
 executed_at DATETIME NOT NULL,
 note TEXT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id), KEY ix_ledger_account_time (account_id,executed_at),
 CONSTRAINT fk_ledger_account FOREIGN KEY (account_id) REFERENCES simulator_accounts(id),
 CONSTRAINT fk_ledger_instrument FOREIGN KEY (instrument_id) REFERENCES instruments(id),
 CONSTRAINT fk_ledger_decision FOREIGN KEY (decision_id) REFERENCES analysis_decisions(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS backup_records (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 created_by BIGINT UNSIGNED NOT NULL,
 storage_name VARCHAR(255) NOT NULL,
 file_size BIGINT UNSIGNED NOT NULL,
 checksum_sha256 CHAR(64) NOT NULL,
 status ENUM('created','verified','restored','failed') NOT NULL DEFAULT 'created',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id), KEY ix_backups_created (created_at),
 CONSTRAINT fk_backups_user FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS market_observations (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 source_name VARCHAR(80) NOT NULL,
 source_instrument_code VARCHAR(32) NOT NULL,
 symbol VARCHAR(40) NULL,
 last_price DECIMAL(24,6) NULL,
 closing_price DECIMAL(24,6) NULL,
 previous_close DECIMAL(24,6) NULL,
 trade_volume DECIMAL(28,4) NULL,
 trade_value DECIMAL(28,2) NULL,
 trade_count BIGINT UNSIGNED NULL,
 source_date VARCHAR(16) NULL,
 source_time VARCHAR(16) NULL,
 received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 quality_code VARCHAR(40) NOT NULL DEFAULT 'unverified',
 raw_payload JSON NOT NULL,
 PRIMARY KEY (id),
 KEY ix_market_obs_code_time (source_instrument_code,received_at),
 KEY ix_market_obs_symbol_time (symbol,received_at),
 KEY ix_market_obs_received (received_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS market_collection_runs (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 source_name VARCHAR(80) NOT NULL,
 action_code VARCHAR(40) NOT NULL,
 status ENUM('success','partial','failed') NOT NULL,
 records_received INT UNSIGNED NOT NULL DEFAULT 0,
 error_message VARCHAR(500) NULL,
 started_at DATETIME NOT NULL,
 finished_at DATETIME NULL,
 PRIMARY KEY (id),
 KEY ix_market_runs_source_time (source_name,started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ماژول‌های عملیاتی کاربر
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
