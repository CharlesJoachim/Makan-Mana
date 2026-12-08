# Makan Mana? – Module Integration & Data Flow Diagrams

How the 6 modules share data, using the real tables from
[`database/migrations/001_schema.sql`](../database/migrations/001_schema.sql).
See also [`ERD.md`](ERD.md) (diagram) and [`data-dictionary.md`](data-dictionary.md) (columns).

| Module | Owner | Folder | Own tables | Unique feature |
|--------|-------|--------|------------|----------------|
| A1 User Profile | Jasper | `profile/` (+ shared `auth/`) | `users`, `user_dietary` | – |
| A2 Friend Group | Jasper | `group/` | `friend_groups`, `group_members` | QR / link invite |
| B1 Food Spot | Charles | `foodspot/` (+ `wheel/`) | `food_spots`, `cuisines`, `food_spot_dietary`, `opening_hours` | Spin the Wheel + map |
| B2 Signature Dish | Charles | `dish/` | `signature_dishes` | – |
| C1 Swipe Session | Siaw | `session/` | `swipe_sessions`, `session_participants`, `swipes` | Match engine (AJAX polling every 2 s) |
| C2 Visit Review | Siaw | `review/` | `visit_reviews` (+ view `food_spot_ratings`) | – |
| Shared lookup | – | migration 002 | `dietary_options` | – |

---

## 1. The integration chain

One full "where shall we eat?" round passes data through **all six modules**:

```mermaid
flowchart LR
    A1["A1 User Profile<br/>users, user_dietary"]
    A2["A2 Friend Group<br/>friend_groups, group_members"]
    C1["C1 Swipe Session<br/>swipe_sessions, session_participants, swipes"]
    B1["B1 Food Spot<br/>food_spots, opening_hours, food_spot_dietary"]
    B2["B2 Signature Dish<br/>signature_dishes"]
    M(["It's a Match!<br/>swipe_sessions.matched_spot_id"])
    C2["C2 Visit Review<br/>visit_reviews"]
    R[["food_spot_ratings (view)"]]

    A1 -->|"1 user_id + dietary needs"| A2
    A2 -->|"2 group_id + members"| C1
    B1 -->|"3 deck of spots (filters + dietary)"| C1
    B2 -->|"4 top dishes on each card"| C1
    C1 -->|"5 everyone swiped right"| M
    M -->|"6 session_id + matched spot"| C2
    C2 -->|"7 ratings"| R
    R -->|"8 avg_rating, review_count on cards"| B1
```

| Step | What happens | Page (shared URL contract) | Data written | Data read from other modules |
|------|--------------|-----------------------------|--------------|------------------------------|
| 1 | User registers / edits profile and ticks dietary chips | `auth/register.php`, `profile/edit.php` | `users`, `user_dietary` | `dietary_options` (lookup) |
| 2 | User creates a group or joins with invite code / QR | `group/create.php`, `group/invite.php?id=`, `group/join.php?code=` | `friend_groups`, `group_members` | `users` (A1) |
| 3 | A member starts a session with filters; every group member becomes a participant | `session/create.php?group_id=` | `swipe_sessions`, `session_participants` | `group_members` (A2), `cuisines` (B1) |
| 4 | Lobby: members tick their own dietary chips (saved to their profile), see each other's needs and press "I'm ready" | `session/lobby.php?id=` | `user_dietary` (own rows only: delete + re-insert the ticked chips), `session_participants.status`, `ready_at` | `users`, `user_dietary`, `dietary_options` (A1) |
| 5 | Members swipe the deck of food spot cards (photo, price, halal, top dishes, rating) | `session/swipe.php?id=` | `swipes` | `food_spots`, `opening_hours`, `food_spot_dietary` (B1), `signature_dishes` (B2), `food_spot_ratings` (C2) |
| 6 | Match engine: right swipes on a spot = number of participants → match; every phone polls every 2 s | `session/match.php?id=` | `swipe_sessions.status = 'matched'`, `matched_spot_id`, `matched_at` | `food_spots`, `signature_dishes` (B) for the Match screen |
| 7 | After eating, members review the matched place | `review/create.php?spot_id=&session_id=`, `review/edit.php?id=` | `visit_reviews` | `swipe_sessions.matched_spot_id` (C1), `food_spots` (B1) |
| 8 | Food spot list/detail shows the average rating | `foodspot/index.php`, `foodspot/view.php?id=` | – | `food_spot_ratings` (C2) |

Side paths that also share data:

- **Spin the Wheel** `wheel/index.php?session_id=` (B1): reads the session's filters
  (`swipe_sessions.filter_*`, C1) and draws the matching active `food_spots`. A quick alternative
  when the group cannot agree.
- **Map** `foodspot/map.php` (B1): `food_spots.latitude/longitude` as Leaflet markers; can be linked
  from the Match screen to show where to go.
- **Admin** (`is_admin()` / `require_admin()` in `includes/auth.php`, based on `users.role` from A1)
  is the only role allowed to create/edit/delete food spots and dishes.

---

## 2. Who reads / writes which table (CRUD matrix)

C = create, R = read, U = update, D = delete. **Bold** = the table belongs to that module.

| Table ↓ / Module → | A1 Profile | A2 Group | B1 Food Spot | B2 Dish | C1 Session | C2 Review |
|--------------------|-----------|----------|--------------|---------|------------|-----------|
| `users` | **CRUD** | R | R (`created_by`, admin role) | R (admin role) | R | R (author name) |
| `user_dietary` | **CRUD** | R (lobby chips) | – | – | CRD (own rows, lobby chips) + R (deck filter) | – |
| `dietary_options` | R | R | R | – | R | – |
| `friend_groups` | D (cascade) | **CRUD** | – | – | R | – |
| `group_members` | D (cascade) | **CRUD** | – | – | R (who joins a session) | – |
| `cuisines` | – | – | **R** (lookup) | – | R (filter) | – |
| `food_spots` | – | – | **CRUD** | R | R (deck, match) | R |
| `food_spot_dietary` | – | – | **CRUD** | – | R (deck filter) | – |
| `opening_hours` | – | – | **CRUD** | – | R (open-now filter) | – |
| `signature_dishes` | – | – | R (spot page) | **CRUD** | R (cards, Match screen) | – |
| `swipe_sessions` | – | D (cascade) | R (wheel filters) | – | **CRUD** | R (matched spot) |
| `session_participants` | D (cascade) | D (cascade) | – | – | **CRUD** | R (who may review) |
| `swipes` | D (cascade) | D (cascade) | D (cascade) | – | **CRD** (a swipe is never edited) | – |
| `visit_reviews` | D (cascade) | – | R / D (cascade) | – | – | **CRUD** |
| `food_spot_ratings` (view) | – | – | R | – | R (cards) | **R** |

"D (cascade)" = the module never deletes these rows directly, but deleting its own row removes them
through `ON DELETE CASCADE` (e.g. deleting a user removes their memberships, participants, swipes
and reviews; deleting a group removes its sessions).

---

## 3. Cross-module rules each owner must respect

| Rule | Enforced by | Affects |
|------|-------------|---------|
| Only group members can open a group, its sessions and lobby | app check `SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?` | A2, C1 |
| Only participants can swipe | composite FK `swipes (session_id, user_id) → session_participants` | C1 |
| A session-linked review must be for that session's matched spot | composite FK `visit_reviews (session_id, spot_id) → swipe_sessions (session_id, matched_spot_id)` | C1, C2 |
| One review per user per session | `UNIQUE (user_id, session_id)` (SQLSTATE `23505`) | C2 |
| Halal need → only `halal_certified` / `muslim_friendly` spots; other needs → spot must have the tag in `food_spot_dietary` (No pork is also met by any halal / muslim-friendly spot) | deck query in C1 | A1, B1, C1 |
| Hidden spots (`is_active = FALSE`) never appear in deck, map or wheel | `WHERE f.is_active` in queries | B1, C1 |
| Only admins manage food spots and dishes | `require_admin()` (reads `users.role`) | A1, B1, B2 |
| Average rating is never stored | view `food_spot_ratings` | B1, C2 |
| Deletes/updates are POST with CSRF, ids validated, ownership/role checked | `verify_csrf()`, `includes/auth.php` | all |

---

## 4. DFD notation used below (draft)

Mermaid has no real DFD symbols, so these shapes are used:

| Symbol | Mermaid shape | Meaning |
|--------|---------------|---------|
| Rectangle `[ ]` | external entity | person or outside system |
| Rounded `( )` | process | numbered 0, 1.0, 2.0 … |
| Open-ended `[/ /]` *(shown as parallelogram)* | data store | `D1 …` = one or more tables |
| Arrow with label | data flow | |

These are **drafts** – redraw them in the official notation (Gane & Sarson or Yourdon/DeMarco)
for the report if the lecturer requires it. Keep the process numbers and data store names.

---

## 5. Context-level DFD (context diagram)

The whole system is one process. External entities:

- **Member** – a logged-in normal user (`users.role = 'user'`).
- **Admin** – `users.role = 'admin'`; manages food spots and dishes (an admin can also use the app as a member).
- **Map tile service** – OpenStreetMap tiles loaded by Leaflet in the browser for `foodspot/map.php`.

```mermaid
flowchart LR
    M["Member"]
    AD["Admin"]
    OSM["Map tile service<br/>(OpenStreetMap)"]
    S(("0<br/>Makan Mana?<br/>system"))

    M -->|"registration & login details,<br/>profile & dietary needs"| S
    M -->|"group name, invite code,<br/>member removal"| S
    M -->|"session title & filters,<br/>ready status, swipes"| S
    M -->|"rating, comment, visit date"| S
    S -->|"profile, groups, invite link & QR"| M
    S -->|"lobby status, swipe deck,<br/>'It's a Match!' result"| M
    S -->|"food spot details, dishes,<br/>average ratings, wheel result, map"| M

    AD -->|"food spot details, opening hours,<br/>dietary tags, photos"| S
    AD -->|"signature dish details"| S
    S -->|"food spot & dish lists,<br/>validation messages"| AD

    S -->|"map tile requests (lat/lng area)"| OSM
    OSM -->|"map tiles"| S
```

---

## 6. Level-0 DFD (one process per module)

Data stores (each = one or more tables):

| Store | Tables |
|-------|--------|
| D1 Users | `users`, `user_dietary` |
| D2 Dietary options | `dietary_options` |
| D3 Groups | `friend_groups`, `group_members` |
| D4 Food spots | `food_spots`, `cuisines`, `food_spot_dietary`, `opening_hours` |
| D5 Dishes | `signature_dishes` |
| D6 Sessions | `swipe_sessions`, `session_participants`, `swipes` |
| D7 Reviews | `visit_reviews` (+ view `food_spot_ratings`) |

```mermaid
flowchart TB
    %% External entities
    M["Member"]
    AD["Admin"]
    OSM["Map tile service<br/>(OpenStreetMap)"]

    %% Processes (one per module)
    P1("1.0<br/>Manage profile<br/>(A1, incl. login)")
    P2("2.0<br/>Manage friend groups<br/>(A2, QR invite)")
    P3("3.0<br/>Manage food spots<br/>(B1, wheel, map)")
    P4("4.0<br/>Manage signature dishes<br/>(B2)")
    P5("5.0<br/>Run swipe session<br/>& match engine (C1)")
    P6("6.0<br/>Manage visit reviews<br/>(C2)")

    %% Data stores
    D1[/"D1 Users"/]
    D2[/"D2 Dietary options"/]
    D3[/"D3 Groups"/]
    D4[/"D4 Food spots"/]
    D5[/"D5 Dishes"/]
    D6[/"D6 Sessions"/]
    D7[/"D7 Reviews"/]

    %% 1.0 Manage profile
    M -->|"registration, login, profile edits,<br/>dietary choices"| P1
    P1 -->|"profile details"| M
    P1 -->|"new / updated user,<br/>dietary needs"| D1
    D1 -->|"user record, password hash"| P1
    D2 -->|"dietary option list"| P1

    %% 2.0 Manage friend groups
    M -->|"group name, invite code,<br/>leave / remove member"| P2
    P2 -->|"group list, members,<br/>invite link & QR"| M
    P2 -->|"group, membership"| D3
    D3 -->|"group & members"| P2
    D1 -->|"member names, dietary needs"| P2

    %% 3.0 Manage food spots
    AD -->|"spot details, hours, tags, photo"| P3
    P3 -->|"spot list / details"| AD
    M -->|"search, filter, spin request"| P3
    P3 -->|"spot details, map, wheel result"| M
    P3 -->|"new / updated spot"| D4
    D4 -->|"spot records"| P3
    D2 -->|"dietary tag list"| P3
    D5 -->|"dishes of a spot"| P3
    D6 -->|"session filters (wheel)"| P3
    D7 -->|"average rating"| P3
    P3 -->|"tile requests"| OSM
    OSM -->|"map tiles"| P3

    %% 4.0 Manage signature dishes
    AD -->|"dish details, photo"| P4
    P4 -->|"dish list"| AD
    P4 -->|"new / updated dish"| D5
    D5 -->|"dish records"| P4
    D4 -->|"spot name"| P4

    %% 5.0 Run swipe session & match engine
    M -->|"session title & filters, dietary chips,<br/>I'm ready, swipe left/right"| P5
    P5 -->|"lobby status, deck,<br/>It's a Match! (poll every 2 s)"| M
    D3 -->|"group members"| P5
    D1 -->|"participants' dietary needs"| P5
    P5 -->|"my dietary needs (lobby chips)"| D1
    D4 -->|"spots passing filters"| P5
    D5 -->|"top dishes for cards"| P5
    P5 -->|"session, participants,<br/>swipes, matched spot"| D6
    D6 -->|"swipe counts, status"| P5

    %% 6.0 Manage visit reviews
    M -->|"rating, comment, visit date"| P6
    P6 -->|"my reviews"| M
    D6 -->|"matched spot of session"| P6
    D4 -->|"spot name"| P6
    P6 -->|"new / updated / deleted review"| D7
    D7 -->|"review records"| P6
```

### Checks for the report

- Every process has at least one input and one output (no "black holes" / "miracles").
- Each data store is written by its owner process and read by others:
  D1 ← 1.0, D3 ← 2.0, D4 ← 3.0, D5 ← 4.0, D6 ← 5.0, D7 ← 6.0. D2 is lookup data loaded by
  migration 002 (read-only for the app).
  **One shared write, by design:** D1 `user_dietary` is also written by 5.0 – the lobby's
  "Your dietary needs" chips save the current user's own rows (same delete + re-insert as
  `profile/edit.php`). 5.0 never writes `users` or anyone else's needs.
- External entities never connect directly to a data store.
- Cascade deletes (e.g. deleting a user in 1.0 removes their rows in D3/D6/D7) are done by the
  database, not by a data flow, so they are not drawn; mention them in the narrative.
- Next step (optional): a level-1 DFD for 5.0 with sub-processes 5.1 Create session,
  5.2 Mark ready, 5.3 Build deck, 5.4 Save swipe, 5.5 Check match, 5.6 Poll status.
