-- StudioFlow : données de démonstration (noms et numéros fictifs)
-- Mot de passe de tous les comptes de démonstration : motdepasse123
PRAGMA foreign_keys = ON;

INSERT INTO user (id, name, email, password_hash, role, created_at) VALUES
 (1, 'Admin StudioFlow',  'admin@studioflow.test',        '$2y$10$f8QhC85kb1kaySVYVXRk7.P32QAt/so.LYpXGJ02dIdMCIsKMJDFK', 'administrateur', '2026-11-01 08:00:00'),
 (2, 'Rivo Gestionnaire', 'gestionnaire@studioflow.test', '$2y$10$f8QhC85kb1kaySVYVXRk7.P32QAt/so.LYpXGJ02dIdMCIsKMJDFK', 'gestionnaire',   '2026-11-01 08:05:00'),
 (3, 'Lalaina Employée',  'employe@studioflow.test',      '$2y$10$f8QhC85kb1kaySVYVXRk7.P32QAt/so.LYpXGJ02dIdMCIsKMJDFK', 'utilisateur',    '2026-11-02 09:00:00'),
 (4, 'Hery Employé',      'hery@studioflow.test',         '$2y$10$f8QhC85kb1kaySVYVXRk7.P32QAt/so.LYpXGJ02dIdMCIsKMJDFK', 'utilisateur',    '2026-11-03 09:30:00');

INSERT INTO category (id, name, description) VALUES
 (1, 'Répétition',            'Salles pour répéter en groupe'),
 (2, 'Enregistrement',        'Sessions en cabine avec ingénieur du son'),
 (3, 'Mixage et mastering',   'Finalisation des titres enregistrés'),
 (4, 'Location de matériel',  'Instruments et amplis loués à la journée');

INSERT INTO product (id, category_id, name, description, price, unit) VALUES
 (1, 1, 'Salle A (petite salle)',        'Salle de répétition, 20 m², batterie fournie',      20000,  'heure'),
 (2, 1, 'Salle B (grande salle)',        'Salle de répétition, 35 m², sonorisation complète', 30000,  'heure'),
 (3, 2, 'Cabine d''enregistrement',      'Cabine avec ingénieur du son',                      60000,  'heure'),
 (4, 2, 'Prise de voix',                 'Cabine voix, micro de studio',                      45000,  'heure'),
 (5, 3, 'Mixage d''un titre',            'Mixage stéréo d''un titre',                         150000, 'titre'),
 (6, 3, 'Mastering d''un titre',         'Mastering final d''un titre',                       100000, 'titre'),
 (7, 4, 'Location de batterie',          'Batterie complète',                                 15000,  'jour'),
 (8, 4, 'Location d''ampli guitare',     'Ampli à lampes',                                    10000,  'jour');

INSERT INTO customer (id, name, contact_name, email, phone, created_at) VALUES
 (1, 'Tantsaha Rock',         'Njaka Rabe',      'njaka@tantsaharock.test',  '034 00 000 01', '2026-11-05 10:00:00'),
 (2, 'Les Zébus Électriques', 'Mialy Rasoa',     'mialy@zebus.test',         '033 00 000 02', '2026-11-06 11:00:00'),
 (3, 'Mora Mora Trio',        'Tiana Andry',     'tiana@moramora.test',      '032 00 000 03', '2026-11-07 14:00:00'),
 (4, 'Fanilo Band',           'Hasina Rakoto',   NULL,                       '034 00 000 04', '2026-11-10 09:30:00'),
 (5, 'Ravo Soa',              'Ravo Soa',        'ravo@ravosoa.test',        '033 00 000 05', '2026-11-12 16:00:00'),
 (6, 'Hira Gasy Moderne',     'Fidy Randria',    'fidy@hiragasy.test',       '032 00 000 06', '2026-11-15 10:30:00'),
 (7, 'Vorona Jazz',           'Soa Ramanana',    'soa@voronajazz.test',      '034 00 000 07', '2026-11-20 15:00:00'),
 (8, 'Ancien groupe (supprimé)', 'Contact supprimé', NULL,                   NULL,            '2026-10-01 10:00:00');
-- Le client 8 est supprimé logiquement : il ne doit plus apparaître dans les listes.
UPDATE customer SET deleted_at = '2026-11-30 12:00:00' WHERE id = 8;

INSERT INTO orders (id, customer_id, user_id, session_date, status, created_at) VALUES
 (1, 1, 3, '2026-11-10', 'terminee',   '2026-11-05 10:30:00'),
 (2, 2, 3, '2026-11-14', 'terminee',   '2026-11-08 11:00:00'),
 (3, 3, 4, '2026-11-20', 'terminee',   '2026-11-15 09:00:00'),
 (4, 1, 4, '2026-11-27', 'annulee',    '2026-11-22 10:00:00'),
 (5, 5, 3, '2026-12-03', 'terminee',   '2026-11-28 14:00:00'),
 (6, 4, 4, '2026-12-09', 'confirmee',  '2026-12-02 09:30:00'),
 (7, 6, 3, '2026-12-12', 'confirmee',  '2026-12-04 10:15:00'),
 (8, 7, 4, '2026-12-15', 'en_attente', '2026-12-06 16:45:00'),
 (9, 2, 3, '2026-12-18', 'en_attente', '2026-12-07 11:20:00');

INSERT INTO order_line (order_id, product_id, quantity, unit_price) VALUES
 (1, 1, 2, 20000),
 (2, 2, 3, 30000),
 (2, 7, 1, 15000),
 (3, 3, 4, 60000),
 (3, 5, 1, 150000),
 (4, 1, 2, 20000),
 (5, 4, 2, 45000),
 (5, 6, 1, 100000),
 (6, 1, 3, 20000),
 (7, 2, 2, 30000),
 (7, 8, 2, 10000),
 (8, 3, 5, 60000),
 (8, 5, 2, 150000),
 (9, 2, 4, 30000);
