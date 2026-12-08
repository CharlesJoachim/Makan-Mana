# Module A2 – Friend Group (Jasper)

**Tables:** `friend_groups`, `group_members`

| CRUD | Page (suggested) | What it does |
|------|------------------|--------------|
| Create | `group/create.php` | New group; generate a 6-char `invite_code` (A–Z, 0–9, retry if taken); insert owner into `group_members` too |
| Read | `group/index.php`, `group/view.php?id=` | My groups; group lobby (copy layout from `demo/lobby.php`) |
| Update | `group/edit.php` | Rename (owner only); invite = `group/join.php?code=XXXXXX`; remove member (owner only) |
| Delete | `group/delete.php`, `group/leave.php` | Owner deletes group (cascades sessions); member leaves |

**Unique feature – QR / link invite:** invite link = `absolute_url('group/join.php?code=' . $code)`.
Draw it as a QR code in the browser (e.g. a small JS QR library, or an `<img>` from a free QR API).
When testing on phones, open the site via the laptop IP so the link works for friends (see main README).

**Always check membership** before showing a group:
`SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?`.

**Integration:** Module C creates `swipe_sessions` for a group and adds its members as participants.
