# Module C2 – Visit Review (Siaw)

**Table:** `visit_reviews` (+ view `food_spot_ratings`)

| CRUD | Page (suggested) | What it does |
|------|------------------|--------------|
| Create | `review/create.php?session_id=` | Rate (1–5) + comment the session's matched place, `visited_on` date |
| Read | `review/index.php` (mine), reviews list on the food spot page | |
| Update | `review/edit.php?id=` | Only the author |
| Delete | `review/delete.php` | Only the author (admin may also remove) |

**Database rules that help you:**
- `FOREIGN KEY (session_id, spot_id) → swipe_sessions (session_id, matched_spot_id)`: a review linked to a
  session must be for that session's matched spot – the DB rejects anything else.
- `UNIQUE (user_id, session_id)`: one review per person per session (SQLSTATE `23505` if repeated).

**Integration:** Module B cards show `food_spot_ratings.avg_rating` and `review_count`
(average is calculated, never stored → 3NF).
