# Makan Mana? – Entity Relationship Diagram (ERD)

Source of truth: [`database/migrations/001_schema.sql`](../database/migrations/001_schema.sql)
(lookup rows in `002_reference_data.sql`). Every table, column and key below uses the **real names**
from that file. If the schema changes, update this file too.

- 14 tables + 1 view (`food_spot_ratings`)
- `schema_migrations` (created by `database/migrate.php`) is technical bookkeeping only and is left
  out of the ERD (see the data dictionary).

| Owner | Module | Tables |
|-------|--------|--------|
| A – Jasper  | A1 User Profile, A2 Friend Group | `users`, `user_dietary`, `friend_groups`, `group_members` |
| B – Charles | B1 Food Spot, B2 Signature Dish  | `cuisines`, `food_spots`, `food_spot_dietary`, `opening_hours`, `signature_dishes` |
| C – Siaw    | C1 Swipe Session, C2 Visit Review | `swipe_sessions`, `session_participants`, `swipes`, `visit_reviews`, view `food_spot_ratings` |
| Shared      | lookup | `dietary_options` |

---

## 1. Overview – tables grouped by module

Mermaid's `erDiagram` cannot draw boxes around groups, so this overview uses a flowchart.
Each arrow goes **from the parent (one) to the child (many)** and is labelled with the FK column.
Dashed arrows are optional (nullable) foreign keys.

```mermaid
flowchart LR
    subgraph SH["Shared lookup"]
        dietary_options
    end

    subgraph A["Module A – Jasper (Profile + Group)"]
        users
        user_dietary
        friend_groups
        group_members
    end

    subgraph B["Module B – Charles (Food Spot + Dish)"]
        cuisines
        food_spots
        food_spot_dietary
        opening_hours
        signature_dishes
    end

    subgraph C["Module C – Siaw (Session + Review)"]
        swipe_sessions
        session_participants
        swipes
        visit_reviews
        food_spot_ratings{{"food_spot_ratings (VIEW)"}}
    end

    %% Module A
    users -->|user_id| user_dietary
    dietary_options -->|dietary_id| user_dietary
    users -->|owner_id| friend_groups
    friend_groups -->|group_id| group_members
    users -->|user_id| group_members

    %% Module B
    cuisines -->|cuisine_id| food_spots
    users -.->|created_by| food_spots
    food_spots -->|spot_id| food_spot_dietary
    dietary_options -->|dietary_id| food_spot_dietary
    food_spots -->|spot_id| opening_hours
    food_spots -->|spot_id| signature_dishes

    %% Module C
    friend_groups -->|group_id| swipe_sessions
    users -.->|created_by| swipe_sessions
    cuisines -.->|filter_cuisine_id| swipe_sessions
    food_spots -.->|matched_spot_id| swipe_sessions
    swipe_sessions -->|session_id| session_participants
    users -->|user_id| session_participants
    session_participants -->|"(session_id, user_id)"| swipes
    food_spots -->|spot_id| swipes
    users -->|user_id| visit_reviews
    food_spots -->|spot_id| visit_reviews
    swipe_sessions -.->|"(session_id, spot_id) → (session_id, matched_spot_id)"| visit_reviews
    visit_reviews -. "AVG(rating) per spot_id" .-> food_spot_ratings
```

---

## 2. Full ERD (all columns)

Notation (crow's foot): `||` exactly one, `|o` zero or one, `o{` zero or many.
Solid line `--` = identifying (the FK is part of the child's PK): only `user_dietary`, `group_members`,
`food_spot_dietary`, `opening_hours` and `session_participants`. Dashed line `..` = non-identifying
(the child has its own PK, e.g. `swipes.swipe_id`, `visit_reviews.review_id`), plus the derived view.
Keys: **PK** primary key, **FK** foreign key, **UK** unique / candidate key.
Types are PostgreSQL types; `numeric(9,6)` and `numeric(6,2)` are written without the scale
because Mermaid does not allow commas in a type – see the data dictionary for exact sizes.

```mermaid
erDiagram
    %% ===================== Shared lookup =====================
    dietary_options {
        smallint dietary_id PK
        varchar(30) code UK "e.g. no_beef"
        varchar(40) label UK "e.g. No beef"
        smallint sort_order "default 0"
    }

    %% ===================== Module A: User Profile =====================
    users {
        integer user_id PK "identity"
        varchar(80) full_name
        varchar(120) email UK "unique on LOWER(email)"
        varchar(255) password_hash "bcrypt"
        varchar(10) role "user | admin"
        varchar(255) avatar_path "nullable"
        varchar(160) bio "nullable"
        timestamptz created_at
        timestamptz updated_at "trigger"
    }
    user_dietary {
        integer user_id PK, FK
        smallint dietary_id PK, FK
    }

    %% ===================== Module A: Friend Group =====================
    friend_groups {
        integer group_id PK "identity"
        varchar(60) group_name
        char(6) invite_code UK "A-Z 0-9"
        integer owner_id FK
        timestamptz created_at
        timestamptz updated_at "trigger"
    }
    group_members {
        integer group_id PK, FK
        integer user_id PK, FK
        timestamptz joined_at
    }

    %% ===================== Module B: Food Spot =====================
    cuisines {
        smallint cuisine_id PK "identity"
        varchar(40) name UK
    }
    food_spots {
        integer spot_id PK "identity"
        varchar(100) name
        smallint cuisine_id FK
        smallint price_range "1-3"
        varchar(20) halal_status "halal_certified | muslim_friendly | non_halal"
        varchar(200) address
        numeric latitude "numeric(9,6)"
        numeric longitude "numeric(9,6)"
        varchar(255) photo_path "nullable"
        varchar(300) description "nullable"
        boolean is_active "default TRUE"
        integer created_by FK "nullable"
        timestamptz created_at
        timestamptz updated_at "trigger"
    }
    food_spot_dietary {
        integer spot_id PK, FK
        smallint dietary_id PK, FK
    }
    opening_hours {
        integer spot_id PK, FK
        smallint day_of_week PK "0=Sun..6=Sat"
        time open_time
        time close_time
    }

    %% ===================== Module B: Signature Dish =====================
    signature_dishes {
        integer dish_id PK "identity"
        integer spot_id FK "UK with dish_name"
        varchar(80) dish_name "UK with spot_id"
        numeric price "numeric(6,2) RM"
        varchar(255) photo_path "nullable"
        varchar(200) description "nullable"
        timestamptz created_at
        timestamptz updated_at "trigger"
    }

    %% ===================== Module C: Swipe Session =====================
    swipe_sessions {
        integer session_id PK "identity"
        integer group_id FK
        integer created_by FK "nullable"
        varchar(60) title
        varchar(10) status "lobby | swiping | matched | no_match | cancelled"
        smallint filter_max_price "nullable 1-3"
        smallint filter_cuisine_id FK "nullable"
        boolean filter_halal_only "default FALSE"
        boolean filter_open_now "default FALSE"
        integer matched_spot_id FK "nullable"
        timestamptz matched_at "nullable"
        timestamptz created_at
        timestamptz updated_at "trigger"
    }
    session_participants {
        integer session_id PK, FK
        integer user_id PK, FK
        varchar(10) status "choosing | ready | done"
        timestamptz joined_at
        timestamptz ready_at "nullable"
    }
    swipes {
        bigint swipe_id PK "identity"
        integer session_id FK "UK with user_id, spot_id"
        integer user_id FK "UK with session_id, spot_id"
        integer spot_id FK
        varchar(5) direction "left | right"
        timestamptz swiped_at
    }

    %% ===================== Module C: Visit Review =====================
    visit_reviews {
        integer review_id PK "identity"
        integer user_id FK "UK with session_id"
        integer spot_id FK
        integer session_id FK "nullable"
        smallint rating "1-5"
        varchar(500) comment "nullable"
        date visited_on "default CURRENT_DATE"
        timestamptz created_at
        timestamptz updated_at "trigger"
    }
    food_spot_ratings {
        integer spot_id "VIEW - from visit_reviews"
        numeric avg_rating "ROUND(AVG(rating),1)"
        bigint review_count "COUNT(*)"
    }

    %% ===================== Relationships =====================
    %% Module A
    users            ||--o{ user_dietary         : "has needs"
    dietary_options  ||--o{ user_dietary         : "chosen by"
    users            ||..o{ friend_groups        : "owns (owner_id)"
    friend_groups    ||--o{ group_members        : "has"
    users            ||--o{ group_members        : "member of"

    %% Module B
    cuisines         ||..o{ food_spots           : "categorises"
    users            |o..o{ food_spots           : "created_by"
    food_spots       ||--o{ food_spot_dietary    : "tagged with"
    dietary_options  ||--o{ food_spot_dietary    : "tag of"
    food_spots       ||--o{ opening_hours        : "opens on"
    food_spots       ||..o{ signature_dishes     : "serves"

    %% Module C
    friend_groups    ||..o{ swipe_sessions       : "runs"
    users            |o..o{ swipe_sessions       : "created_by"
    cuisines         |o..o{ swipe_sessions       : "filter_cuisine_id"
    food_spots       |o..o{ swipe_sessions       : "matched_spot_id"
    swipe_sessions   ||--o{ session_participants : "has"
    users            ||--o{ session_participants : "joins"
    session_participants ||..o{ swipes           : "makes"
    food_spots       ||..o{ swipes               : "swiped in"
    users            ||..o{ visit_reviews        : "writes"
    food_spots       ||..o{ visit_reviews        : "reviewed in"
    swipe_sessions   |o..o{ visit_reviews        : "review of match"
    food_spots       ||..o| food_spot_ratings    : "average (view)"
```

---

## 3. Relationship list

| # | Parent (1) | Child (many) | FK column(s) in child | Cardinality | Optional? | ON DELETE of parent | Module link |
|---|-----------|--------------|------------------------|-------------|-----------|---------------------|-------------|
| R1 | `users` | `user_dietary` | `user_id` | 1 : 0..N | no | CASCADE | A1 |
| R2 | `dietary_options` | `user_dietary` | `dietary_id` | 1 : 0..N | no | NO ACTION (blocked) | shared → A1 |
| R3 | `users` | `friend_groups` | `owner_id` | 1 : 0..N | no | CASCADE | A1 → A2 |
| R4 | `friend_groups` | `group_members` | `group_id` | 1 : 0..N | no | CASCADE | A2 |
| R5 | `users` | `group_members` | `user_id` | 1 : 0..N | no | CASCADE | A1 → A2 |
| R6 | `cuisines` | `food_spots` | `cuisine_id` | 1 : 0..N | no | NO ACTION (blocked) | B1 |
| R7 | `users` | `food_spots` | `created_by` | 0..1 : 0..N | yes | SET NULL | A1 → B1 |
| R8 | `food_spots` | `food_spot_dietary` | `spot_id` | 1 : 0..N | no | CASCADE | B1 |
| R9 | `dietary_options` | `food_spot_dietary` | `dietary_id` | 1 : 0..N | no | NO ACTION (blocked) | shared → B1 |
| R10 | `food_spots` | `opening_hours` | `spot_id` | 1 : 0..7 | no | CASCADE | B1 |
| R11 | `food_spots` | `signature_dishes` | `spot_id` | 1 : 0..N | no | CASCADE | B1 → B2 |
| R12 | `friend_groups` | `swipe_sessions` | `group_id` | 1 : 0..N | no | CASCADE | A2 → C1 |
| R13 | `users` | `swipe_sessions` | `created_by` | 0..1 : 0..N | yes | SET NULL | A1 → C1 |
| R14 | `cuisines` | `swipe_sessions` | `filter_cuisine_id` | 0..1 : 0..N | yes | NO ACTION (blocked) | B1 → C1 |
| R15 | `food_spots` | `swipe_sessions` | `matched_spot_id` | 0..1 : 0..N | yes | SET NULL | B1 → C1 (the Match) |
| R16 | `swipe_sessions` | `session_participants` | `session_id` | 1 : 0..N | no | CASCADE | C1 |
| R17 | `users` | `session_participants` | `user_id` | 1 : 0..N | no | CASCADE | A1 → C1 |
| R18 | `session_participants` | `swipes` | `(session_id, user_id)` | 1 : 0..N | no | CASCADE | C1 |
| R19 | `food_spots` | `swipes` | `spot_id` | 1 : 0..N | no | CASCADE | B1 → C1 |
| R20 | `users` | `visit_reviews` | `user_id` | 1 : 0..N | no | CASCADE | A1 → C2 |
| R21 | `food_spots` | `visit_reviews` | `spot_id` | 1 : 0..N | no | CASCADE | B1 → C2 |
| R22 | `swipe_sessions` | `visit_reviews` | `(session_id, spot_id)` → `(session_id, matched_spot_id)` | 0..1 : 0..N | yes (`session_id` NULL) | SET NULL (`session_id` only) | C1 → C2 |
| V1 | `visit_reviews` | view `food_spot_ratings` | grouped by `spot_id` | derived | – | – (calculated on every query) | C2 → B1 |

"NO ACTION (blocked)" = PostgreSQL's default: you cannot delete a cuisine or dietary option that is
still used. Lookups are never deleted by the app.

### Many-to-many relationships resolved by junction tables

| M : N | Junction (bridge) table | Extra attributes |
|-------|-------------------------|------------------|
| users ⟷ dietary_options | `user_dietary` | – |
| food_spots ⟷ dietary_options | `food_spot_dietary` | – |
| users ⟷ friend_groups | `group_members` | `joined_at` |
| users ⟷ swipe_sessions | `session_participants` | `status`, `joined_at`, `ready_at` |
| session_participants ⟷ food_spots | `swipes` | `direction`, `swiped_at` |

### Business rules enforced by keys (worth explaining in the presentation)

1. **Only participants can swipe** – R18 is a composite FK `swipes (session_id, user_id)` →
   `session_participants`, so a user who is not in the session cannot insert a swipe.
2. **One swipe per person per card** – `UNIQUE (session_id, user_id, spot_id)` on `swipes`.
3. **A review linked to a session must be about that session's match** – R22 is a composite FK
   `visit_reviews (session_id, spot_id)` → `swipe_sessions (session_id, matched_spot_id)`.
   `swipe_sessions` has `UNIQUE (session_id, matched_spot_id)` only so this FK has a target.
   When `session_id` is NULL the FK is not checked (PostgreSQL `MATCH SIMPLE`), so a "walk-in"
   review without a session is allowed. Deleting the session clears only `session_id`
   (`ON DELETE SET NULL (session_id)`, PostgreSQL 15+) – the review and its rating stay.
4. **One review per person per session** – `UNIQUE (user_id, session_id)` on `visit_reviews`
   (several NULL sessions are allowed, because NULLs are never equal in a UNIQUE constraint).
5. **One opening-hours row per spot per weekday** – PK `(spot_id, day_of_week)`.
6. **No duplicate dish names in one spot** – `UNIQUE (spot_id, dish_name)`.
7. **Case-insensitive unique email** – unique index on `LOWER(email)`.
8. **Deleting a group** cascades to its `group_members`, `swipe_sessions`, and through them to
   `session_participants` and `swipes`.
