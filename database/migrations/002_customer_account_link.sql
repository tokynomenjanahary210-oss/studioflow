-- Migration 002 : associer une fiche client à un compte, sans deviner
-- les associations des fiches déjà présentes.
PRAGMA foreign_keys = ON;
BEGIN IMMEDIATE;

ALTER TABLE customer
    ADD COLUMN user_id INTEGER REFERENCES user(id) ON DELETE SET NULL;

CREATE UNIQUE INDEX idx_customer_user_unique ON customer(user_id);

INSERT INTO schema_migrations (version)
VALUES ('002_customer_account_link');

COMMIT;
