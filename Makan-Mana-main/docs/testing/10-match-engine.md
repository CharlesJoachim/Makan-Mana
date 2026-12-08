# Unique feature C – Match engine + AJAX polling (Siaw)

**Pages / endpoints:** `session/swipe.php?id=` (deck), deck (GET AJAX `session/api/deck.php?id=`), swipe save (POST AJAX `session/api/swipe.php`),
match poll (GET AJAX `session/api/match_status.php?id=` → `json_response([...])`, called every **2 s**), lobby poll `session/api/lobby_status.php?id=`,
`session/lobby.php?id=` (ready status updates live), `session/match.php?id=` ("It's a Match!").

**Rule:** a match happens when `COUNT(right swipes on one spot) = COUNT(session_participants)`. Then
`status = 'matched'`, `matched_spot_id`, `matched_at = now()` – only if the session is still `swiping`.
If every participant finished the deck (`status = 'done'`) without a match → `no_match`.

> **Page status:** built in PR #9 (deck, swipe, match) and PR #8 (lobby polling), not merged when this plan was written.
> Cases still say **Pending implementation**: replace with the real result after the merge.

Use a `TEST-MTC` group and session. Most cases need **2–4 phones** (see [README §3](README.md#3-multi-phone-demo-test-over-a-hotspot));
cases marked *(1 device)* can use several browser profiles / incognito windows on one laptop.

## Swipe saving

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| MTC-01 | Match | Two-person match *(1 device)* | `TEST-MTC` group with Jasper + Charles; session started (both ready). Both swipe **right** on the same spot, left on others | spot 13 | After the 2nd right swipe: `swipe_sessions.status = 'matched'`, `matched_spot_id = 13`, `matched_at` set; both windows show "It's a Match!" | | Pending implementation |
| MTC-02 | Match | Swipe stored, no accidental match | **New** `TEST-MTC` session with 3 participants (Jasper, Charles, Siaw), all ready, nobody has swiped yet. Jasper swipes one card right, one left | – | Two `swipes` rows (`right` / `left`, Jasper's `user_id`, this `session_id`); JSON `ok: true, matched: false`; session still `swiping` (1 of 3 right swipes ≠ 3 participants) | | Pending implementation |
| MTC-03 | Match | Double swipe on same card | Replay the same swipe POST twice (DevTools → Network → *Replay*) | – | Only one row (UNIQUE `(session_id, user_id, spot_id)`); 2nd call HTTP 409 *"You already swiped this card (or it is not in your deck)."*; no PHP error | | Pending implementation |
| MTC-04 | Match | Invalid direction | DevTools: POST `direction=up` | – | HTTP 422 *"Please choose a valid direction."*; nothing saved | | Pending implementation |
| MTC-05 | Match | Session not swiping | POST a swipe to a session in `lobby`, `matched` or `cancelled` (use `TEST-MTC` sessions, not seed ones) | – | HTTP 409 *"This session is no longer swiping."* with its `status` and `result_url`; no row | | Pending implementation |
| MTC-06 | Match | Non-participant swipe | Aisyah POSTs a swipe to the `TEST-MTC` session | – | HTTP 404 *"Session not found or you are not in it."* (also blocked by FK `swipes → session_participants`) | | Pending implementation |
| MTC-07 | Match | Spot not in my deck | POST a swipe for an inactive spot or one excluded by the filters / dietary needs | – | HTTP 409 *"You already swiped this card (or it is not in your deck)."*; no row | | Pending implementation |
| MTC-08 | Match | Swipe needs CSRF and login | POST without `csrf_token`; POST after logout; GET instead of POST | – | 419; 401 *"Please log in again."*; 405 *"Use POST."*; nothing saved | | Pending implementation |
| MTC-09 | Match | Card animation | Swipe by drag on a phone and with the ✔ / ✘ buttons | – | Card flies right/left, next card appears; buttons work without drag | | Pending implementation |

## Match rule

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| MTC-10 | Match | No match until **all** say yes | 3 participants: 2 right, 1 left on spot X | – | Session stays `swiping` | | Pending implementation |
| MTC-11 | Match | Last right swipe triggers match | 4 participants; three swipe right on X, then the 4th swipes right | – | Match exactly at the 4th swipe | | Pending implementation |
| MTC-12 | Match | First complete spot wins | 3 participants. A and B swipe right on the first card X **and** the second card Y. C swipes right on X | – | Match on X at C's swipe (3 of 3). C's next swipe (Y) gets HTTP 409 *"This session is no longer swiping."* and is not stored; `matched_spot_id` stays X (the UPDATE only runs while `status = 'swiping'`) | | Pending implementation |
| MTC-13 | Match | Near-simultaneous last swipes | 2 phones swipe the final right on two different spots at the same moment | – | Exactly one matched spot stored; both phones show the **same** match | | Pending implementation |
| MTC-14 | Match | No match → no_match | 2–3 participants without dietary needs; session with cuisine *Thai* (deck = spots 19, 36 only). a) Everyone swipes **left** on both. b) Repeat: Jasper right on 19 only, Charles right on 36 only | – | Each person becomes `done` after their last card; when the last one finishes the session becomes `no_match`; all phones show the no-match result with *Spin the Wheel* | | Pending implementation |
| MTC-15 | Match | Single-participant session | `TEST-MTC` group with only the owner; create a session, press ready (starts swiping straight away), swipe right on the first card | – | Immediate match on that card (1 right swipe = 1 participant). A left swipe never matches | | Pending implementation |
| MTC-16 | Match | Seed history correct | Read-only: `session/match.php?id=2` and `?id=3` | – | Session 2 → *Restoran Nasi Kandar Bistari*; session 3 → *Kopi Kampus Cafe* | | Pending implementation |

## Polling (every 2 s)

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| MTC-17 | Match | Poll returns JSON | Participant opens `session/api/match_status.php?id=<test>` in the browser | – | JSON like `{"status":"swiping", …}`; after match also matched spot name/id; `Content-Type: application/json` | | Pending implementation |
| MTC-18 | Match | Poll interval | DevTools → Network on `session/swipe.php` | – | One poll request about every 2 s; no overlapping pile-up | | Pending implementation |
| MTC-19 | Match | Match appears on other phones | 4 phones; phone 4 makes the final right swipe | – | Phones 1–3 show "It's a Match!" within ~2–3 s without reloading (time it, see README timing check) | | Pending implementation |
| MTC-20 | Match | Lobby updates live | In the lobby, phone 2 presses *I'm ready* | – | Phone 1's pill and "x of N ready" update within ~2 s | | Pending implementation |
| MTC-21 | Match | All ready → everyone moves to swiping | Last participant presses ready | – | All phones move to `session/swipe.php` automatically | | Pending implementation |
| MTC-22 | Match | Polling stops after the end | After match / no_match / cancel | – | Polling stops (or slows); no endless requests | | Pending implementation |
| MTC-23 | Match | Poll access control | Aisyah opens `session/api/match_status.php?id=<test>`; logged-out request; `?id=abc` | – | Refused JSON (403/401/404 style), no data leaked, no PHP warning in the output | | Pending implementation |
| MTC-24 | Match | Network drop | Turn Wi-Fi off on one phone for 10 s, then on | – | Page shows a small "reconnecting" note or simply resumes; no JS crash; match still shown after reconnect | | Pending implementation |
| MTC-25 | Match | Cancel while swiping | Creator (or group owner) cancels the `TEST-MTC` session while others are swiping | – | `status = 'cancelled'`; other phones show it within ~2 s; their next swipe gets 409 *"This session is no longer swiping."* | | Pending implementation |

## Integration

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| MTC-I01 | C1 → B1/B2 | Match screen content | Look at "It's a Match!" | – | Spot photo, name, address, price, halal badge, signature dish(es), rating – same as `foodspot/view.php` | | Pending implementation |
| MTC-I02 | C1 → C2 | Review after match | *Write a review* → REV-01 | – | Review saved for the matched spot (composite FK satisfied) | | Pending implementation |
| MTC-I03 | A1 → C1 | Dietary deck = fair for everyone | Group with Miguel (*No beef*) | – | No card shown that Miguel cannot eat (every card is tagged *No beef* in `food_spot_dietary`) – a match is always on a spot all members can eat | | Pending implementation |
| MTC-I04 | C1 → B1 map | Match on the map (if built) | *Show on map* | – | See MAP-I02 | | Pending implementation |

**Clean-up:** delete the `TEST-MTC` group (cascades its sessions, participants and swipes) after deleting any `TEST-REV` reviews.
