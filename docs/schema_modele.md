# Schéma du modèle de données StudioFlow

Le schéma réel est créé par `database/schema.sql`, complété par les migrations
de `database/migrations/` et initialisé par `bin/init_db.php`.

```mermaid
erDiagram
    USER o|--o| CUSTOMER : "peut posséder"
    CUSTOMER ||--o{ ORDERS : "réserve"
    USER ||--o{ ORDERS : "à l'origine"
    BUILDING ||--|{ ROOM : "contient"
    ROOM ||--o{ ROOM_EQUIPMENT : "dispose"
    EQUIPMENT ||--o{ ROOM_EQUIPMENT : "est affecté"
    BUILDING ||--o{ BUILDING_RATE : "tarif par défaut"
    ROOM ||--o{ ROOM_RATE : "tarif particulier"
    CATEGORY ||--o{ PRODUCT : "ancien produit"
    CATEGORY ||--o{ SERVICE : "classe"
    SERVICE ||--o{ SERVICE_RATE : "tarif"
    ORDERS ||--o{ ORDER_LINE : "historique générique"
    PRODUCT ||--o{ ORDER_LINE : "produit historique"
    ORDERS ||--o{ ORDER_EQUIPMENT : "choisit"
    EQUIPMENT ||--o{ ORDER_EQUIPMENT : "est choisi"
    ORDERS ||--o{ ORDER_SERVICE : "choisit"
    SERVICE ||--o{ ORDER_SERVICE : "est choisi"
    ROOM ||--o{ AVAILABILITY_BLOCK : "est bloquée"
    ORDERS ||--o{ RESERVATION_REVISION : "garde"
    USER o|--o{ RESERVATION_REVISION : "modifie"

    USER {
        int id PK
        text name
        text email UK
        text password_hash
        text role
        text deleted_at
    }
    CUSTOMER {
        int id PK
        int user_id FK
        text name
        text contact_name
        text email
        text phone
        text deleted_at
    }
    BUILDING {
        int id PK
        text code UK
        text name
        int is_active
    }
    ROOM {
        int id PK
        int building_id FK
        text code
        text name
        int is_active
    }
    EQUIPMENT {
        int id PK
        text name UK
        int is_active
    }
    ROOM_EQUIPMENT {
        int room_id PK,FK
        int equipment_id PK,FK
        int quantity
    }
    BUILDING_RATE {
        int id PK
        int building_id FK
        int price
        text valid_from
        text valid_to
    }
    ROOM_RATE {
        int id PK
        int room_id FK
        int price
        text valid_from
        text valid_to
    }
    CATEGORY {
        int id PK
        text name UK
    }
    PRODUCT {
        int id PK
        int category_id FK
        int price
        text unit
        text deleted_at
    }
    SERVICE {
        int id PK
        int category_id FK
        text name
        int is_active
    }
    SERVICE_RATE {
        int id PK
        int service_id FK
        text unit
        int price
        text valid_from
        text valid_to
    }
    ORDERS {
        int id PK
        int customer_id FK
        int user_id FK
        int room_id FK
        text session_date
        text starts_at
        text ends_at
        text origin
        text status
        int total_amount
        text deleted_at
    }
    ORDER_LINE {
        int id PK
        int order_id FK
        int product_id FK
        int quantity
        int unit_price
    }
    ORDER_EQUIPMENT {
        int order_id PK,FK
        int equipment_id PK,FK
        int quantity
    }
    ORDER_SERVICE {
        int order_id PK,FK
        int service_id PK,FK
        int quantity
        int unit_price
        int total_price
    }
    AVAILABILITY_BLOCK {
        int id PK
        int room_id FK
        text starts_at
        text ends_at
        text reason
    }
    LOGIN_ATTEMPT {
        int id PK
        text email
        text ip_address
        text attempted_at
    }
    RESERVATION_REVISION {
        int id PK
        int order_id FK
        int created_by FK
        text status
        int total_amount
    }
```

## Structures historiques

- `product` et `order_line` conservent les anciennes réservations du modèle générique.
- Les nouvelles réservations utilisent `room`, `order_equipment`, `service`,
  `order_service` et les colonnes de tarif présentes sur `orders`.
- `room_id`, `starts_at`, `ends_at` et `origin` restent nullables afin de
  préserver les anciennes réservations sans inventer d'informations.
- `reservation_revision` conserve un instantané des anciennes valeurs lors d'une
  modification de réservation.

## Contraintes principales

- Les clés étrangères sont activées dans `Database::get()` avec
  `PRAGMA foreign_keys = ON`.
- Les chevauchements sont vérifiés côté contrôleur et par les déclencheurs SQLite.
- Les tarifs de bâtiment, salle et prestation ne peuvent pas se chevaucher.
- Les suppressions utilisent principalement `deleted_at` ou l'activation
  `is_active` afin de préserver l'historique.
