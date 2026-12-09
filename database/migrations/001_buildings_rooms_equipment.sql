-- Migration 001 : bâtiments, salles et équipement
-- À appliquer sur une copie ou une sauvegarde avant la base active.
-- N'efface ni ne modifie les tables existantes.

PRAGMA foreign_keys = ON;
BEGIN IMMEDIATE;

CREATE TABLE IF NOT EXISTS schema_migrations (
    version    TEXT PRIMARY KEY,
    applied_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS building (
    id                       INTEGER PRIMARY KEY,
    code                     TEXT NOT NULL UNIQUE CHECK (code IN ('A', 'B', 'C', 'D')),
    name                     TEXT NOT NULL,
    description              TEXT NOT NULL,
    sound_system_included    INTEGER NOT NULL CHECK (sound_system_included IN (0, 1)),
    instruments_included     INTEGER NOT NULL CHECK (instruments_included IN (0, 1)),
    technician_available     INTEGER NOT NULL CHECK (technician_available IN (0, 1)),
    comfort_level            TEXT NOT NULL CHECK (comfort_level IN ('essentiel', 'standard', 'premium')),
    is_active                INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1))
);

CREATE TABLE IF NOT EXISTS room (
    id          INTEGER PRIMARY KEY,
    building_id INTEGER NOT NULL REFERENCES building(id) ON DELETE RESTRICT,
    code        TEXT NOT NULL,
    name        TEXT NOT NULL,
    is_active   INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
    UNIQUE (building_id, code)
);

CREATE TABLE IF NOT EXISTS equipment (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        TEXT NOT NULL UNIQUE,
    description TEXT,
    is_active   INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1))
);

CREATE TABLE IF NOT EXISTS room_equipment (
    room_id      INTEGER NOT NULL REFERENCES room(id) ON DELETE RESTRICT,
    equipment_id INTEGER NOT NULL REFERENCES equipment(id) ON DELETE RESTRICT,
    quantity     INTEGER NOT NULL DEFAULT 1 CHECK (quantity > 0),
    PRIMARY KEY (room_id, equipment_id)
);

CREATE INDEX IF NOT EXISTS idx_room_building ON room(building_id);

INSERT OR IGNORE INTO building
    (id, code, name, description, sound_system_included, instruments_included, technician_available, comfort_level)
VALUES
    (1, 'A', 'Studio essentiel', 'Solution économique ; le client apporte sa sonorisation et ses instruments.', 0, 0, 0, 'essentiel'),
    (2, 'B', 'Studio sonorisé', 'Sonorisation incluse ; le client apporte ses instruments.', 1, 0, 0, 'standard'),
    (3, 'C', 'Studio équipé', 'Sonorisation et instruments inclus ; enregistrement avec technicien disponible.', 1, 1, 1, 'standard'),
    (4, 'D', 'Studio premium', 'Équipement complet, enregistrement avec technicien et confort supplémentaire.', 1, 1, 1, 'premium');

INSERT OR IGNORE INTO room (id, building_id, code, name) VALUES
    (1, 1, 'A01', 'Salle A01'), (2, 1, 'A02', 'Salle A02'),
    (3, 1, 'A03', 'Salle A03'), (4, 1, 'A04', 'Salle A04'),
    (5, 1, 'A05', 'Salle A05'), (6, 1, 'A06', 'Salle A06'),
    (7, 1, 'A07', 'Salle A07'), (8, 1, 'A08', 'Salle A08'),
    (9, 2, 'B01', 'Salle B01'), (10, 2, 'B02', 'Salle B02'),
    (11, 2, 'B03', 'Salle B03'), (12, 2, 'B04', 'Salle B04'),
    (13, 2, 'B05', 'Salle B05'), (14, 2, 'B06', 'Salle B06'),
    (15, 2, 'B07', 'Salle B07'), (16, 2, 'B08', 'Salle B08'),
    (17, 3, 'C01', 'Salle C01'), (18, 3, 'C02', 'Salle C02'),
    (19, 3, 'C03', 'Salle C03'), (20, 3, 'C04', 'Salle C04'),
    (21, 3, 'C05', 'Salle C05'),
    (22, 4, 'D01', 'Salle D01'), (23, 4, 'D02', 'Salle D02'),
    (24, 4, 'D03', 'Salle D03');

INSERT OR IGNORE INTO schema_migrations (version)
VALUES ('001_buildings_rooms_equipment');

COMMIT;
