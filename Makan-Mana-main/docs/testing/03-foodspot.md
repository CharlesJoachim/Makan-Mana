# Module B1 – Food Spot (Charles)

**Tables:** `food_spots`, `cuisines`, `food_spot_dietary`, `opening_hours`, view `food_spot_ratings`
**Pages:** `foodspot/index.php` (list/search), `foodspot/view.php?id=`, `foodspot/create.php`,
`foodspot/edit.php?id=`, delete action (POST, suggested `foodspot/delete.php`),
`foodspot/map.php` (see [09-map.md](09-map.md)).

> **Page status:** list / view / create / edit / delete = PR #7; `map.php` = PR #13, not merged when this plan was written.
> Cases marked **Pending implementation** (or blank for foundation pages): replace with the real result after the merge.

**Roles:** create / edit / delete = **admin only** (`require_admin()` → HTTP 403
*"Sorry, only admins can open this page."*). List / view = every logged-in user.

## Create – foodspot/create.php (admin)

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| FSP-01 | B1 | Admin adds a spot | Log in as admin, open `foodspot/create.php`, fill all fields, submit | Name `TEST-FSP Nasi Ayam Corner`, cuisine *Malay*, price `1`, halal `muslim_friendly`, address `Jalan Test, 85000 Segamat`, lat `2.505000`, lng `102.825000`, description `TEST-FSP spot`, tags *Vegetarian*, *No pork*, hours Mon–Fri 10:00–22:00 | Redirect to `foodspot/view.php?id=<new>`; `food_spots` row with `is_active = TRUE`, `created_by = 1`; 2 `food_spot_dietary` rows; 5 `opening_hours` rows (day 1–5) | | Pending implementation |
| FSP-02 | B1 | Normal user blocked | Log in as Jasper, open `foodspot/create.php` | – | HTTP 403 *"Sorry, only admins can open this page."* | | Pending implementation |
| FSP-03 | B1 | Normal user forged POST | As Jasper, POST the create form (copied from admin) | – | 403; nothing inserted | | Pending implementation |
| FSP-04 | B1 | Name required | Submit with blank name | – | *"Name is required."* (label may differ); nothing inserted | | Pending implementation |
| FSP-05 | B1 | Name too long (`VARCHAR(100)`) | Submit | 101 × `a` | Length error | | Pending implementation |
| FSP-06 | B1 | Invalid cuisine | DevTools: set cuisine `<option>` value to `99` | `cuisine_id = 99` | *"Please choose a valid cuisine."*; no FK error page | | Pending implementation |
| FSP-07 | B1 | Price range out of range (CHECK 1–3) | DevTools: set price to `4`, then `0`, then `abc` | `4`, `0`, `abc` | *"Price range must be a whole number from 1 to 3."* | | Pending implementation |
| FSP-08 | B1 | Invalid halal status | DevTools: set halal value `halal` | `halal` | *"Please choose a valid halal status."* (only `halal_certified`, `muslim_friendly`, `non_halal`) | | Pending implementation |
| FSP-09 | B1 | Address required / too long | Submit blank, then 201 chars | – | Required / length error | | Pending implementation |
| FSP-10 | B1 | Latitude out of range | Submit | lat `91`, `-90.5`, `abc` | *"Latitude must be a number from -90 to 90."* | | Pending implementation |
| FSP-11 | B1 | Longitude out of range | Submit | lng `181`, `abc` | *"Longitude must be a number from -180 to 180."* | | Pending implementation |
| FSP-12 | B1 | Description too long (`VARCHAR(300)`) | Submit | 301 chars | Length error | | Pending implementation |
| FSP-13 | B1 | Photo upload | Choose JPG 1 MB | `spot.jpg` | Saved to `uploads/spots/<random>.jpg`, shown on view page and cards | | Pending implementation |
| FSP-14 | B1 | Photo too big / wrong type | Choose 3 MB JPG, then a `.gif` | – | *"Photo must be 2 MB or smaller."* / *"Only JPG, PNG or WEBP photos are allowed."* | | Pending implementation |
| FSP-15 | B1 | Bad opening time | Enter a day's hours | open `25:00`, close `9am` | *"Monday opening time must be a time like 09:30."* (day name changes per row) | | Pending implementation |
| FSP-16 | B1 | Close after midnight accepted | Enter hours | Sat open `18:00`, close `02:00` | Saved (close earlier than open = closes after midnight, per schema comment) | | Pending implementation |
| FSP-17 | B1 | Halal is not a tag | Look at the dietary tag checkboxes | – | *Halal* is **not** offered as a tag (stored only in `halal_status`) | | Pending implementation |
| FSP-18 | B1 | Tampered dietary tag id | DevTools: set a tag value to `99` | – | Error or ignored; no FK error; spot not half-saved (transaction) | | Pending implementation |

## Read – foodspot/index.php, foodspot/view.php

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| FSP-19 | B1 | List all active spots | Log in as Jasper, open `foodspot/index.php` | – | 40 seed spots (+ test spots) shown as cards: photo/placeholder, name, cuisine, price as `$` / `$$` / `$$$`, halal badge, average rating | | Pending implementation |
| FSP-20 | B1 | Search by name | Type in search, submit | `kopi` | Shows *Kedai Kopi Hock Seng*, *Kopi Kampus Cafe* (case-insensitive) | | Pending implementation |
| FSP-21 | B1 | Filter by cuisine | Choose cuisine | *Thai* | Only spots 19 and 36 | | Pending implementation |
| FSP-22 | B1 | Filter by price (**exact** price: the list uses `price_range = ?`, unlike the session deck and map, which use "up to") | Choose price, submit | `3` (*$$$*), then `1` (*$*) | `3` → only *Hotpot Garden Steamboat* (34). `1` → exactly the 17 price-1 spots (5, 8, 9, 13, 14, 15, 16, 17, 20, 21, 22, 25, 27, 28, 30, 32, 35), no price-2 spots | | Pending implementation |
| FSP-23 | B1 | Filter halal only | Halal = *Halal certified or Muslim friendly* (then *Halal certified only*) | – | No spot with `non_halal` (15, 16, 21, 28, 29, 30, 31, 34, 35 hidden → 31 spots). *Halal certified only* → only spots 1–12 (the real chains) | | Pending implementation |
| FSP-24 | B1 | No results | Search | `zzzz` | "No food spots found" message | | Pending implementation |
| FSP-25 | B1 | Search is safe | Search | `' OR 1=1 --` | Treated as text (prepared statement): no results, no SQL error | | Pending implementation |
| FSP-26 | B1 | View spot details | Open `foodspot/view.php?id=14` | – | Name, cuisine *Indian / Mamak*, address, hours, dietary tags, signature dishes, average **4.3** from **3** reviews, review list | | Pending implementation |
| FSP-27 | B1 | Spot without reviews | Open the FSP-01 spot | – | "No reviews yet" (no `food_spot_ratings` row → LEFT JOIN gives NULL, no error) | | Pending implementation |
| FSP-28 | B1 | "Open now" label | Open a spot during / outside its hours (compare with `opening_hours`, `day_of_week` = PHP `date('w')`) | spot 1 (07:00–23:59) | *Open now* / *Closed* correct for the current time | | Pending implementation |
| FSP-29 | B1 | Bad id | `foodspot/view.php?id=abc`, `?id=999999` | – | "Not found" (GEN-03) | | Pending implementation |
| FSP-30 | B1 | Edit/Delete buttons only for admin | View a spot as Jasper, then as admin | – | Jasper: no Edit / Delete / Add dish buttons. Admin: buttons visible | | Pending implementation |

## Update – foodspot/edit.php (admin)

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| FSP-31 | B1 | Admin edits a spot | Admin opens `foodspot/edit.php?id=<FSP-01>`; form is pre-filled; change and save | Price `2`, halal `halal_certified`, remove tag *Vegetarian*, add Sat hours | Values saved; tags/hours tables match the form exactly; `updated_at` changes | | Pending implementation |
| FSP-32 | B1 | Same validation as create | Repeat FSP-04 … FSP-15 on the edit form | – | Same messages; nothing changed | | Pending implementation |
| FSP-33 | B1 | Replace photo | Upload a new photo | `spot2.png` | New path saved; old file removed (`delete_uploaded_image`) | | Pending implementation |
| FSP-34 | B1 | Normal user blocked | Jasper opens `foodspot/edit.php?id=1` and forges POST | – | 403; spot unchanged | | Pending implementation |

## Delete (admin)

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| FSP-35 | B1 | Hard delete of an unused spot | Admin presses *Delete* on the FSP-01 spot (never swiped or reviewed), confirms | – | Row really deleted; its dishes, tags and hours cascade; photo files removed; flash *"Food spot "…" deleted."* | | Pending implementation |
| FSP-35b | B1 | Soft delete of a used spot | Swipe the `TEST-FSP` spot **left** once in a `TEST-SES` session with ≥ 2 participants (a lone participant's right swipe would be a match), or review it, then admin deletes it | – | Row kept with `is_active = FALSE` (history kept); flash *"… is used by swipe sessions or reviews, so it was hidden instead of deleted…"*; hidden from users' list, map, wheel and deck; admin list still shows it as hidden | | Pending implementation |
| FSP-36 | B1 | Normal user cannot delete | Jasper POSTs delete for spot 1 | – | 403; spot 1 unchanged | | Pending implementation |
| FSP-37 | B1 | Delete is POST + CSRF | Run GEN-01 and GEN-04 | – | 419 / GET does nothing | | Pending implementation |

## Integration

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| FSP-I01 | B1 → C1 | New spot appears in the swipe deck | Create an active `TEST-FSP` spot matching a test session's filters; open `session/swipe.php?id=…` | – | The new spot appears as a card | | Pending implementation |
| FSP-I02 | B1 → C1 | Inactive / deleted spot hidden from deck | After FSP-35, start a new test session | – | Spot never shown | | Pending implementation |
| FSP-I03 | C2 → B1 | Average rating updates from reviews | Add a `TEST-REV` review (rating 1) to spot 1; reopen `foodspot/view.php?id=1` | – | Average changes from 3.0 to 2.0, count 1 → 2 (view `food_spot_ratings`); delete the test review afterwards → back to 3.0 | | Pending implementation |
| FSP-I04 | B1 → C1 | Session filters use spot data | Session with `filter_max_price = 1`, `filter_cuisine_id = 1` (*Malay*) | – | Deck only has Malay spots with price 1 (13, 17, 27) minus dietary exclusions | | Pending implementation |
| FSP-I05 | B1 → A1/C1 | Dietary tags used for members | Member with **Vegan**; session deck | – | Only spots tagged *Vegan* (8, 22, 40) are shown | | Pending implementation |
| FSP-I06 | B1 → C1 | No pork satisfied by halal | Member with **No pork** | – | Halal / Muslim-friendly spots are shown even without the *No pork* tag; non-halal spots without the tag (e.g. 16, 28, 29, 34) hidden | | Pending implementation |
| FSP-I07 | B1 → B2 | Spot page lists its dishes | Open `foodspot/view.php?id=14` | – | Signature dishes of spot 14 shown with price in RM, link to `dish/index.php?spot_id=14` | | Pending implementation |

**Clean-up:** delete every `TEST-FSP …` spot (FSP-35) – this also removes its test dishes/tags/hours.
