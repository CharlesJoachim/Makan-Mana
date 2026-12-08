# Spin the Wheel – Module B unique feature (Charles)

**Page:** `wheel/index.php?session_id=` – "Can't agree? Spin the wheel!"
**Files:** `wheel/index.php`, `assets/js/wheel.js` (canvas + animation), `assets/css/wheel.css`

| Step | What happens | Tables |
|------|--------------|--------|
| Access | Logged in **and** a member of the session's group (else 403) | `swipe_sessions`, `group_members` |
| Candidates | Top 8 spots with the most right swipes in this session that still suit every participant's dietary needs | `swipes`, `food_spots`, `cuisines`, `user_dietary`, `food_spot_dietary` |
| Fallback | Nobody swiped right yet → 8 random active spots that fit the session filters (max price, cuisine, halal only, open now) **and** every participant's dietary needs | `food_spots`, `opening_hours`, `user_dietary`, `food_spot_dietary` |
| Spin | `wheel.js` picks a random slice and eases the wheel so it stops under the pointer, then shows the result card | – |
| Save (Update) | "Let's go here!" (POST + CSRF) sets `matched_spot_id`, `matched_at`, `status = 'matched'` – only if the session has no result yet | `swipe_sessions` |

Why save into `matched_spot_id`? It is the session's "chosen spot" column, and `visit_reviews` has a
foreign key `(session_id, spot_id) → swipe_sessions (session_id, matched_spot_id)`, so
`review/create.php?spot_id=&session_id=` only works for the saved spot.

Server-side checks on the POST: CSRF token, `session_id` / `spot_id` are positive integers, the spot
really is one of this session's wheel candidates, and the `UPDATE ... WHERE matched_spot_id IS NULL`
means a real swipe match (or another phone) is never overwritten.

**How to demo:** log in as `charles@makanmana.test` → open `wheel/index.php?session_id=2`
(already matched, so spinning is "just for fun"), or create a new session in group 1 and open its wheel.

**Dietary rule (same as the swipe deck, `session/api/deck.php`):** a spot is left out if ANY session
participant has a need it cannot cater for – Halal / No pork → the spot must not be `non_halal`
(No pork is also fine with a `no_pork` tag); every other need → the spot must have that tag in
`food_spot_dietary`. See `wheel_dietary_sql()` in `wheel/index.php`.
