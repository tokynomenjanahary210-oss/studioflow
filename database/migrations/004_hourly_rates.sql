-- Migration 004 : tarifs horaires configurables pour les bâtiments et les salles.
-- Aucun montant n'est inséré par défaut.
PRAGMA foreign_keys = ON;
BEGIN IMMEDIATE;

CREATE TABLE IF NOT EXISTS building_rate (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    building_id   INTEGER NOT NULL REFERENCES building(id) ON DELETE RESTRICT,
    duration_unit TEXT NOT NULL DEFAULT 'heure' CHECK (duration_unit = 'heure'),
    price         INTEGER NOT NULL CHECK (price >= 0),
    valid_from    TEXT NOT NULL,
    valid_to      TEXT,
    CHECK (valid_to IS NULL OR valid_to >= valid_from)
);

CREATE TABLE IF NOT EXISTS room_rate (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    room_id       INTEGER NOT NULL REFERENCES room(id) ON DELETE RESTRICT,
    duration_unit TEXT NOT NULL DEFAULT 'heure' CHECK (duration_unit = 'heure'),
    price         INTEGER NOT NULL CHECK (price >= 0),
    valid_from    TEXT NOT NULL,
    valid_to      TEXT,
    CHECK (valid_to IS NULL OR valid_to >= valid_from)
);

CREATE INDEX IF NOT EXISTS idx_building_rate_period ON building_rate(building_id, valid_from, valid_to);
CREATE INDEX IF NOT EXISTS idx_room_rate_period ON room_rate(room_id, valid_from, valid_to);

ALTER TABLE orders ADD COLUMN building_rate_id INTEGER REFERENCES building_rate(id) ON DELETE RESTRICT;
ALTER TABLE orders ADD COLUMN room_rate_id INTEGER REFERENCES room_rate(id) ON DELETE RESTRICT;
ALTER TABLE orders ADD COLUMN price_per_hour INTEGER CHECK (price_per_hour IS NULL OR price_per_hour >= 0);
ALTER TABLE orders ADD COLUMN total_amount INTEGER CHECK (total_amount IS NULL OR total_amount >= 0);

CREATE TRIGGER IF NOT EXISTS building_rate_no_overlap
BEFORE INSERT ON building_rate
WHEN EXISTS (
    SELECT 1 FROM building_rate AS existing
    WHERE existing.building_id = NEW.building_id
      AND existing.valid_from <= COALESCE(NEW.valid_to, '9999-12-31')
      AND COALESCE(existing.valid_to, '9999-12-31') >= NEW.valid_from
)
BEGIN
    SELECT RAISE(ABORT, 'rate_period_conflict');
END;

CREATE TRIGGER IF NOT EXISTS room_rate_no_overlap
BEFORE INSERT ON room_rate
WHEN EXISTS (
    SELECT 1 FROM room_rate AS existing
    WHERE existing.room_id = NEW.room_id
      AND existing.valid_from <= COALESCE(NEW.valid_to, '9999-12-31')
      AND COALESCE(existing.valid_to, '9999-12-31') >= NEW.valid_from
)
BEGIN
    SELECT RAISE(ABORT, 'rate_period_conflict');
END;

INSERT INTO schema_migrations (version)
VALUES ('004_hourly_rates');

COMMIT;
