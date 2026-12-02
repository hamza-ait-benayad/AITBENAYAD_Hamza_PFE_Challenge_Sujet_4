# Modèle de données du niveau 1

## Tables et relations

```mermaid
erDiagram
    WORK ||..o{ EDITION : publie
    EDITION ||..o{ COPY : possede
    BRANCH ||..o{ COPY : accueille
    WORK ||..o{ CONTRIBUTION : recoit
    CONTRIBUTOR ||..o{ CONTRIBUTION : signe
    SUBSCRIPTION_PLAN ||..o{ LIBRARY_MEMBER : regit
    COPY ||..o{ LOAN : concerne
    LIBRARY_MEMBER ||..o{ LOAN : emprunte
    WORK ||..o{ RESERVATION : concerne
    LIBRARY_MEMBER ||..o{ RESERVATION : demande
    BRANCH ||..o{ RESERVATION : "site de retrait"
    COPY ||..o{ TRANSFER : deplace
    BRANCH ||..o{ TRANSFER : "site de départ"
    BRANCH ||..o{ TRANSFER : "site de destination"

    BRANCH {
        int id PK
        varchar name
        varchar address
    }
    WORK {
        int id PK
        varchar title
        varchar format
        text summary "facultatif"
    }
    CONTRIBUTOR {
        int id PK
        varchar name
    }
    CONTRIBUTION {
        int id PK
        int work_id FK
        int contributor_id FK
        varchar role
    }
    EDITION {
        int id PK
        int work_id FK
        varchar publisher
        int publication_year
        varchar isbn UK "facultatif"
    }
    COPY {
        int id PK
        int edition_id FK
        int branch_id FK
        varchar barcode UK
        varchar condition_status
    }
    SUBSCRIPTION_PLAN {
        int id PK
        varchar name UK
        int loan_limit
        int loan_days
    }
    LIBRARY_MEMBER {
        int id PK
        int plan_id FK
        varchar full_name
        varchar email UK
        date joined_on
    }
    LOAN {
        int id PK
        int copy_id FK
        int member_id FK
        date borrowed_on
        date due_on
        date returned_on "facultative"
    }
    RESERVATION {
        int id PK
        int work_id FK
        int member_id FK
        int pickup_branch_id FK
        date requested_on
        varchar status
    }
    TRANSFER {
        int id PK
        int copy_id FK
        int origin_id FK
        int destination_id FK
        date sent_on
        date received_on "facultative"
    }
```

Chaque clé étrangère du diagramme est obligatoire. Une édition appartient à une œuvre, et une œuvre peut avoir zéro à plusieurs éditions. Doctrine déclare le lien du côté de la clé étrangère avec `ManyToOne`. Les requêtes du catalogue utilisent ces liens pour retrouver les éditions et les exemplaires.

- Une œuvre identifie le titre. Une édition porte les informations de publication et l’ISBN éventuel. Un exemplaire identifie une copie physique par son code-barres et son site de rattachement.
- Une contribution associe une personne à une œuvre et porte le rôle exercé. Une personne peut ainsi exercer plusieurs rôles ou contribuer à plusieurs œuvres.
- Une réservation vise l’œuvre et indique un site de retrait. Un prêt et un transfert portent chacun sur un exemplaire précis. Le prêt est en cours tant que sa date de retour est vide. Le transfert est en cours tant que sa date de réception est vide.

## Énumérations

Les propriétés suivantes sont des énumérations PHP adossées à des chaînes. Doctrine utilise `enumType` pour stocker leur valeur dans les colonnes MySQL existantes. Les formulaires HTML du back-office soumettent ces valeurs et affichent les libellés français définis dans chaque enum.

| Propriété Doctrine | Enum PHP | Cas, valeurs stockées et libellés |
| --- | --- | --- |
| `Work::$format` | `DocumentFormat` | `BOOK = 'book'` (Livre), `COMIC = 'comic'` (BD), `DVD = 'dvd'` (DVD) |
| `Copy::$conditionStatus` | `CopyCondition` | `GOOD = 'good'` (Bon), `DAMAGED = 'damaged'` (Abîmé), `LOST = 'lost'` (Perdu) |
| `Contribution::$role` | `ContributionRole` | `AUTHOR = 'author'` (Auteur), `TRANSLATOR = 'translator'` (Traducteur), `ILLUSTRATOR = 'illustrator'` (Illustrateur), `DIRECTOR = 'director'` (Réalisateur) |
| `Reservation::$status` | `ReservationStatus` | `PENDING = 'pending'` (En attente), `READY = 'ready'` (À retirer), `FULFILLED = 'fulfilled'` (Terminée), `CANCELLED = 'cancelled'` (Annulée), `EXPIRED = 'expired'` (Expirée) |

La migration `Version20261202100000` convertit les anciens libellés en valeurs stockées. Elle s’arrête si une valeur existante ne correspond à aucun cas connu. Le retour à la version précédente est bloqué si une réservation est expirée, car l’ancien formulaire ne proposait aucun statut équivalent.

Pour mettre à niveau une base existante, exécuter `php bin/console doctrine:migrations:migrate`, puis `php bin/console cache:clear` dans l’environnement qui sert l’application afin de recharger les métadonnées Doctrine.
