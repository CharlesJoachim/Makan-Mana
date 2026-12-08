# Module A1 – User Profile (Jasper)

**Tables:** `users`, `user_dietary` (+ lookup `dietary_options`)

| CRUD | Page | What it does |
|------|------|--------------|
| Create | `auth/register.php` (shared) | New account |
| Read | `profile/index.php` | My avatar, name, email, bio, dietary chips, number of groups and reviews |
| Read (admin) | `profile/index.php?user_id=5`, `profile/users.php` | Admin views any user's profile; list + search of all users |
| Update | `profile/edit.php` | Form 1: name, email, bio, avatar (`save_uploaded_image('avatar','avatars',$errors)`), dietary chips. Form 2: change password (current password must be correct) |
| Delete | `profile/delete.php` | Delete my account (POST + CSRF + password + "I understand" tick), then log out |

Helpers shared by these pages: `profile/profile_functions.php`.
Extra styles/script: `assets/css/profile.css`, `assets/js/profile.js` (avatar preview, delete confirm).

**Validation (server side):** name 2–80 chars, valid email ≤ 120 chars and not used by another
account, bio ≤ 160 chars, dietary ids must exist in `dietary_options`, photo JPG/PNG/WEBP ≤ 2 MB,
new password 8–72 chars and confirmed, current password checked with `password_verify()`.

**Dietary chips:** load `SELECT * FROM dietary_options ORDER BY sort_order`, render with the
`.chip` pattern from `demo/lobby.php`. To save: `DELETE FROM user_dietary WHERE user_id = ?`
then insert one row per ticked chip (inside a transaction, together with the `users` update).

**Deleting an account – what happens to the data**

| Data | What happens | How |
|------|--------------|-----|
| dietary needs, memberships, session participation, swipes, reviews | deleted | `ON DELETE CASCADE` |
| food spots I added, sessions I started | kept, creator becomes empty | `ON DELETE SET NULL` |
| groups I own with other members | handed over to the member who joined first | `UPDATE friend_groups SET owner_id` before the delete |
| groups I own where I am alone | deleted | `ON DELETE CASCADE` |
| my avatar file | deleted | `delete_uploaded_image()` |
| the last admin account | cannot be deleted | checked in `delete.php` |

**Integration:** Module C reads `user_dietary` to hide spots that don't suit a session's members;
the group lobby shows each member's needs ("No beef").
