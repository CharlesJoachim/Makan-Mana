# Module B2 – Signature Dish (Charles)

**Table:** `signature_dishes` (each row belongs to one `food_spots` row; `UNIQUE (spot_id, dish_name)`)
**Pages:** `dish/index.php?spot_id=`, `dish/create.php?spot_id=`, `dish/edit.php?id=`,
delete action (POST, suggested `dish/delete.php`).

> **Page status:** all dish pages = PR #4, not merged when this plan was written.
> Cases marked **Pending implementation** (or blank for foundation pages): replace with the real result after the merge.

**Roles:** create / edit / delete = **admin only** (403 for normal users). List = every logged-in user.
Use a `TEST-FSP` spot (from [03-foodspot.md](03-foodspot.md) FSP-01) for write tests – never change seed dishes.

## Create – dish/create.php?spot_id= (admin)

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| DSH-01 | B2 | Admin adds a dish | Admin opens `dish/create.php?spot_id=<TEST-FSP spot>`, fills form, submits | Name `TEST-DSH Nasi Ayam Penyet`, price `8.50`, description `TEST-DSH spicy`, photo `dish.jpg` 800 KB | Row in `signature_dishes` with that `spot_id`; photo in `uploads/dishes/`; redirect to `dish/index.php?spot_id=…` with flash | | Pending implementation |
| DSH-02 | B2 | Normal user blocked | Jasper opens `dish/create.php?spot_id=1`, and forges POST | – | HTTP 403 *"Sorry, only admins can open this page."*; nothing inserted | | Pending implementation |
| DSH-03 | B2 | Missing / bad spot_id | Admin opens `dish/create.php`, `?spot_id=abc`, `?spot_id=999999` | – | "Food spot not found" (GEN-03); no form, no FK error | | Pending implementation |
| DSH-04 | B2 | Name required | Submit blank name | – | *"Dish name is required."* | | Pending implementation |
| DSH-05 | B2 | Name too long (`VARCHAR(80)`) | Submit | 81 chars | Length error | | Pending implementation |
| DSH-06 | B2 | Duplicate dish name in same spot | Add the DSH-01 name again to the same spot | `TEST-DSH Nasi Ayam Penyet` | Friendly "This spot already has a dish with that name" (SQLSTATE `23505` caught); no SQL error page | | Pending implementation |
| DSH-07 | B2 | Same name in another spot allowed | Add `TEST-DSH Nasi Ayam Penyet` to a second `TEST-FSP` spot | – | Saved (unique only per spot) | | Pending implementation |
| DSH-08 | B2 | Price required / not a number | Submit | price blank, `abc` | Required / *"Price must be a number from 0 to …"* | | Pending implementation |
| DSH-09 | B2 | Negative price (CHECK `price >= 0`) | Submit | `-1` | Range error; nothing inserted | | Pending implementation |
| DSH-10 | B2 | Price too big (`NUMERIC(6,2)` max 9999.99) | Submit | `10000` | Range error (no DB overflow error) | | Pending implementation |
| DSH-11 | B2 | Price with 2 decimals | Submit | `12.5` | Saved and shown as *RM 12.50* | | Pending implementation |
| DSH-12 | B2 | Description too long (`VARCHAR(200)`) | Submit | 201 chars | Length error | | Pending implementation |
| DSH-13 | B2 | Photo validation | Upload 3 MB JPG, then `.gif` | – | *"Photo must be 2 MB or smaller."* / *"Only JPG, PNG or WEBP photos are allowed."* | | Pending implementation |
| DSH-14 | B2 | Photo optional | Submit without photo | – | Saved with `photo_path = NULL`; placeholder image shown | | Pending implementation |

## Read – dish/index.php?spot_id=

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| DSH-15 | B2 | List dishes of a spot | Jasper opens `dish/index.php?spot_id=14` | – | *Nasi Kandar Ayam Madu* RM 9.50 and *Maggi Goreng Mamak* RM 6.50 (+ any others in seed), spot name as title | | Pending implementation |
| DSH-16 | B2 | Spot with no dishes | Open for a new `TEST-FSP` spot before DSH-01 | – | "No dishes yet"; admin sees *Add dish* button | | Pending implementation |
| DSH-17 | B2 | Bad spot_id | `?spot_id=abc`, `?spot_id=999999`, no param | – | "Not found" (GEN-03) | | Pending implementation |
| DSH-18 | B2 | Admin-only buttons | View as Jasper, then admin | – | Edit/Delete only for admin | | Pending implementation |

## Update – dish/edit.php?id= (admin)

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| DSH-19 | B2 | Admin edits dish | Admin opens `dish/edit.php?id=<DSH-01>`; form pre-filled; save | Price `9.00`, description `TEST-DSH extra sambal` | Saved; `updated_at` changes | | Pending implementation |
| DSH-20 | B2 | Rename to an existing dish of the same spot | Rename DSH-01 dish to another dish name of that spot | – | Friendly duplicate message (23505) | | Pending implementation |
| DSH-21 | B2 | Same validation as create | Repeat DSH-04 … DSH-13 on edit | – | Same messages; dish unchanged | | Pending implementation |
| DSH-22 | B2 | Normal user blocked | Jasper opens `dish/edit.php?id=<any>` and forges POST | – | 403; unchanged | | Pending implementation |
| DSH-23 | B2 | Bad id | `dish/edit.php?id=abc`, `?id=999999` | – | "Not found" | | Pending implementation |
| DSH-24 | B2 | spot_id cannot be changed by tampering | DevTools: add/change hidden `spot_id` to `1` | – | Dish stays with its original spot (or the change is validated) | | Pending implementation |

## Delete (admin)

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| DSH-25 | B2 | Admin deletes dish | Admin presses *Delete* on DSH-01 dish, confirms | – | Row deleted; photo file removed (`delete_uploaded_image`); list updated | | Pending implementation |
| DSH-26 | B2 | Normal user cannot delete | Jasper POSTs delete | – | 403; unchanged | | Pending implementation |
| DSH-27 | B2 | Delete is POST + CSRF | GEN-01, GEN-04 | – | 419 / GET does nothing | | Pending implementation |

## Integration

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| DSH-I01 | B2 → C1 | Top dish on swipe card | Test session whose deck contains the `TEST-FSP` spot with DSH-01 dish | – | Swipe card shows the dish name and price | | Pending implementation |
| DSH-I02 | B2 → C1 | Dish on "It's a Match!" screen | Match on spot 14 (or a test spot) | – | `session/match.php?id=…` shows its signature dish(es) | | Pending implementation |
| DSH-I03 | B2 → B1 | Dishes on spot page | Open `foodspot/view.php?id=14` | – | Same dishes as DSH-15 | | Pending implementation |
| DSH-I04 | B1 → B2 | Deleting a spot deletes its dishes | a) Admin deletes a `TEST-FSP` spot with dishes that was **never swiped or reviewed**.<br>b) Repeat with a spot that **was** swiped once | – | a) Hard delete: its `signature_dishes` rows cascade-deleted (`ON DELETE CASCADE`) and dish photo files removed.<br>b) Soft delete (PR #7): spot `is_active = FALSE`, dishes kept but no longer shown to users | | Pending implementation |

**Clean-up:** delete `TEST-DSH` dishes (DSH-25) and the `TEST-FSP` spots used.
