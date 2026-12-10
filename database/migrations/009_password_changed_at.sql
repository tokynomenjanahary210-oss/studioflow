-- Migration 009 : invalider les sessions ouvertes après un changement de mot de passe.
PRAGMA foreign_keys = ON;
BEGIN IMMEDIATE;

ALTER TABLE user ADD COLUMN password_changed_at TEXT;

INSERT OR IGNORE INTO schema_migrations (version)
VALUES ('009_password_changed_at');

COMMIT;
