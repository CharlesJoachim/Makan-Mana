# Module C2 – Visit Review (Siaw)

**Table:** `visit_reviews` (+ view `food_spot_ratings`)
**Pages:** `review/index.php` (my reviews), `review/create.php?spot_id=&session_id=`, `review/edit.php?id=`,
delete action (POST, suggested `review/delete.php`); reviews are also listed on `foodspot/view.php?id=`.

> **Page status:** all review pages = PR #5, not merged when this plan was written.
> Cases marked **Pending implementation** (or blank for foundation pages): replace with the real result after the merge.

**Database rules being tested:** `rating` CHECK 1–5; `comment VARCHAR(500)`; `UNIQUE (user_id, session_id)`
(one review per person per session); `FOREIGN KEY (session_id, spot_id) → swipe_sessions (session_id, matched_spot_id)`
(a review linked to a session must be for that session's matched spot).
**Roles:** edit/delete = author only; delete also allowed for admin (per module README).

Use a matched `TEST-REV` session (create one via [10-match-engine.md](10-match-engine.md) MTC-01) for write tests.
Seed reviews (spots 14, 33, 1) must not be changed.

## Create – review/create.php?spot_id=&session_id=

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| REV-01 | C2 | Review a matched session | Participant of the matched `TEST-REV` session opens `review/create.php?spot_id=<matched>&session_id=<id>`, submits | Rating `4`, comment `TEST-REV good portions`, visited on today | Row in `visit_reviews` with both ids; redirect to `review/index.php` with flash | | Pending implementation |
| REV-02 | C2 | Review without a session | Open `review/create.php?spot_id=1` (no session_id), submit | Rating `3`, comment `TEST-REV quick lunch` | Saved with `session_id = NULL` (allowed by the schema) – or refused if the team only allows reviews after a match; record the rule | | Pending implementation |
| REV-03 | C2 | Rating required | Submit without choosing stars | – | *"Rating is required."* | | Pending implementation |
| REV-04 | C2 | Rating out of range | DevTools: rating `0`, `6`, `abc` | – | *"Rating must be a whole number from 1 to 5."*; nothing inserted | | Pending implementation |
| REV-05 | C2 | Comment too long | Submit | 501 chars | Length error | | Pending implementation |
| REV-06 | C2 | Comment optional | Submit with rating only | – | Saved, `comment = NULL` / empty | | Pending implementation |
| REV-07 | C2 | Visit date in the future | Submit | tomorrow's date | Validation error ("cannot be in the future") | | Pending implementation |
| REV-08 | C2 | Invalid date | DevTools: `visited_on = 2026-02-30` / `abc` | – | Validation error; no DB error | | Pending implementation |
| REV-09 | C2 | Second review for same session | Same user repeats REV-01 | – | Friendly "You already reviewed this session" (SQLSTATE `23505` caught) or redirect to edit; no SQL error | | Pending implementation |
| REV-10 | C2 | Spot is not the session's match | Change URL to `review/create.php?spot_id=1&session_id=<TEST-REV id>` (spot 1 ≠ matched spot), submit | – | Refused with friendly message (page checks, and the composite FK rejects it anyway); nothing inserted | | Pending implementation |
| REV-11 | C2 | Session not matched yet | Session in `lobby` or `no_match`; open create with its id | – | Refused ("this session has no match to review") | | Pending implementation |
| REV-12 | C2 | Non-participant cannot review a session | Aisyah opens `review/create.php?spot_id=14&session_id=2` | – | Refused (she was not in session 2) | | Pending implementation |
| REV-13 | C2 | Bad ids | `spot_id=abc`, `spot_id=999999`, `session_id=abc` | – | "Not found" (GEN-03) | | Pending implementation |
| REV-14 | C2 | Inactive spot | Spot with `is_active = FALSE` | – | Refused or hidden (record behaviour) | | Pending implementation |

## Read – review/index.php, reviews on spot page

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| REV-15 | C2 | My reviews | Jasper opens `review/index.php` | – | His seed reviews: spot 14 ★5 *"Ayam madu was legit…"* and spot 33 ★4 *"Iced latte is decent…"*, newest first, with spot name and visit date | | Pending implementation |
| REV-16 | C2 | Only my reviews | Miguel opens `review/index.php` | – | Only his spot 14 review | | Pending implementation |
| REV-17 | C2 | Empty state | New `TEST-REV` user | – | "No reviews yet" | | Pending implementation |
| REV-18 | C2 | Reviews on the spot page | Open `foodspot/view.php?id=14` | – | 3 reviews (Jasper, Charles, Miguel) with names, stars, comments; average **4.3** | | Pending implementation |
| REV-19 | C2 | Comment escaped | Review comment `TEST-REV <script>alert(1)</script>` | – | Shown as text (GEN-05) on both `review/index.php` and the spot page | | Pending implementation |

## Update – review/edit.php?id=

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| REV-20 | C2 | Author edits | Author opens `review/edit.php?id=<REV-01>`; pre-filled; save | Rating `2`, comment `TEST-REV cold food today` | Saved; `updated_at` changes; spot average recalculates | | Pending implementation |
| REV-21 | C2 | Edit validation | Repeat REV-03 … REV-08 | – | Same messages; review unchanged | | Pending implementation |
| REV-22 | C2 | Other user cannot edit | Charles opens `review/edit.php?id=<Jasper's review>` and forges POST | – | Refused; unchanged | | Pending implementation |
| REV-23 | C2 | Spot / session cannot be changed | DevTools: add `spot_id=1` / `session_id=…` to the edit POST | – | Ignored; review stays on its spot/session | | Pending implementation |
| REV-24 | C2 | Bad id | `review/edit.php?id=abc`, `?id=999999` | – | "Not found" | | Pending implementation |

## Delete

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| REV-25 | C2 | Author deletes | Author presses *Delete* on REV-01, confirms | – | Row deleted; gone from `review/index.php` and the spot page | | Pending implementation |
| REV-26 | C2 | Other user cannot delete | Charles forges delete POST for a test review by another user | – | Refused | | Pending implementation |
| REV-27 | C2 | Admin can delete (moderation) | Admin deletes a `TEST-REV` review of another user | – | Deleted (if the team built admin moderation); otherwise refused – record behaviour | | Pending implementation |
| REV-28 | C2 | Delete is POST + CSRF | GEN-01, GEN-04 | – | 419 / GET does nothing | | Pending implementation |

## Integration

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| REV-I01 | C2 → B1 | Average rating updates | Note the matched spot's average, add REV-01 (★4), edit to ★2 (REV-20), delete (REV-25); check `foodspot/view.php` and the list card each time | – | Average and review count change each time (view `food_spot_ratings`, nothing stored) and return to the original value after delete | | Pending implementation |
| REV-I02 | C1 → C2 | Match page → review | Press *Write a review* on `session/match.php?id=<id>` | – | Create form opens with the matched spot name pre-shown | | Pending implementation |
| REV-I03 | C1 → C2 | Session deleted keeps the review | Delete a `TEST-REV` session that has a review (or its group) | – | Review still exists with `session_id = NULL` (`ON DELETE SET NULL (session_id)`); still counted in spot average | | Pending implementation |
| REV-I04 | A1 → C2 | User deleted removes reviews | Delete a `TEST-REV` user account that wrote a review | – | Review removed (`ON DELETE CASCADE`); spot average recalculated | | Pending implementation |
| REV-I05 | B1 → C2 | Deleting a reviewed spot keeps its reviews | Admin deletes a `TEST-FSP` spot that has a `TEST-REV` review | – | PR #7 does a **soft delete** for spots with swipes/reviews: `is_active = FALSE`, the review row stays (still in `review/index.php` for its author), spot hidden from list/deck/map/wheel. The cascade delete only happens for spots nobody used (FSP-35) | | Pending implementation |
| REV-I06 | C2 → B1 swipe card | Rating on swipe cards | Start a session whose deck contains spot 14 | – | Card shows ★ 4.3 (3 reviews) | | Pending implementation |

**Clean-up:** delete all `TEST-REV` reviews (REV-25) before deleting the test sessions/spots.
