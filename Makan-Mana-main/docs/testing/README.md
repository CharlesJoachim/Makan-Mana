# Makan Mana? – Test Plan

This folder is the **test plan for the assignment report**. Each file is a table of test cases
that a tester fills in while clicking through the app. Copy the tables into the report and fill in
the two blank columns (**Actual result**, **Status**).

| File | Module / feature | Owner |
|------|------------------|-------|
| [01-profile.md](01-profile.md) | A1 User Profile (+ register / login) | Jasper |
| [02-group.md](02-group.md) | A2 Friend Group | Jasper |
| [03-foodspot.md](03-foodspot.md) | B1 Food Spot | Charles |
| [04-dish.md](04-dish.md) | B2 Signature Dish | Charles |
| [05-session.md](05-session.md) | C1 Swipe Session | Siaw |
| [06-review.md](06-review.md) | C2 Visit Review | Siaw |
| [07-qr-invite.md](07-qr-invite.md) | Unique feature A – QR / link invite | Jasper |
| [08-wheel.md](08-wheel.md) | Unique feature B – Spin the Wheel | Charles |
| [09-map.md](09-map.md) | Unique feature B – Map view (Leaflet / OpenStreetMap) | Charles |
| [10-match-engine.md](10-match-engine.md) | Unique feature C – Match engine + AJAX polling | Siaw |

The cases are based on the shared URL contract (see the main [README](../../README.md)) and the real
table/column names in [`database/migrations/001_schema.sql`](../../database/migrations/001_schema.sql).

---

## 1. How to read the tables

| Column | Meaning |
|--------|---------|
| **ID** | `PRF-xx` profile, `GRP-xx` group, `FSP-xx` food spot, `DSH-xx` dish, `SES-xx` session, `REV-xx` review, `QR-xx`, `WHL-xx`, `MAP-xx`, `MTC-xx`. IDs ending in **`-Ixx`** are *integration* cases (they cross two or more modules). |
| **Module** | A1, A2, B1, B2, C1, C2, or the unique feature. |
| **Steps** | What the tester does, in order. "Log in as X" = use the demo account below. |
| **Test data** | Exact values to type. New data always starts with `TEST-` so it is easy to find and delete. |
| **Expected result** | What should happen. Error texts are copied from `includes/validation.php` / `includes/upload.php` / `includes/csrf.php` / `includes/auth.php`. |
| **Actual result** | **Blank** – write what really happened (add a screenshot number for the report). |
| **Status** | Fill in **Pass**, **Fail** or **Blocked**. Cases marked **Pending implementation** are for pages that were still being built when this plan was written – replace the marker with the real result once the page exists. |

**Case categories** used in each file: *CRUD* (create/read/update/delete happy path), *Validation*
(bad input → error message, nothing saved), *Permission* (admin vs user, owner vs member, not logged
in), *Security* (CSRF, bad ids, XSS), *Integration* (data shared with other modules).

### General checks that apply to every POST form

Every create / edit / delete form in every module must pass these. They are listed once here instead of
in every file – tick them per module in the report.

| ID | Check | How to test | Expected result |
|----|-------|-------------|-----------------|
| GEN-01 | CSRF token required | Open the form, use browser DevTools to delete the hidden `csrf_token` input (or change its value), submit | HTTP **419** and the text *"Your form expired. Please go back, refresh the page and try again."*; nothing saved |
| GEN-02 | Login required | Log out, paste the page URL | Redirected to `auth/login.php` |
| GEN-03 | Bad id in URL | Open `…?id=abc`, `…?id=-1`, `…?id=999999`, `…?id=` | Friendly "not found" message or redirect with flash error – **no PHP warning / SQL error** shown |
| GEN-04 | Delete / update only by POST | Paste a delete URL in the address bar (GET) | Nothing is deleted (page refuses or shows confirm form) |
| GEN-05 | Output is escaped | Save a text field as `TEST-<b>bold</b><script>alert(1)</script>` | Text shown literally (`<b>` visible), no bold, no alert popup |
| GEN-06 | Old input kept on error | Submit a form with one wrong field | Other fields keep what was typed; error shown under the wrong field (`.field-error`) |
| GEN-07 | Success feedback | Submit a valid form | Redirect + green flash message; refreshing the page does **not** submit again |
| GEN-08 | Mobile layout | Open the page at 375 px width (DevTools device mode or a phone) | No horizontal scrolling, buttons reachable, bottom nav visible |

---

## 2. Test accounts and seed data

All demo accounts use the password **`password123`** (see `database/seeds/001_demo_data.sql`).

| user_id | Email | Role | Dietary needs | Groups |
|---------|-------|------|---------------|--------|
| 1 | `admin@makanmana.test` | **admin** | – | – |
| 2 | `jasper@makanmana.test` | user | – | member of group 1, **owner** of group 2 |
| 3 | `charles@makanmana.test` | user | – | member of groups 1 and 2 |
| 4 | `siaw@makanmana.test` | user | – | **owner** of group 1 |
| 5 | `miguel@makanmana.test` | user | No beef | member of group 1 |
| 6 | `aisyah@makanmana.test` | user | Halal, Nut allergy | member of group 2 |

| Seed item | Details |
|-----------|---------|
| Group 1 *Weekend Lunch Gang* | invite code `CNM225`, owner Siaw, members Siaw, Jasper, Charles, Miguel |
| Group 2 *FOCS Study Buddies* | invite code `TAR8JB`, owner Jasper, members Jasper, Aisyah, Charles |
| Session 1 *Saturday lunch* | group 1, status `lobby`, max price 2, Siaw "Choosing…", the other 3 Ready (3 of 4 ready) |
| Session 2 *Friday supper* | group 1, `matched`, spot 14 *Restoran Nasi Kandar Bistari* |
| Session 3 *Lunch after class* | group 2, `matched`, halal only, spot 33 *Kopi Kampus Cafe* |
| Food spots | 40 spots (ids 1–40); non-halal ones: 15, 16, 21, 28, 29, 30, 31, 34, 35 |
| Reviews | spot 14 has 3 reviews (avg 4.3), spot 33 has 2 (avg 4.5), spot 1 has 1 (avg 3.0) |

**Rules for testers (the database is shared and live):**
- Never edit or delete seed rows (ids above). Create your own `TEST-<module>` rows and use those.
- Delete everything you created when you finish (through the app's delete pages, or ask the module owner).
- Tests that change seed data (e.g. marking ready in session 1) must be put back afterwards, or done on
  a `TEST-` session instead.

---

## 3. Multi-phone demo test over a hotspot

The match engine needs **2–4 phones at the same time**. Campus Wi-Fi usually blocks phone-to-laptop
traffic, so use a **phone hotspot**.

### 3.1 What you need

- 1 laptop with PHP 8 + `pdo_pgsql` (XAMPP or a portable PHP) and the project folder.
- The database password file (`.env.supabase`, see main README §3) – the laptop needs **internet**
  because the database is on Supabase.
- 1 phone that shares its mobile data as a hotspot (**Phone H**), plus 2–3 other phones (or Phone H itself
  can also be a player).
- A different demo account per phone (e.g. Siaw, Jasper, Charles, Miguel = group 1).

### 3.2 Set-up steps

| Step | Do this | Check |
|------|---------|-------|
| 1 | On **Phone H** turn on *Personal hotspot / Mobile hotspot*. Note the name and password. | Hotspot icon on |
| 2 | Connect the **laptop** and **every other phone** to that hotspot. | All show the same Wi-Fi name |
| 3 | On the laptop open Command Prompt → `ipconfig` → find the *Wireless LAN adapter Wi-Fi* section → **IPv4 Address** (usually `172.20.10.x` on iPhone hotspots, `192.168.43.x` / `10.x.x.x` on Android). | Write it down, e.g. `192.168.43.57` |
| 4 | Windows: *Settings → Network & internet → Wi-Fi → (hotspot name) → Network profile type = **Private***. | Private |
| 5 | Start the server so it listens on all network cards. **XAMPP:** start Apache. **Portable PHP:** in the project folder run `php -S 0.0.0.0:8000` | Laptop browser opens `http://localhost:8000/` (or `http://localhost/makan-mana/`) |
| 6 | Allow it through the firewall: when Windows asks, tick **Private networks** → *Allow*. If it never asked: *Windows Security → Firewall & network protection → Allow an app through firewall* → tick `httpd.exe` (XAMPP) or `php.exe` for Private. | – |
| 7 | On each phone's browser open `http://<laptop-IP>:8000/` (portable PHP) or `http://<laptop-IP>/makan-mana/` (XAMPP). | Login page appears |
| 8 | Check the database is reachable: log in on the laptop with `admin@makanmana.test`; the food spot list should show 40 spots. | Spots visible |
| 9 | Log in on each phone with a **different** account. | Each phone shows its own name on the profile page |

**Troubleshooting**

| Problem | Fix |
|---------|-----|
| Phone shows "site can't be reached" | Firewall (step 6); network not Private (step 4); wrong IP – run `ipconfig` again (the IP changes when you reconnect); used `127.0.0.1` instead of the laptop IP in step 5 |
| Laptop page loads but shows a database error | Laptop has no internet through the hotspot (check mobile data), or the `.env.supabase` file is missing. IPv4-only network → use the Session pooler lines from main README §3 |
| Two phones are logged in as the same person | Each phone browser keeps its own cookie. Log out and log in with another account, or use a private/incognito tab |
| QR code opens `localhost` on the phone | You opened the invite page on the laptop via `localhost`. Re-open it via `http://<laptop-IP>:8000/` and generate the QR again (see QR-I01) |
| Polling looks frozen | Phone screen locked / browser in background pauses JavaScript timers – keep the page open in front |

### 3.3 Demo script (end-to-end integration test)

Run this once before the presentation and once **during** it. It touches all 6 modules and all 4 unique
features. Use four phones: **P1 = Siaw**, **P2 = Jasper**, **P3 = Charles**, **P4 = Miguel**.
Use a new `TEST-DEMO` group so seed data stays untouched.

| ID | Step | Phone | Expected result | Actual result | Status |
|----|------|-------|-----------------|---------------|--------|
| DEMO-01 | Log in, open `profile/edit.php`, tick dietary chip **No pork**, save | P1 | Flash "saved"; `profile/index.php` shows the *No pork* chip | | Pending implementation |
| DEMO-02 | Open `group/create.php`, create group `TEST-DEMO Gang` | P1 | Redirect to `group/view.php?id=…`; P1 listed as owner/member | | Pending implementation |
| DEMO-03 | Open `group/invite.php?id=…` (page opened via the laptop IP) | P1 | QR code + link `http://<laptop-IP>:8000/group/join.php?code=XXXXXX` | | Pending implementation |
| DEMO-04 | Scan the QR with the camera app and open the link; press Join | P2, P3, P4 | Each joins; `group/view.php` on P1 (after refresh) lists 4 members with their dietary chips (Miguel: *No beef*) | | Pending implementation |
| DEMO-05 | Open `foodspot/index.php` and `foodspot/map.php` | P3 | List shows spots with average rating; map shows markers around Segamat | | Pending implementation |
| DEMO-06 | From the group page start a session: `session/create.php?group_id=…`, title `TEST-DEMO lunch`, max price `$$`, Halal only off | P1 | Redirect to `session/lobby.php?id=…`, status lobby, "0 of 4 ready", everyone "Choosing…" | | Pending implementation |
| DEMO-07 | Everyone opens the lobby (link from group page / `session/index.php`) and presses **I'm ready** one by one | P1–P4 | Within ~2 s every phone updates the green **Ready** pill and the count "1 of 4 … 4 of 4 ready" without reloading | | Pending implementation |
| DEMO-08 | When the last person presses ready the session starts swiping automatically (no Start button) | P1–P4 | All phones go to `session/swipe.php?id=…`; cards show photo, name, price, halal badge, top dish, rating. dietary rules respected: P1 *No pork* → only halal / muslim-friendly spots or spots tagged *No pork*; P4 (Miguel) *No beef* → only spots tagged *No beef* | | Pending implementation |
| DEMO-09 | Agree beforehand on one spot. Everyone swipes **left** on other cards and **right** on that spot | P1–P4 | When the **last** person swipes right, within ~2 s **"It's a Match!"** appears on **all 4 phones** with the same spot and its signature dish | | Pending implementation |
| DEMO-10 | Press "Spin the Wheel" instead (repeat with a new session where nobody matches, or from the match/lobby page): `wheel/index.php?session_id=…` | P3 | Wheel shows the (up to 8) spots the group swiped right on most, or 8 random filter-matching spots if nobody swiped right; it spins and lands on one; *Let's go here!* saves it as the session's match (status `matched`) | | Pending implementation |
| DEMO-11 | Open the match page `session/match.php?id=…` → **Write a review** → `review/create.php?spot_id=…&session_id=…`, rating 5, comment `TEST-DEMO tasty` | P2 | Review saved; `review/index.php` lists it | | Pending implementation |
| DEMO-12 | Open `foodspot/view.php?id=<matched spot>` | P3 | Average rating and review count now include the new review | | Pending implementation |
| DEMO-13 | Clean up: P2 deletes the review, P1 deletes `TEST-DEMO Gang` (cascades the session, participants, swipes) | P1, P2 | Group gone from `group/index.php` on all phones; seed data unchanged | | Pending implementation |

**Timing check for the report:** with a stopwatch, measure the time between the last right swipe and
"It's a Match!" on the slowest phone. Expected: **≤ 3 s** (poll interval 2 s + network).
