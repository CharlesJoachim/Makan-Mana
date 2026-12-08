# Unique feature A – QR / link invite (Jasper)

**Pages:** `group/invite.php?id=` (shows QR + copyable link), `group/join.php?code=XXXXXX`.
**Data:** `friend_groups.invite_code` (CHAR(6), `^[A-Z0-9]{6}$`, unique), `group_members`.
Invite link = `absolute_url('group/join.php?code=' . $code)` – it uses the host the page was opened with.

> **Page status:** `group/invite.php` and `group/join.php` = PR #2, not merged when this plan was written.
> Cases marked **Pending implementation** (or blank for foundation pages): replace with the real result after the merge.

Needs at least **2 devices** (laptop + phone, or 2 phones) on the same hotspot – see [README §3](README.md#3-multi-phone-demo-test-over-a-hotspot).

| ID | Module | Description | Steps | Test data | Expected result | Actual result | Status |
|----|--------|-------------|-------|-----------|-----------------|---------------|--------|
| QR-01 | QR | Owner sees invite page | Owner of a `TEST-QR` group opens `group/invite.php?id=<id>` | – | Big QR code, the 6-char code in text, the full link and a *Copy link* button | | Pending implementation |
| QR-02 | QR | Member can also invite | Non-owner member opens the invite page | – | Same page shown (or refused if the team decided owner-only – record rule) | | Pending implementation |
| QR-03 | QR | Outsider cannot see the code | Aisyah opens `group/invite.php?id=1` | – | Refused; code `CNM225` not shown | | Pending implementation |
| QR-04 | QR | Bad id | `?id=abc`, `?id=999999` | – | "Not found" (GEN-03) | | Pending implementation |
| QR-05 | QR | Link contains the right code | Read the link text | – | Ends with `group/join.php?code=<the group's invite_code>` | | Pending implementation |
| QR-06 | QR | QR decodes to the same link | Scan the QR with a phone camera / Google Lens | – | Decoded URL exactly equals the link shown in QR-05 | | Pending implementation |
| QR-07 | QR | Copy link | Press *Copy link*, paste into a chat app | – | Full link pasted; small "Copied!" message (if built) | | Pending implementation |
| QR-08 | QR | Scan and join (logged in) | Phone logged in as a `TEST-QR` user scans the QR, opens it, presses *Join* | – | Joined; redirected to `group/view.php?id=…`; `group_members` row inserted | | Pending implementation |
| QR-09 | QR | Scan when logged out | Logged-out phone scans the QR | – | Login page; after login the user returns to the join page (code kept) or is told to scan again – record behaviour; no crash | | Pending implementation |
| QR-10 | QR | Join page asks before joining | Open `group/join.php?code=<code>` | – | Shows group name + member count and a *Join* button (POST + CSRF) – opening the link alone does **not** add the user | | Pending implementation |
| QR-11 | QR | Link with bad code | Open `group/join.php?code=ZZZZZ9`, `?code=abc`, `?code=<script>` | – | "Invite code not found / invalid"; code shown escaped; no SQL error | | Pending implementation |
| QR-12 | QR | Link when already a member | Existing member opens the link | – | "You are already in this group" + link to the group; no duplicate row | | Pending implementation |
| QR-13 | QR | Join without code | Open `group/join.php` | – | Empty code form (manual entry, see GRP-21) | | Pending implementation |
| QR-14 | QR | Join is POST + CSRF | GEN-01 on the *Join* button | – | 419; not joined | | Pending implementation |
| QR-I01 | QR → hotspot | Link uses the laptop IP | 1. Open invite page on laptop via `http://localhost:8000/` → note the link.<br>2. Re-open via `http://<laptop-IP>:8000/` | – | 1: link contains `localhost` (won't work on phones – expected).<br>2: link contains the laptop IP and works when scanned from a phone | | Pending implementation |
| QR-I02 | QR → A2 → C1 | Joined member is in the next session | After QR-08 the owner creates a session | – | New member is a participant with their dietary chips in the lobby | | Pending implementation |
| QR-I03 | QR → A2 | New code (if "regenerate code" is built) | Owner regenerates the code | – | Old link/QR shows "code not found"; new QR works | | Pending implementation |

**Clean-up:** delete the `TEST-QR` group and users.
