# StudioFlow — modèle métier cible (brouillon)

Ce document prépare l'évolution demandée. **Il ne modifie pas la base SQLite.**
Les prix, les listes d'instruments et les réservations déjà enregistrées ne sont
pas remplacés par des valeurs inventées.

## Entités et relations proposées

```mermaid
erDiagram
    USER o|--o| CUSTOMER : "compte client facultatif"
    CUSTOMER ||--o{ ORDERS : "effectue"
    USER o|--o{ ORDERS : "compte client ou équipe à l'origine"
    BUILDING ||--|{ ROOM : "contient"
    ROOM ||--o{ ROOM_EQUIPMENT : "dispose de"
    EQUIPMENT ||--o{ ROOM_EQUIPMENT : "est affecté à"
    BUILDING ||--o{ BUILDING_RATE : "tarif par défaut"
    ROOM ||--o{ ROOM_RATE : "tarif particulier éventuel"
    CATEGORY ||--o{ SERVICE : "classe"
    SERVICE ||--o{ SERVICE_RATE : "tarif configurable"
    BUILDING_FEATURE ||--o{ BUILDING_FEATURE_LINK : "caractérise"
    BUILDING ||--o{ BUILDING_FEATURE_LINK : "possède"
    ROOM ||--o{ ORDERS : "est réservée dans"
    ORDERS ||--o{ ORDER_LINE : "lignes de l'historique existant"
    ORDERS ||--o{ ORDER_SERVICE : "ajoute des prestations"
    SERVICE ||--o{ ORDER_SERVICE : "est sélectionnée"
    ORDERS ||--o{ ORDER_EQUIPMENT : "sélectionne des instruments"
    EQUIPMENT ||--o{ ORDER_EQUIPMENT : "est sélectionné"
    ROOM ||--o{ AVAILABILITY_BLOCK : "peut être indisponible"
    ORDERS ||--o{ RESERVATION_PROPOSAL : "reçoit une proposition"
    RESERVATION_PROPOSAL ||--o{ PROPOSAL_LINE : "propose des prestations"
    SERVICE ||--o{ PROPOSAL_LINE : "est proposé"
    RESERVATION_PROPOSAL ||--o{ PROPOSAL_EQUIPMENT : "propose des instruments"
    EQUIPMENT ||--o{ PROPOSAL_EQUIPMENT : "est proposé"

    USER {
        int id PK
        text email UK
        text password_hash
        text role
    }
    CUSTOMER {
        int id PK
        int user_id FK "nullable unique"
        text name
        text contact_name
        text email
        text phone
    }
    BUILDING {
        int id PK
        text code UK
        text name
        text description
    }
    BUILDING_FEATURE {
        int id PK
        text code UK
        text label
    }
    BUILDING_FEATURE_LINK {
        int building_id PK, FK
        int feature_id PK, FK
    }
    BUILDING_RATE {
        int id PK
        int building_id FK
        text duration_unit
        int price
        text valid_from
        text valid_to
    }
    ROOM_RATE {
        int id PK
        int room_id FK
        text duration_unit
        int price
        text valid_from
        text valid_to
    }
    CATEGORY {
        int id PK
        text name UK
    }
    SERVICE {
        int id PK
        int category_id FK
        text name
        text description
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
    ORDER_SERVICE {
        int order_id PK, FK
        int service_id PK, FK
        int service_rate_id FK
        int quantity
        text unit
        int unit_price
        int total_price
    }
    ROOM {
        int id PK
        int building_id FK
        text code
        text name
    }
    EQUIPMENT {
        int id PK
        text name
        text description
    }
    ROOM_EQUIPMENT {
        int room_id PK, FK
        int equipment_id PK, FK
        int quantity
    }
    ORDERS {
        int id PK
        int customer_id FK
        int room_id FK "nullable pour ancien historique"
        int user_id FK "compte à l'origine de la réservation"
        text starts_at "nullable pour ancien historique"
        text ends_at "nullable pour ancien historique"
        text origin
        text status
        int building_rate_id FK "nullable si tarif salle prioritaire"
        int room_rate_id FK "nullable si tarif bâtiment par défaut"
        int price_per_hour "copie du tarif appliqué"
        int total_amount "copie du total au moment de la demande"
    }
    ORDER_LINE {
        int id PK
        int order_id FK
        int product_id FK "lignes historiques existantes"
        int quantity
        int unit_price
    }
    ORDER_EQUIPMENT {
        int order_id PK, FK
        int equipment_id PK, FK
        int quantity
    }
    AVAILABILITY_BLOCK {
        int id PK
        int room_id FK
        text starts_at
        text ends_at
        text reason
    }
    RESERVATION_PROPOSAL {
        int id PK
        int order_id FK
        int proposed_by_user_id FK
        int proposed_room_id FK
        text proposed_starts_at
        text proposed_ends_at
        text status "en_attente, acceptee, refusee"
        text response_at
    }
    PROPOSAL_LINE {
        int proposal_id PK, FK
        int service_id PK, FK
        int quantity
        int unit_price
    }
    PROPOSAL_EQUIPMENT {
        int proposal_id PK, FK
        int equipment_id PK, FK
        int quantity
    }
```

## Règles métier à appliquer

- Les rôles conservés sont `utilisateur` (client), `gestionnaire` et `administrateur`.
- Un compte client peut être lié à une fiche `customer`. Une fiche créée par un
  gestionnaire pour un appel ou une visite peut exister sans compte.
- Un gestionnaire peut gérer les réservations, mais ne peut pas gérer les fiches
  clients, les salles, les prestations ou les tarifs.
- Un administrateur configure les bâtiments, salles, équipements, prestations
  et tarifs. Aucun prix n'est présélectionné tant qu'il n'a pas été configuré.
- Chaque réservation nouvelle doit avoir une salle, une heure de début, une
  durée en nombre entier d'heures (au moins 1), une heure de fin calculée, une
  origine (`en_ligne`, `presentiel` ou `telephone`) et un client.
- Les nouveaux statuts de réservation distinguent attente, confirmation, refus,
  fin et annulation. Une réponse à une proposition (`acceptee` ou `refusee`)
  reste un statut de proposition, pas un statut de réservation.
- Une même salle ne peut pas avoir deux réservations dont les périodes se
  chevauchent. Cette vérification se fera côté serveur dans une transaction.
- Une salle peut proposer plusieurs instruments. La réservation enregistre
  seulement les instruments choisis par le client ; les autres restent
  disponibles dans cette salle. Le serveur vérifie que chaque instrument
  sélectionné appartient bien à la salle réservée.
- Les prestations supplémentaires restent séparées de la salle et sont
  enregistrées dans les lignes de réservation avec leur prix au moment de la
  réservation.
- Le tarif d'une salle remplace le tarif par défaut de son bâtiment pendant sa
  période de validité. Le prix horaire et le total calculé sont copiés dans la
  réservation afin qu'une modification ultérieure du tarif ne change pas son
  historique.
- Une proposition de modification conserve ses propres salle, période et
  prestations et instruments. Elle ne change la réservation initiale que si le
  client l'accepte.
- Une réservation passée, refusée ou annulée reste dans l'historique.

## Bâtiments prévus

Les caractéristiques et nombres de salles ci-dessous viennent du nouveau
brief. Ils décrivent les bâtiments, pas des tarifs :

| Bâtiment | Salles | Sonorisation | Instruments | Technicien d'enregistrement | Confort |
|---|---:|---|---|---|---|
| A — essentiel | 8 | Non | Non | Non | Basique |
| B — sonorisé | 8 | Oui | Non | Non | Standard |
| C — équipé | 5 | Oui | Oui | Oui | Standard |
| D — premium | 3 | Oui | Oui | Oui | Supérieur |

Les listes détaillées d'instruments restent à fournir ou à configurer. Les
tarifs restent vides tant que l'administrateur ne les a pas définis.

## Compatibilité avec les données actuelles

La base actuelle contient `user`, `customer`, `category`, `product`, `orders`
et `order_line`. Au moment de l'inspection, elle contenait 5 comptes, 9 clients,
8 produits et 9 réservations ; `PRAGMA foreign_key_check` ne remontait aucune
violation.

Les réservations actuelles n'ont ni salle précise, ni heure, ni origine. Ces
champs resteront vides pour les anciennes lignes ; elles ne seront pas
reconstruites en devinant. Les anciennes lignes `order_line` et leurs prix
resteront associées aux anciens produits. La migration ajoutera une référence
`service_id` pour les nouvelles prestations et gardera l'ancien identifiant
produit uniquement sur les lignes historiques. Chaque nouvelle ligne devra
indiquer une seule de ces deux références.

La migration devra être additive ou copier les anciennes lignes avant toute
reconstruction SQLite. Elle devra être précédée d'une sauvegarde vérifiable.
Le script `bin/init_db.php` recrée la base et les données de démonstration,
puis applique les migrations. Ne pas l'utiliser sur une base contenant des
données à conserver.

## Décisions à confirmer avant la migration

1. Les comptes `utilisateur` déjà présents (dont les comptes de démonstration)
   sont-ils des clients, ou faut-il les désactiver comme anciens comptes du
   personnel ? Ils ne seront pas reclassés automatiquement.
2. Les instruments sont-ils toujours attachés à une salle, ou certains peuvent-
   ils être déplacés et partagés entre salles ? Ce brouillon part du principe
   qu'ils sont affectés à une salle.
3. Les noms et quantités d'instruments par salle et les tarifs réels restent à
   fournir ou à configurer par l'administrateur ; ils ne sont pas devinés ici.
