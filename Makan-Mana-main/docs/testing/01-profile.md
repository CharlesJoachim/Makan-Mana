# Module A1 – User Profile (Jasper)

**Tables:** `users`, `user_dietary`, lookup `dietary_options`
**Pages:** `auth/register.php`, `auth/login.php`, `auth/logout.php` (built in the foundation),
`profile/index.php`, `profile/edit.php`, delete-account action (POST, suggested `profile/delete.php`).

> **Page status:** `auth/*` = in the foundation (PR #1). Profile pages (`profile/index.php`, `edit.php`, `delete.php`, admin `users.php`) = PR #6, not merged when this plan was written.
> Cases marked **Pending implementation** (or blank for foundation pages): replace with the real result after the merge.

Columns *Actual result* and *Status* are left blank for the tester (see [README](README.md#1-how-to-read-the-tables)).

## Create – register (auth/register.php)

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| PRF-01 | A1 | Register a new account | 1. Log out<br>2. Open `auth/register.php`<br>3. Fill the form, submit | Name `TEST-PRF Alice`, email `test-prf-alice@makanmana.test`, password `password123` | Account created (`users` row, `role = 'user'`), logged in, redirected to `home.php` with a green flash | | |
| PRF-02 | A1 | Name required | Submit register with empty name | Name ` ` (blank) | *"Name is required."* under the name field; no row inserted | | |
| PRF-03 | A1 | Name too short | Submit register | Name `A` | *"Name must be between 2 and 80 characters."* | | |
| PRF-04 | A1 | Name too long | Submit register | Name = 81 × `a` | *"Name must be between 2 and 80 characters."* | | |
| PRF-05 | A1 | Invalid email | Submit register | Email `test-prf@` | *"Email is not a valid email address."* | | |
| PRF-06 | A1 | Duplicate email (case-insensitive, index `users_email_unique`) | Submit register with an email that already exists in a different case | Email `JASPER@makanmana.test` | Friendly "email already registered" error; no second row; no SQL error shown | | |
| PRF-07 | A1 | Password too short | Submit register | Password `pass12` (6 chars) | *"Password must be between 8 and 72 characters."* | | |
| PRF-08 | A1 | Password stored as hash | After PRF-01, check the row in Supabase SQL editor: `SELECT password_hash FROM users WHERE email = 'test-prf-alice@makanmana.test'` | – | Value starts with `$2y$`; plain `password123` is not stored | | |

## Read – login and view profile

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| PRF-09 | A1 | Log in with a demo account | Open `auth/login.php`, submit | `jasper@makanmana.test` / `password123` | Redirect to `home.php`, flash *"Welcome back, Jasper!"* | | |
| PRF-10 | A1 | Wrong password | Submit login | `jasper@makanmana.test` / `wrongpass` | *"Wrong email or password."*; not logged in | | |
| PRF-11 | A1 | Empty login fields | Submit login with both fields blank | – | *"Email is required."* and *"Password is required."* | | |
| PRF-12 | A1 | Logout | Click logout | – | Session cleared; opening `profile/index.php` now redirects to `auth/login.php` | | |
| PRF-13 | A1 | View own profile | Log in as Aisyah, open `profile/index.php` | `aisyah@makanmana.test` | Shows name *Aisyah*, email, bio *"Halal food hunter."*, initials avatar (no photo), dietary chips **Halal** and **Nut allergy** | | Pending implementation |
| PRF-14 | A1 | Profile with no dietary needs | Log in as Jasper, open `profile/index.php` | `jasper@makanmana.test` | Shows *"No dietary needs"* (no `user_dietary` rows) | | Pending implementation |
| PRF-15 | A1 | Profile requires login | Log out, open `profile/index.php` | – | Redirect to `auth/login.php` | | |

## Update – profile/edit.php

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| PRF-16 | A1 | Edit name and bio | Log in as `TEST-PRF Alice`, open `profile/edit.php`, change fields, save | Name `TEST-PRF Alice B`, bio `TEST-PRF loves laksa` | Flash success; `profile/index.php` shows new values; `users.updated_at` changes | | Pending implementation |
| PRF-17 | A1 | Bio too long (column `bio VARCHAR(160)`) | Save edit form | Bio = 161 characters | Length error under bio; nothing saved | | Pending implementation |
| PRF-18 | A1 | Name blank on edit | Save edit form | Name blank | *"Name is required."* | | Pending implementation |
| PRF-19 | A1 | Upload avatar (JPG) | Choose a photo, save | `avatar.jpg` 500 KB | Saved as `uploads/avatars/<random>.jpg` in `users.avatar_path`; photo shown instead of initials | | Pending implementation |
| PRF-20 | A1 | Avatar too big | Choose a photo, save | `big.jpg` 3 MB | *"Photo must be 2 MB or smaller."*; old avatar kept | | Pending implementation |
| PRF-21 | A1 | Avatar wrong type | Choose a file, save | `notes.pdf` renamed to `notes.jpg` | *"Only JPG, PNG or WEBP photos are allowed."* (MIME is checked, not the extension) | | Pending implementation |
| PRF-22 | A1 | Tick dietary chips | Tick **Vegetarian** and **No pork**, save | – | `user_dietary` has exactly rows (user, 2) and (user, 5); chips shown orange-outlined as selected when the page is reopened | | Pending implementation |
| PRF-23 | A1 | Untick all chips | Untick everything, save | – | All `user_dietary` rows for the user deleted; profile shows *"No dietary needs"* | | Pending implementation |
| PRF-24 | A1 | Tampered dietary id | DevTools: change a chip checkbox value to `99`, save | `dietary_id = 99` | Validation error (*"Please choose a valid …"*) or value ignored; no FK error page; existing needs unchanged (transaction rolled back) | | Pending implementation |
| PRF-25 | A1 | Change password – wrong current password | Fill change-password section | Current `wrongpass`, new `newpass123` | Error on current password; hash unchanged | | Pending implementation |
| PRF-26 | A1 | Change password – success | Fill change-password section, log out, log in with new password | Current `password123`, new `newpass123` | Login with `newpass123` works, `password123` fails | | Pending implementation |
| PRF-27 | A1 | Change email to one already used | Edit email | `siaw@makanmana.test` | Friendly duplicate-email error; nothing saved | | Pending implementation |
| PRF-28 | A1 | Cannot edit another user's profile | Edit form has no `user_id` field; DevTools: add hidden `user_id=2` and submit as Alice | `user_id=2` | Only Alice's own row (`current_user_id()`) is changed; Jasper unchanged | | Pending implementation |
| PRF-29 | A1 | Role cannot be raised by the form | DevTools: add `role=admin` to the edit form, submit | `role=admin` | `users.role` stays `user`; admin pages still return 403 | | Pending implementation |

## Delete – delete my account

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| PRF-30 | A1 | Delete account needs correct password | Press *Delete account*, enter password | `wrongpass` | Error; account still exists | | Pending implementation |
| PRF-31 | A1 | Delete account | Press *Delete account*, enter password, confirm | `TEST-PRF Alice` / `newpass123` | Logged out, flash message; `users` row gone; login with that email fails | | Pending implementation |
| PRF-32 | A1 | Delete is POST + CSRF | Run GEN-01 and GEN-04 on the delete action | – | 419 without token; GET does nothing | | Pending implementation |

## Integration

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| PRF-I01 | A1 → A2 | Dietary chips appear in the group page | 1. User `TEST-PRF Bob` ticks **No beef**<br>2. Bob joins a `TEST-PRF` group<br>3. Owner opens `group/view.php?id=…` | – | Bob's row shows the *No beef* chip | | Pending implementation |
| PRF-I02 | A1 → C1 | Dietary needs shown in the session lobby | Bob is a participant of a `TEST-PRF` session; open `session/lobby.php?id=…` | – | Bob's member row shows *No beef* (like Miguel in the Figma lobby) | | Pending implementation |
| PRF-I03 | A1 → C1 | Halal need filters the swipe deck | User with **Halal** in a session; open `session/swipe.php?id=…` and swipe through the whole deck | Aisyah-style user | No card with `halal_status = 'non_halal'` (e.g. spots 15, 16, 21, 28, 29, 30, 31, 34, 35) appears | | Pending implementation |
| PRF-I04 | A1 → A2/C | Account delete cascades | User `TEST-PRF Carol` owns group `TEST-PRF Carol group` with a session and a review; delete Carol's account | – | Group, its `group_members`, `swipe_sessions`, `session_participants`, `swipes` and Carol's `visit_reviews` all removed (FK `ON DELETE CASCADE`); other users' data and seed data untouched | | Pending implementation |
| PRF-I05 | A1 → all | Name change shows everywhere | Rename `TEST-PRF Bob` → `TEST-PRF Bobby` | – | New name appears in group member list, lobby, review list (no copy of the name is stored elsewhere) | | Pending implementation |

**Clean-up:** delete every `TEST-PRF …` account through PRF-31 (or ask the module owner).
