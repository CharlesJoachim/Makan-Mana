# Database (Supabase PostgreSQL)

| File | Purpose |
|------|---------|
| `migrations/001_schema.sql` | All tables, keys, checks, the `food_spot_ratings` view, triggers, RLS |
| `migrations/002_reference_data.sql` | Lookup data: 7 dietary options, 11 cuisines |
| `seeds/001_demo_data.sql` | Demo users, 2 groups, 40 food spots + 62 dishes + hours + tags, 3 sessions, swipes, reviews |
| `migrate.php` | Runs the files above (`--seed`, `--status`, `--fresh --yes`) |

Applied files are recorded in `schema_migrations`, so running `migrate.php` again is safe.
To change the schema later, **add a new file** (e.g. `003_add_spot_phone.sql`) instead of
editing `001` after it has been applied.

## ERD

```mermaid
erDiagram
    users ||--o{ user_dietary : has
    dietary_options ||--o{ user_dietary : "chosen in"
    users ||--o{ friend_groups : owns
    friend_groups ||--o{ group_members : has
    users ||--o{ group_members : "member of"
    friend_groups ||--o{ swipe_sessions : runs
    swipe_sessions ||--o{ session_participants : has
    users ||--o{ session_participants : joins
    session_participants ||--o{ swipes : makes
    food_spots ||--o{ swipes : "swiped in"
    food_spots |o--o{ swipe_sessions : "matched spot"
    cuisines ||--o{ food_spots : categorises
    food_spots ||--o{ food_spot_dietary : tagged
    dietary_options ||--o{ food_spot_dietary : "tag of"
    food_spots ||--o{ opening_hours : opens
    food_spots ||--o{ signature_dishes : serves
    users ||--o{ visit_reviews : writes
    food_spots ||--o{ visit_reviews : "reviewed in"
    swipe_sessions |o--o{ visit_reviews : "review of match"
```

## Integration chain (rubric "Integration")

1. **User** (A) registers and sets dietary needs → `users`, `user_dietary`
2. joins a **Friend Group** (A) by invite code → `friend_groups`, `group_members`
3. the group starts a **Swipe Session** (C) with filters → `swipe_sessions`, `session_participants`
4. members swipe **Food Spots** (B) with their **Signature Dishes** (B) → `swipes`
5. everyone swipes right → **Match** → `swipe_sessions.matched_spot_id`
6. after eating they write a **Visit Review** (C) → `visit_reviews` (FK forces it to be the matched spot)
7. **Food Spot** cards (B) show the average rating → view `food_spot_ratings`

## Tables (summary for the data dictionary)

| Table | Primary key | Foreign keys | Owner |
|-------|-------------|--------------|-------|
| users | user_id | – | A |
| dietary_options | dietary_id | – | shared lookup |
| user_dietary | (user_id, dietary_id) | users, dietary_options | A |
| friend_groups | group_id | owner_id → users | A |
| group_members | (group_id, user_id) | friend_groups, users | A |
| cuisines | cuisine_id | – | B |
| food_spots | spot_id | cuisine_id → cuisines, created_by → users | B |
| food_spot_dietary | (spot_id, dietary_id) | food_spots, dietary_options | B |
| opening_hours | (spot_id, day_of_week) | food_spots | B |
| signature_dishes | dish_id | spot_id → food_spots | B |
| swipe_sessions | session_id | group_id, created_by, filter_cuisine_id, matched_spot_id | C |
| session_participants | (session_id, user_id) | swipe_sessions, users | C |
| swipes | swipe_id | (session_id, user_id) → session_participants, spot_id → food_spots | C |
| visit_reviews | review_id | user_id, spot_id, (session_id, spot_id) → swipe_sessions(session_id, matched_spot_id) | C |

Column types, checks and descriptions: see the `COMMENT ON ...` lines in `001_schema.sql`, or in
Supabase run:

```sql
SELECT c.table_name, c.column_name, c.data_type, c.is_nullable,
       col_description(format('%I', c.table_name)::regclass, c.ordinal_position) AS description
FROM information_schema.columns c
WHERE c.table_schema = 'public'
ORDER BY c.table_name, c.ordinal_position;
```

## 3NF notes

- Multi-valued data (dietary needs, spot tags, opening hours, members) is in separate tables – no comma lists (1NF).
- Composite-key tables only hold columns that depend on the whole key, e.g. `session_participants.status` depends on (session, user) (2NF).
- No column depends on another non-key column: cuisine names live in `cuisines`, the average rating is a view, the "3 of 4 ready" count is calculated (3NF).
- Halal is stored once (`food_spots.halal_status`), not again as a dietary tag.

## Security

Two layers keep the data away from Supabase's REST API (PostgREST); this is intentional:

1. **No table grants for the API roles.** This project's default privileges give `anon`,
   `authenticated` and `service_role` no SELECT/INSERT/UPDATE/DELETE on new tables in `public`,
   so REST calls return `42501 permission denied` – even with the secret (service_role) key.
2. **Row Level Security** is enabled on every table with no policies (blocks `anon` /
   `authenticated` even if someone grants them access later).

The PHP app connects as the database owner (`postgres`) through PDO, so neither layer affects it.
Supabase **Storage** and **Auth** use their own schemas and keep working.

If the team later wants to read/write a table over REST from PHP with the secret key, grant just
what is needed, for example:

```sql
GRANT SELECT ON public.food_spots, public.signature_dishes TO service_role;  -- read only
GRANT SELECT, INSERT, UPDATE, DELETE ON public.visit_reviews TO service_role;
```

`service_role` bypasses RLS, so no policy is required for it. Never grant to `anon` without
adding RLS policies, and never put the secret key in browser JavaScript.
