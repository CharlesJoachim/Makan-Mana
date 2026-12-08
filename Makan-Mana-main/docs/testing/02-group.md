# Module A2 – Friend Group (Jasper)

**Tables:** `friend_groups`, `group_members`
**Pages:** `group/index.php`, `group/create.php`, `group/view.php?id=`, `group/edit.php?id=`,
`group/invite.php?id=` (QR, see [07-qr-invite.md](07-qr-invite.md)), `group/join.php` (`?code=` optional),
POST actions for delete / leave / remove member (suggested `group/delete.php`, `group/leave.php`).

> **Page status:** group CRUD (`create`, `view`, `edit`, `delete`, `leave`, `remove_member`) = PR #3; `join.php` / `invite.php` = PR #2, not merged when this plan was written.
> Cases marked **Pending implementation** (or blank for foundation pages): replace with the real result after the merge.

**Roles in this module:** *owner* = `friend_groups.owner_id`; *member* = has a `group_members` row;
*outsider* = logged in but not a member. Seed: group 1 owner **Siaw**, group 2 owner **Jasper**.

## Create – group/create.php

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| GRP-01 | A2 | Create a group | Log in as Charles, open `group/create.php`, submit | Name `TEST-GRP Makan Squad` | Redirect to `group/view.php?id=<new>`; `friend_groups` row with `owner_id = 3`; Charles also inserted into `group_members` | | Pending implementation |
| GRP-02 | A2 | Invite code generated | After GRP-01 check the row | – | `invite_code` is 6 chars, only `A–Z` / `0–9` (CHECK `^[A-Z0-9]{6}$`), different from `CNM225` / `TAR8JB` | | Pending implementation |
| GRP-03 | A2 | Name required | Submit empty | Name blank | *"Group name is required."*; nothing inserted | | Pending implementation |
| GRP-04 | A2 | Name too short | Submit | `TE` | *"Group name must be between 3 and 60 characters."* | | Pending implementation |
| GRP-05 | A2 | Name too long (`VARCHAR(60)`) | Submit | 61 × `a` | *"Group name must be between 3 and 60 characters."* | | Pending implementation |
| GRP-06 | A2 | Two groups with the same name are allowed | Create `TEST-GRP Makan Squad` again | Same name | Second group created with a different `invite_code` (names are not unique, codes are) | | Pending implementation |

## Read – group/index.php, group/view.php

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| GRP-07 | A2 | My groups list | Log in as Charles, open `group/index.php` | – | Shows *Weekend Lunch Gang*, *FOCS Study Buddies* and the `TEST-GRP` groups; each with member count | | Pending implementation |
| GRP-08 | A2 | Only my groups listed | Log in as Miguel, open `group/index.php` | – | Only *Weekend Lunch Gang* (Miguel is not in group 2) | | Pending implementation |
| GRP-09 | A2 | Empty state | Log in as a new `TEST-GRP` user with no groups | – | Friendly "no groups yet" message with links to Create / Join | | Pending implementation |
| GRP-10 | A2 | View group as member | Log in as Jasper, open `group/view.php?id=1` | – | Lobby-style page: group name, invite code `CNM225`, 4 member rows (Siaw marked owner), dietary chips (Miguel *No beef*), list of sessions | | Pending implementation |
| GRP-11 | A2 | Outsider cannot view | Log in as Aisyah, open `group/view.php?id=1` | – | Access refused (403 or redirect with flash error); member list not shown | | Pending implementation |
| GRP-12 | A2 | Bad id | Open `group/view.php?id=abc`, `?id=999999` | – | "Group not found" (see GEN-03); no PHP/SQL error | | Pending implementation |

## Update – group/edit.php, remove member

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| GRP-13 | A2 | Owner renames group | Charles opens `group/edit.php?id=<TEST-GRP>`, saves | `TEST-GRP Makan Squad 2` | Flash success; new name in `group/index.php`; `updated_at` changes | | Pending implementation |
| GRP-14 | A2 | Rename validation | Save | Name `ab` | *"Group name must be between 3 and 60 characters."*; old name kept | | Pending implementation |
| GRP-15 | A2 | Member cannot open edit | Log in as Jasper, open `group/edit.php?id=1` (owner is Siaw) | – | Access refused; no edit form | | Pending implementation |
| GRP-16 | A2 | Member cannot rename via forged POST | As Jasper, POST the edit form for group 1 (copy the form from a group Jasper owns and change the id) | `id=1` | Refused; group 1 name unchanged | | Pending implementation |
| GRP-17 | A2 | Owner removes a member | Add `TEST-GRP` user to Charles's test group, then Charles presses *Remove* on that member | – | `group_members` row deleted; member list updated; removed user no longer sees the group | | Pending implementation |
| GRP-18 | A2 | Member cannot remove others | As a non-owner member POST remove for another member | – | Refused; row kept | | Pending implementation |
| GRP-19 | A2 | Owner cannot remove themself | Owner presses *Remove* on own row (or forges the POST) | – | Refused with message (owner must delete the group instead) | | Pending implementation |
| GRP-20 | A2 | Admin role does not grant group ownership | Log in as admin, open `group/edit.php?id=1` | `admin@makanmana.test` | Refused (admins manage food spots/dishes, not other people's groups) – unless the team decides admins can moderate groups; record the decision | | Pending implementation |

## Join – group/join.php (manual code)

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| GRP-21 | A2 | Join with valid code | Log in as a `TEST-GRP` user, open `group/join.php`, type code, submit | Code of the `TEST-GRP` group | `group_members` row inserted; redirect to `group/view.php?id=…` | | Pending implementation |
| GRP-22 | A2 | Lower-case code accepted | Submit | Code in lower case, e.g. `abc123` for `ABC123` | Joined (code upper-cased before lookup) | | Pending implementation |
| GRP-23 | A2 | Unknown code | Submit | `ZZZZZ9` | Error *"Invite code not found"* (or similar); nothing inserted | | Pending implementation |
| GRP-24 | A2 | Wrong format | Submit | `12`, `ABC-12`, `ABCDEFG` | Format error (6 letters/digits); no DB error | | Pending implementation |
| GRP-25 | A2 | Already a member | Jasper joins with `CNM225` | `CNM225` | Message "You are already in this group"; no duplicate (PK `(group_id, user_id)`) and no SQL error | | Pending implementation |

## Delete – delete group / leave group

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| GRP-26 | A2 | Member leaves | `TEST-GRP` member presses *Leave group*, confirms | – | Their `group_members` row deleted; group gone from their `group/index.php`; other members unaffected | | Pending implementation |
| GRP-27 | A2 | Owner cannot "leave" | Owner presses *Leave* (or forges POST) | – | Refused with message to delete or (if built) transfer the group | | Pending implementation |
| GRP-28 | A2 | Owner deletes group | Charles deletes `TEST-GRP Makan Squad 2`, confirms | – | Group removed; `group_members` rows cascade-deleted | | Pending implementation |
| GRP-29 | A2 | Member cannot delete | Jasper POSTs delete for group 1 | `id=1` | Refused; seed group 1 still exists | | Pending implementation |
| GRP-30 | A2 | Delete / leave are POST + CSRF | Run GEN-01 and GEN-04 | – | 419 without token; GET does nothing | | Pending implementation |

## Integration

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| GRP-I01 | A2 → C1 | Start a session from the group | Group page → *Start session* | – | Opens `session/create.php?group_id=<id>`; new session lists **all current members** as `session_participants` | | Pending implementation |
| GRP-I02 | A2 → C1 | Only members can start a session | Aisyah opens `session/create.php?group_id=1` | – | Refused (not a member of group 1) | | Pending implementation |
| GRP-I03 | A2 → C1 | Deleting a group deletes its sessions | Test group with one session + swipes; owner deletes the group | – | `swipe_sessions`, `session_participants`, `swipes` for that group removed (cascade); reviews linked to it keep the row but `session_id` becomes NULL | | Pending implementation |
| GRP-I04 | A2 → A1 | Member list shows profile data | View test group | – | Each member shows current name, avatar/initials and dietary chips from `user_dietary` | | Pending implementation |
| GRP-I05 | A2 → C1 | Member who left is not in new sessions | Member leaves (GRP-26), owner creates a new session | – | The member who left is not a participant of the new session | | Pending implementation |

**Clean-up:** delete all `TEST-GRP …` groups (GRP-28) and the `TEST-GRP` user accounts.
