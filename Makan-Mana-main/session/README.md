# Module C1 – Swipe Session (Siaw)

**Tables:** `swipe_sessions`, `session_participants`, `swipes`

| CRUD | Page (suggested) | What it does |
|------|------------------|--------------|
| Create | `session/create.php?group_id=` | Title + filters (max price, cuisine, halal only, open now). Insert session (`status = 'lobby'`) and one `session_participants` row per group member |
| Read | `session/lobby.php?id=`, `session/swipe.php?id=` | Lobby with Ready/Choosing pills (copy `demo/lobby.php`), then the swipe deck |
| Update | `session/edit.php?id=`, `session/api/ready.php` (POST) | Edit filters while in lobby; mark me ready (`status = 'ready', ready_at = now()`). The lobby polls `session/api/lobby_status.php?id=` every 2 s |
| Delete | `session/cancel.php` | Set `status = 'cancelled'` (keeps history) or `DELETE` |

**Deck query idea:** active spots that pass the filters AND suit every participant's `user_dietary`
(Halal need → `halal_status <> 'non_halal'`; other needs → spot has that tag in `food_spot_dietary`;
No pork is also satisfied by any halal / muslim-friendly spot), minus spots I already swiped.

**Unique feature – match engine:**
1. `session/api/deck.php?id=` (GET, JSON) returns the cards I still have to swipe;
   `session/api/swipe.php` (POST, AJAX: `session_id`, `spot_id`, direction) inserts into `swipes`.
2. After each right swipe check:
   ```sql
   SELECT COUNT(*) FROM swipes WHERE session_id = ? AND spot_id = ? AND direction = 'right'
   ```
   equals `SELECT COUNT(*) FROM session_participants WHERE session_id = ?` → set
   `status = 'matched', matched_spot_id = ?, matched_at = now()` (only if still `swiping`).
3. `session/api/match_status.php?id=` returns `json_response([...status, matched spot...])`; every phone calls it with
   `setInterval(fetch..., 2000)` and shows **"It's a Match!"** when status becomes `matched`.

The FK `swipes (session_id, user_id) → session_participants` means only participants can swipe.
