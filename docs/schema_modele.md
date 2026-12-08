# Schéma du modèle de données StudioFlow

Diagramme entité-relation (affiché automatiquement par GitHub).

```mermaid
erDiagram
    CATEGORY ||--o{ PRODUCT : "contient"
    CUSTOMER ||--o{ ORDERS : "réserve"
    USER ||--o{ ORDERS : "saisit"
    ORDERS ||--|{ ORDER_LINE : "contient"
    PRODUCT ||--o{ ORDER_LINE : "concerne"

    USER {
        int id PK
        text name
        text email UK
        text password_hash
        text role
        text created_at
        text deleted_at
    }
    CUSTOMER {
        int id PK
        text name
        text contact_name
        text email
        text phone
        text created_at
        text deleted_at
    }
    CATEGORY {
        int id PK
        text name UK
        text description
    }
    PRODUCT {
        int id PK
        int category_id FK
        text name
        text description
        int price
        text unit
        text deleted_at
    }
    ORDERS {
        int id PK
        int customer_id FK
        int user_id FK
        text session_date
        text status
        text created_at
        text deleted_at
    }
    ORDER_LINE {
        int id PK
        int order_id FK
        int product_id FK
        int quantity
        int unit_price
    }
```

- `ON DELETE RESTRICT` : customer → orders, category → product, product → order_line, user → orders.
- `ON DELETE CASCADE` : orders → order_line.
- Suppression logique (`deleted_at`) : user, customer, product, orders.
