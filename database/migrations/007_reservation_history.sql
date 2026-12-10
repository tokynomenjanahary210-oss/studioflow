-- Migration 007 : historique des changements de statut et des modifications de reservation.
PRAGMA foreign_keys = ON;
BEGIN IMMEDIATE;

ALTER TABLE orders ADD COLUMN status_changed_at TEXT;
ALTER TABLE orders ADD COLUMN status_changed_by INTEGER REFERENCES user(id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS reservation_revision (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id          INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    created_at        TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by        INTEGER REFERENCES user(id) ON DELETE SET NULL,
    customer_id       INTEGER NOT NULL,
    room_id           INTEGER,
    starts_at         TEXT,
    ends_at           TEXT,
    origin            TEXT,
    status            TEXT NOT NULL,
    building_rate_id  INTEGER,
    room_rate_id      INTEGER,
    price_per_hour    INTEGER,
    total_amount      INTEGER
);

CREATE TABLE IF NOT EXISTS reservation_revision_equipment (
    revision_id  INTEGER NOT NULL REFERENCES reservation_revision(id) ON DELETE CASCADE,
    equipment_id INTEGER NOT NULL,
    quantity     INTEGER NOT NULL CHECK (quantity > 0),
    PRIMARY KEY (revision_id, equipment_id)
);

CREATE TABLE IF NOT EXISTS reservation_revision_service (
    revision_id   INTEGER NOT NULL REFERENCES reservation_revision(id) ON DELETE CASCADE,
    service_id    INTEGER NOT NULL,
    service_rate_id INTEGER,
    quantity      INTEGER NOT NULL CHECK (quantity > 0),
    unit          TEXT NOT NULL,
    unit_price    INTEGER NOT NULL CHECK (unit_price >= 0),
    total_price   INTEGER NOT NULL CHECK (total_price >= 0),
    PRIMARY KEY (revision_id, service_id)
);

CREATE INDEX IF NOT EXISTS idx_reservation_revision_order
    ON reservation_revision(order_id, created_at);

INSERT INTO schema_migrations (version)
VALUES ('007_reservation_history');

COMMIT;
