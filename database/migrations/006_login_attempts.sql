-- Migration 006 : historique temporaire des tentatives de connexion echouees.
PRAGMA foreign_keys = ON;
BEGIN IMMEDIATE;

CREATE TABLE IF NOT EXISTS login_attempt (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    email        TEXT NOT NULL,
    ip_address   TEXT NOT NULL,
    attempted_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_login_attempt_email_time
    ON login_attempt(email, attempted_at);
CREATE INDEX IF NOT EXISTS idx_login_attempt_ip_time
    ON login_attempt(ip_address, attempted_at);

INSERT INTO schema_migrations (version)
VALUES ('006_login_attempts');

COMMIT;
