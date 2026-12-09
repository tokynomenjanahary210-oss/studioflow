-- StudioFlow : schéma de la base SQLite
-- Les clés étrangères ne sont appliquées que si PRAGMA foreign_keys = ON
-- est exécuté à chaque connexion (voir src/Database.php).
PRAGMA foreign_keys = ON;

-- Comptes du personnel (suppression logique via deleted_at)
CREATE TABLE user (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    name          TEXT    NOT NULL,
    email         TEXT    NOT NULL UNIQUE,
    password_hash TEXT    NOT NULL,
    role          TEXT    NOT NULL DEFAULT 'utilisateur'
                  CHECK (role IN ('utilisateur', 'gestionnaire', 'administrateur')),
    created_at    TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at    TEXT
);

-- Clients : groupes ou artistes qui réservent
CREATE TABLE customer (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id      INTEGER UNIQUE REFERENCES user(id) ON DELETE SET NULL,
    name         TEXT NOT NULL,
    contact_name TEXT,
    email        TEXT,
    phone        TEXT,
    created_at   TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at   TEXT
);

-- Catégories de prestations
CREATE TABLE category (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        TEXT NOT NULL UNIQUE,
    description TEXT
);

-- Prestations : salles et services (prix en Ariary, entiers)
CREATE TABLE product (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL
                REFERENCES category(id) ON DELETE RESTRICT,
    name        TEXT    NOT NULL,
    description TEXT,
    price       INTEGER NOT NULL CHECK (price >= 0),
    unit        TEXT    NOT NULL CHECK (unit IN ('heure', 'titre', 'jour')),
    deleted_at  TEXT
);

-- Réservations (le nom "order" est un mot réservé en SQL)
CREATE TABLE orders (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id  INTEGER NOT NULL
                 REFERENCES customer(id) ON DELETE RESTRICT,
    user_id      INTEGER NOT NULL
                 REFERENCES user(id) ON DELETE RESTRICT,
    session_date TEXT    NOT NULL,  -- format AAAA-MM-JJ
    status       TEXT    NOT NULL DEFAULT 'en_attente'
                 CHECK (status IN ('en_attente', 'confirmee', 'terminee', 'annulee')),
    created_at   TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at   TEXT
);

-- Lignes d'une réservation (unit_price = prix au moment de la réservation)
CREATE TABLE order_line (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id   INTEGER NOT NULL
               REFERENCES orders(id) ON DELETE CASCADE,
    product_id INTEGER NOT NULL
               REFERENCES product(id) ON DELETE RESTRICT,
    quantity   INTEGER NOT NULL CHECK (quantity > 0),
    unit_price INTEGER NOT NULL CHECK (unit_price >= 0)
);

-- Index pour les listes, filtres et jointures
CREATE INDEX idx_customer_name        ON customer(name);
CREATE INDEX idx_product_category     ON product(category_id);
CREATE INDEX idx_orders_customer      ON orders(customer_id);
CREATE INDEX idx_orders_user          ON orders(user_id);
CREATE INDEX idx_orders_session_date  ON orders(session_date);
CREATE INDEX idx_orders_status        ON orders(status);
CREATE INDEX idx_order_line_order     ON order_line(order_id);
CREATE INDEX idx_order_line_product   ON order_line(product_id);
