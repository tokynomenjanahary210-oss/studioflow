-- Migration 005 : catalogue de prestations indépendant des bâtiments et salles.
-- Le catalogue reste vide tant que l'administrateur n'a pas saisi les offres réelles.
PRAGMA foreign_keys = ON;
BEGIN IMMEDIATE;

CREATE TABLE IF NOT EXISTS service (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL REFERENCES category(id) ON DELETE RESTRICT,
    name        TEXT NOT NULL,
    description TEXT,
    is_active   INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
    created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (category_id, name)
);

CREATE TABLE IF NOT EXISTS service_rate (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    service_id    INTEGER NOT NULL REFERENCES service(id) ON DELETE RESTRICT,
    unit          TEXT NOT NULL CHECK (unit IN ('heure', 'titre', 'jour')),
    price         INTEGER NOT NULL CHECK (price >= 0),
    valid_from    TEXT NOT NULL,
    valid_to      TEXT,
    CHECK (valid_to IS NULL OR valid_to >= valid_from)
);

CREATE TABLE IF NOT EXISTS order_service (
    order_id       INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    service_id     INTEGER NOT NULL REFERENCES service(id) ON DELETE RESTRICT,
    service_rate_id INTEGER REFERENCES service_rate(id) ON DELETE RESTRICT,
    quantity       INTEGER NOT NULL CHECK (quantity > 0),
    unit           TEXT NOT NULL CHECK (unit IN ('heure', 'titre', 'jour')),
    unit_price     INTEGER NOT NULL CHECK (unit_price >= 0),
    total_price    INTEGER NOT NULL CHECK (total_price >= 0),
    PRIMARY KEY (order_id, service_id)
);

CREATE INDEX IF NOT EXISTS idx_service_category ON service(category_id, is_active);
CREATE INDEX IF NOT EXISTS idx_service_rate_period ON service_rate(service_id, valid_from, valid_to);
CREATE INDEX IF NOT EXISTS idx_order_service_order ON order_service(order_id);

CREATE TRIGGER IF NOT EXISTS service_rate_no_overlap
BEFORE INSERT ON service_rate
WHEN EXISTS (
    SELECT 1 FROM service_rate AS existing
    WHERE existing.service_id = NEW.service_id
      AND existing.valid_from <= COALESCE(NEW.valid_to, '9999-12-31')
      AND COALESCE(existing.valid_to, '9999-12-31') >= NEW.valid_from
)
BEGIN
    SELECT RAISE(ABORT, 'service_rate_period_conflict');
END;

INSERT INTO schema_migrations (version)
VALUES ('005_services');

COMMIT;
