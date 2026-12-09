-- Migration 003 : horaires, salle et instruments choisis pour les réservations.
-- Les colonnes restent nullables pour préserver l'historique antérieur.
PRAGMA foreign_keys = ON;
BEGIN IMMEDIATE;

ALTER TABLE orders ADD COLUMN room_id INTEGER REFERENCES room(id) ON DELETE RESTRICT;
ALTER TABLE orders ADD COLUMN starts_at TEXT;
ALTER TABLE orders ADD COLUMN ends_at TEXT;
ALTER TABLE orders ADD COLUMN origin TEXT CHECK (origin IN ('en_ligne', 'presentiel', 'telephone'));

CREATE TABLE IF NOT EXISTS order_equipment (
    order_id     INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    equipment_id INTEGER NOT NULL REFERENCES equipment(id) ON DELETE RESTRICT,
    quantity     INTEGER NOT NULL CHECK (quantity > 0),
    PRIMARY KEY (order_id, equipment_id)
);

CREATE TABLE IF NOT EXISTS availability_block (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    room_id    INTEGER NOT NULL REFERENCES room(id) ON DELETE RESTRICT,
    starts_at  TEXT NOT NULL,
    ends_at    TEXT NOT NULL,
    reason     TEXT,
    CHECK (starts_at < ends_at)
);

CREATE INDEX IF NOT EXISTS idx_orders_room_period ON orders(room_id, starts_at, ends_at);
CREATE INDEX IF NOT EXISTS idx_order_equipment_order ON order_equipment(order_id);
CREATE INDEX IF NOT EXISTS idx_availability_block_room_period ON availability_block(room_id, starts_at, ends_at);

CREATE TRIGGER IF NOT EXISTS orders_room_period_insert_check
BEFORE INSERT ON orders
WHEN NEW.room_id IS NOT NULL
BEGIN
    SELECT CASE
        WHEN NEW.starts_at IS NULL OR NEW.ends_at IS NULL OR NEW.origin IS NULL OR NEW.starts_at >= NEW.ends_at
        THEN RAISE(ABORT, 'invalid_room_period')
    END;
    SELECT CASE
        WHEN EXISTS (
            SELECT 1 FROM orders AS o
            WHERE o.room_id = NEW.room_id
              AND o.deleted_at IS NULL
              AND o.status <> 'annulee'
              AND NEW.starts_at < o.ends_at
              AND NEW.ends_at > o.starts_at
        ) THEN RAISE(ABORT, 'room_time_conflict')
    END;
    SELECT CASE
        WHEN EXISTS (
            SELECT 1 FROM availability_block AS b
            WHERE b.room_id = NEW.room_id
              AND NEW.starts_at < b.ends_at
              AND NEW.ends_at > b.starts_at
        ) THEN RAISE(ABORT, 'room_unavailable')
    END;
END;

CREATE TRIGGER IF NOT EXISTS orders_room_period_update_check
BEFORE UPDATE OF room_id, starts_at, ends_at, status ON orders
WHEN NEW.room_id IS NOT NULL AND NEW.status <> 'annulee'
BEGIN
    SELECT CASE
        WHEN NEW.starts_at IS NULL OR NEW.ends_at IS NULL OR NEW.origin IS NULL OR NEW.starts_at >= NEW.ends_at
        THEN RAISE(ABORT, 'invalid_room_period')
    END;
    SELECT CASE
        WHEN EXISTS (
            SELECT 1 FROM orders AS o
            WHERE o.id <> NEW.id
              AND o.room_id = NEW.room_id
              AND o.deleted_at IS NULL
              AND o.status <> 'annulee'
              AND NEW.starts_at < o.ends_at
              AND NEW.ends_at > o.starts_at
        ) THEN RAISE(ABORT, 'room_time_conflict')
    END;
    SELECT CASE
        WHEN EXISTS (
            SELECT 1 FROM availability_block AS b
            WHERE b.room_id = NEW.room_id
              AND NEW.starts_at < b.ends_at
              AND NEW.ends_at > b.starts_at
        ) THEN RAISE(ABORT, 'room_unavailable')
    END;
END;

INSERT INTO schema_migrations (version)
VALUES ('003_room_reservations');

COMMIT;
