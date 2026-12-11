-- Migration 008 : quantité disponible pour le catalogue de produits.
PRAGMA foreign_keys = ON;
BEGIN IMMEDIATE;

ALTER TABLE product
    ADD COLUMN stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0);

INSERT INTO schema_migrations (version)
VALUES ('008_product_stock');

COMMIT;
