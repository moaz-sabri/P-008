-- Accounts come from TAM: the project keeps the TAM id, the display name, the plan key and the TAM session.
-- email/password_hash stay for compatibility (email = TAM id, password_hash = '').
ALTER TABLE users ADD COLUMN tam_uid VARCHAR(80) NULL;
ALTER TABLE users ADD COLUMN name VARCHAR(120) NOT NULL DEFAULT '';
ALTER TABLE users ADD COLUMN plan VARCHAR(40) NOT NULL DEFAULT 'user';
ALTER TABLE users ADD COLUMN tam_refresh VARCHAR(128) NULL;
ALTER TABLE users ADD COLUMN tam_checked_at BIGINT NOT NULL DEFAULT 0;
CREATE UNIQUE INDEX idx_users_tam_uid ON users (tam_uid);
