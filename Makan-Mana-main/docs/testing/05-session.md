# Module C1 – Swipe Session (Siaw)

**Tables:** `swipe_sessions`, `session_participants`, `swipes`
**Pages:** `session/index.php`, `session/create.php?group_id=`, `session/lobby.php?id=`,
`session/swipe.php?id=`, `session/match.php?id=`, `session/edit.php?id=` (filters),
`session/cancel.php` (POST), AJAX `session/api/ready.php` (POST) and `session/api/lobby_status.php` (GET poll).
The deck (`session/api/deck.php`), swipe saving and the match itself are tested in [10-match-engine.md](10-match-engine.md).

**Deck rules (PR #9 `deck_spots()`):** active spots; `filter_max_price` = **upper bound** (`price_range <= ?`);
`filter_cuisine_id` exact; halal only = not `non_halal`; open now = today's `opening_hours`. Every participant's needs:
*Halal* → not `non_halal`; *No pork* → not `non_halal` **or** tagged *No pork*; any other need → spot has that tag.
Spots I already swiped are removed. Order: best average rating first.

> **Page status:** built in PR #8 (CRUD + lobby) and PR #9 (deck + match), not merged when this plan was written.
> Cases still say **Pending implementation**: replace with the real result after the merge.

**Life cycle:** `lobby` → `swiping` → `matched` | `no_match`; any time → `cancelled`.
**Roles:** *participant* = has a `session_participants` row; *creator* = `swipe_sessions.created_by`;
*group owner* = `friend_groups.owner_id`. Use a `TEST-SES` group with 2–4 demo users for write tests –
do **not** change seed sessions 1–3.

## Create – session/create.php?group_id=

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| SES-01 | C1 | Create a session with filters | Member of `TEST-SES` group opens `session/create.php?group_id=<id>`, submits | Title `TEST-SES Lunch`, max price `2`, cuisine *Malay*, halal only ✔, open now ✘ | `swipe_sessions` row `status = 'lobby'`, `filter_max_price = 2`, `filter_cuisine_id = 1`, `filter_halal_only = TRUE`, `created_by` = me; one `session_participants` row (`status = 'choosing'`) per group member; redirect to `session/lobby.php?id=…` | | Pending implementation |
| SES-02 | C1 | No filters | Submit with only a title | `TEST-SES Anything` | Filters saved as `NULL` / `FALSE` | | Pending implementation |
| SES-03 | C1 | Title required | Submit blank title | – | *"Title is required."* | | Pending implementation |
| SES-04 | C1 | Title too long (`VARCHAR(60)`) | Submit | 61 chars | Length error | | Pending implementation |
| SES-05 | C1 | Invalid max price (CHECK 1–3) | DevTools: price value `5` | `5` | *"Please choose a valid price."*; nothing inserted | | Pending implementation |
| SES-06 | C1 | Invalid cuisine | DevTools: cuisine value `99` | `99` | *"Please choose a valid cuisine."*; no FK error | | Pending implementation |
| SES-07 | C1 | Non-member cannot create | Aisyah opens `session/create.php?group_id=1` | – | Refused (not a member of group 1); nothing inserted | | Pending implementation |
| SES-08 | C1 | Bad group_id | `?group_id=abc`, `?group_id=999999`, no param | – | "Group not found" (GEN-03) | | Pending implementation |
| SES-09 | C1 | Session and participants saved together | (Code review / transaction) Force an error after the session insert, e.g. DB disconnect | – | Either both session + participants exist or neither (transaction) | | Pending implementation |

## Read – session/index.php, session/lobby.php, session/swipe.php

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| SES-10 | C1 | My sessions list | Log in as Jasper, open `session/index.php` | – | Sessions 1 *Saturday lunch* (lobby), 2 *Friday supper* (matched), 3 *Lunch after class* (matched) with group name and status | | Pending implementation |
| SES-11 | C1 | Only my sessions | Log in as Aisyah | – | Only session 3 (and her own test sessions) | | Pending implementation |
| SES-12 | C1 | Figma lobby (read-only check on seed) | Jasper opens `session/lobby.php?id=1` | – | Title *Saturday lunch*, group *Weekend Lunch Gang*, **"3 of 4 ready"**, Siaw *Choosing…*, Jasper/Charles/Miguel green **Ready** pills, Miguel chip *No beef* | | Pending implementation |
| SES-13 | C1 | Non-participant cannot open lobby | Aisyah opens `session/lobby.php?id=1` | – | Refused | | Pending implementation |
| SES-14 | C1 | Bad session id | `session/lobby.php?id=abc`, `?id=999999` (also for `swipe.php`, `match.php`) | – | "Session not found" (GEN-03) | | Pending implementation |
| SES-15 | C1 | Lobby of finished session | Jasper opens `session/lobby.php?id=2` (matched) | – | Redirected to / links to `session/match.php?id=2` instead of showing Ready buttons | | Pending implementation |
| SES-16 | C1 | Swipe page needs status swiping | Open `session/swipe.php?id=<TEST-SES in lobby>` | – | Redirect back to lobby (cannot swipe before everyone is ready / session started) | | Pending implementation |
| SES-17 | C1 | Deck respects filters | Start SES-01 session (group members **without** dietary needs, e.g. Jasper + Charles), open `session/swipe.php?id=…` and go through the deck | max price 2 (upper bound: price 1 **and** 2), Malay, halal only | Exactly the 6 seed spots 13, 17, 18, 27, 38, 39 (all Malay spots: price 1 or 2, Muslim-friendly), shown best-rated first, plus any matching active `TEST-` spots | | Pending implementation |
| SES-18 | C1 | Deck respects members' dietary needs | `TEST-SES` group including Miguel (*No beef*) and Aisyah (*Halal*, *Nut allergy*) | – | Every card is non-`non_halal` **and** tagged *No beef* **and** tagged *Nut allergy* – with seed data only spot 40 *Green Leaf Salad & Smoothie* (spot 26 has no *No beef* tag, so it must be hidden) | | Pending implementation |
| SES-19 | C1 | Open now filter | Session with *open now* ✔ | – | Only spots whose `opening_hours` row for today (`date('w')`) covers the current time | | Pending implementation |
| SES-20 | C1 | Already-swiped cards not repeated | In a session with ≥ 2 participants, swipe 3 cards **left** (a right swipe could finish a match if the others already swiped right), reload `session/swipe.php` | – | Those 3 spots do not appear again (UNIQUE `(session_id, user_id, spot_id)`, deck removes my swiped spots); session still `swiping` | | Pending implementation |
| SES-21 | C1 | Empty deck | Create a session with filters that match nothing (`filter_max_price` is an upper bound, so combine it with a cuisine whose spots are all more expensive) | Cuisine *Korean* (only spot 23, price 2) + max price `1` | "No spots match these filters" message with link to edit filters / Spin the Wheel; no JS error | | Pending implementation |

## Update – edit filters, mark ready

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| SES-22 | C1 | Edit filters in lobby | Creator opens `session/edit.php?id=<TEST-SES>`, changes, saves | Title `TEST-SES Dinner`, max price `3`, halal only ✘ | Saved; lobby shows new title/filters; `updated_at` changes | | Pending implementation |
| SES-23 | C1 | Edit validation | Same as SES-03 … SES-06 | – | Same messages | | Pending implementation |
| SES-24 | C1 | Cannot edit after swiping starts | Session in `swiping`/`matched`; open edit / forge POST | – | Refused with message; filters unchanged | | Pending implementation |
| SES-25 | C1 | Only creator / group owner can edit | Another participant opens edit for the test session | – | Refused | | Pending implementation |
| SES-26 | C1 | Mark me ready | Participant presses **I'm ready** in the test lobby | – | Own row `status = 'ready'`, `ready_at` set; pill turns green; count "1 of N ready" | | Pending implementation |
| SES-27 | C1 | Undo ready (if built) | Press *Not ready* | – | Back to `choosing`, `ready_at = NULL` | | Pending implementation |
| SES-28 | C1 | Cannot mark someone else ready | DevTools: add `user_id=<other>` to the ready POST | – | Only my own row changes | | Pending implementation |
| SES-29 | C1 | Non-participant cannot mark ready | Outsider POSTs ready for the test session | – | Refused; no row inserted | | Pending implementation |
| SES-30 | C1 | All ready → swiping | Every participant presses **I'm ready** (no Start button: `session/api/ready.php` starts the session when nobody is `choosing` any more) | – | The last ready press sets `status = 'swiping'`; all lobbies move to `session/swipe.php?id=…` within ~2 s (see MTC-21) | | Pending implementation |

## Delete – cancel session

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| SES-31 | C1 | Creator cancels | Creator presses *Cancel session*, confirms; then try again on a `matched` `TEST-SES` session | – | Soft delete: `status = 'cancelled'` (rows kept), flash *"Session cancelled."*. Matched / finished session: *"This session is already finished, so it cannot be cancelled."* | | Pending implementation |
| SES-32 | C1 | Participant cannot cancel | A participant who is neither the creator nor the group owner sends the cancel POST | – | Flash *"Only the person who created this session can cancel it."*; status unchanged | | Pending implementation |
| SES-33 | C1 | Cancel is POST + CSRF | GEN-01, GEN-04 | – | 419 / GET does nothing | | Pending implementation |
| SES-34 | C1 | Cancelled session cannot be swiped | POST a swipe to a cancelled session (see MTC-05) | – | HTTP 409 *"This session is no longer swiping."* | | Pending implementation |

## Integration

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| SES-I01 | A2 → C1 | Participants = group members | Group with 3 members; create session | – | Exactly 3 `session_participants` rows, same users as `group_members` | | Pending implementation |
| SES-I02 | A1 → C1 | Dietary chips in lobby follow profile | A participant edits dietary needs in `profile/edit.php`; refresh lobby | – | Chips in the lobby update (read from `user_dietary`, not copied) | | Pending implementation |
| SES-I03 | B1/B2 → C1 | Card content from Module B | Look at a swipe card | – | Photo, name, cuisine, `price_label()`, halal badge, top dish, average rating all match the spot's `foodspot/view.php` page | | Pending implementation |
| SES-I04 | C1 → C2 | Match page links to review | On `session/match.php?id=<matched>` press *Write a review* | – | Opens `review/create.php?spot_id=<matched_spot_id>&session_id=<id>` | | Pending implementation |
| SES-I05 | C1 → B1 wheel | Wheel from session | From the lobby / empty deck press *Spin the Wheel* | – | Opens `wheel/index.php?session_id=<id>`: top 8 most right-swiped spots, or 8 random filter-matching spots if nobody swiped right (see [08-wheel.md](08-wheel.md)) | | Pending implementation |
| SES-I06 | A2 → C1 | Group deleted → sessions gone | Delete the `TEST-SES` group | – | Its sessions disappear from `session/index.php` (cascade) | | Pending implementation |

**Clean-up:** cancel/delete the `TEST-SES` sessions and delete the `TEST-SES` group (cascades sessions).
