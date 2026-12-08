# Makan Mana? 🍜

**A group food decision web app using swipe-based voting.**
TAR UMT Johor Branch – Diploma team assignment (due 11 Dec 2026).

Friends join a group, mark their dietary needs, start a swipe session and swipe
food spots near campus. When **everyone** swipes right on the same spot:
**"It's a Match!"** appears live on every phone.

| Member | Modules | Unique feature |
|--------|---------|----------------|
| A – Jasper  | User Profile, Friend Group | QR / link invite |
| B – Charles | Food Spot, Signature Dish | Spin the Wheel + map (Leaflet / OpenStreetMap) |
| C – Siaw    | Swipe Session, Visit Review | Match engine with AJAX polling every 2 s |

**Stack:** plain PHP 8 (no framework), HTML / CSS / vanilla JS (mobile-first),
Supabase PostgreSQL through PDO (`pdo_pgsql`).

---

## 1. Three-tier architecture

| Tier | Where | What |
|------|-------|------|
| Presentation | `includes/header.php`, `footer.php`, `nav.php`, `assets/css/app.css`, `assets/js/`, the HTML part of each page | What the user sees |
| Application logic | PHP at the top of each page + `includes/*.php` helpers | Validation, login checks, match engine |
| Data | `includes/db.php` → Supabase PostgreSQL, `database/` | Tables, foreign keys, seed data |

## 2. Folder structure

```
auth/          login.php, register.php, logout.php         (shared - done)
profile/       Module A1  User Profile       (Jasper)
group/         Module A2  Friend Group       (Jasper)
foodspot/      Module B1  Food Spot          (Charles)
dish/          Module B2  Signature Dish     (Charles)
session/       Module C1  Swipe Session      (Siaw)
review/        Module C2  Visit Review       (Siaw)
demo/          lobby.php  - design system demo (copy its HTML!)
includes/      bootstrap, db, auth, csrf, validation, flash, upload, helpers, layout
config/        config.php (loads the env file)
assets/        css/app.css (design system), js/app.js
database/      migrations/*.sql, seeds/*.sql, migrate.php, README.md (ERD)
uploads/       user photos (not in git)
index.php      -> login or home        home.php -> dashboard
```

Each module folder has a `README.md` explaining its tables, suggested CRUD pages and
how it connects to the other modules. Start there.

## 3. Setup on your laptop (XAMPP)

1. **Install XAMPP** (PHP 8.x) and copy/clone this project to `C:\xampp\htdocs\makan-mana`.
2. **Enable PostgreSQL in PHP.** Open `C:\xampp\php\php.ini` (XAMPP Control Panel →
   Apache → Config → PHP (php.ini)) and remove the `;` in front of these lines:
   ```ini
   extension=pdo_pgsql
   extension=pgsql
   ```
   Also check `extension=fileinfo` and `extension=mbstring` are enabled.
   **Restart Apache.** Check with `C:\xampp\php\php.exe -m` – the list must show `pdo_pgsql`.
   > If Apache fails to start or says `libpq.dll` is missing, make sure
   > `C:\xampp\php\libpq.dll` exists (it ships with XAMPP) and restart XAMPP.
3. **Database password file.** Copy `.env.example` to `.env.supabase` in the project root
   and fill in `SUPABASE_DB_URL` + `SUPABASE_DB_PASSWORD` (ask the team for the values).
   `.env.supabase` is in `.gitignore` – **never commit it or paste it in chat**.
   If the file lives elsewhere (or has another name), copy `config/config.local.example.php`
   to `config/config.local.php` and set the full path there.
   - The direct host `db.<ref>.supabase.co` is **IPv6-only**. If your network is IPv4-only
     (error like *could not translate host name*), add these two lines to the file to use the
     **Session pooler** instead (tested working for our project):
     ```ini
     DB_HOST=aws-0-ap-southeast-1.pooler.supabase.com
     DB_USER=postgres.<project-ref>
     ```
   - Test with `C:\xampp\php\php.exe database\migrate.php --status` – it prints the host and row counts.
4. **Create the tables (already done on our Supabase project – only needed for a new project):**
   ```bash
   cd C:\xampp\htdocs\makan-mana
   C:\xampp\php\php.exe database\migrate.php --seed
   C:\xampp\php\php.exe database\migrate.php --status     # row counts
   ```
5. Open **http://localhost/makan-mana/** and log in with a demo account
   (password `password123` for all):
   `admin@makanmana.test` (admin), `siaw@`, `jasper@`, `charles@`, `miguel@`, `aisyah@makanmana.test`.

**Without XAMPP:** any PHP 8 with `pdo_pgsql` works: `php -S 0.0.0.0:8000` inside the project
folder, then open http://localhost:8000/.

## 4. Testing on your phones (same Wi-Fi)

The match engine is best demoed with 2–4 phones.

1. Connect the laptop and phones to the **same Wi-Fi / hotspot**.
2. Find the laptop's IP: open Command Prompt → `ipconfig` → *IPv4 Address* (e.g. `192.168.1.23`).
3. On each phone open `http://192.168.1.23/makan-mana/` (XAMPP) or
   `http://192.168.1.23:8000/` (`php -S 0.0.0.0:8000`).
4. If it does not load: allow Apache / PHP through **Windows Defender Firewall**
   (Private networks), and make sure the Wi-Fi is set as a *Private* network.
   Campus Wi-Fi often blocks device-to-device traffic – use a phone hotspot instead.
5. Invite links / QR codes use the address you opened the site with, so open it via the IP
   (not `localhost`) before generating a QR code.

## 5. Coding rules for every module

Copy this skeleton for a new page (e.g. `group/create.php`):

```php
<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();                       // or require_admin();

$errors = [];
if (is_post()) {
    verify_csrf();                     // every POST form
    $name = post('group_name');
    validate_required($errors, 'group_name', $name, 'Group name');
    validate_length($errors, 'group_name', $name, 'Group name', 3, 60);
    if (!$errors) {
        $stmt = db()->prepare('INSERT INTO friend_groups (group_name, invite_code, owner_id) VALUES (?, ?, ?) RETURNING group_id');
        $stmt->execute([$name, $code, current_user_id()]);
        flash('success', 'Group created!');
        redirect('group/view.php?id=' . $stmt->fetchColumn());
    }
}

$pageTitle = 'New group';
$backUrl = 'group/index.php';
require __DIR__ . '/../includes/header.php';
?>
<form method="post" class="stack">
    <?= csrf_field() ?>
    <div class="field">
        <label for="group_name">Group name</label>
        <input class="input" id="group_name" name="group_name" value="<?= old('group_name') ?>">
        <?= field_error($errors, 'group_name') ?>
    </div>
    <button class="btn btn--primary btn--block">Create</button>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
```

- **SQL:** always `prepare()` + `?` placeholders. PostgreSQL: get new ids with `RETURNING`.
- **Output:** always `<?= e($value) ?>` for anything from the database or the user.
- **Forms:** `<?= csrf_field() ?>` inside, `verify_csrf()` when handling.
- **Links:** `url('foodspot/view.php?id=3')` – works under XAMPP and `php -S`.
- **Photos:** `save_uploaded_image('photo', 'spots', $errors)` (`includes/upload.php`).
- **AJAX:** return data with `json_response([...])`.
- **Design:** reuse classes from `assets/css/app.css`; see `demo/lobby.php` for cards, chips,
  status pills, member rows and pill buttons.

## 6. Helper reference

| File | Functions |
|------|-----------|
| `includes/helpers.php` | `e()`, `url()`, `absolute_url()`, `redirect()`, `is_post()`, `post()`, `get()`, `old()`, `json_response()`, `price_label()`, `initials()` |
| `includes/auth.php` | `current_user()`, `current_user_id()`, `is_logged_in()`, `is_admin()`, `require_login()`, `require_admin()`, `login_user()`, `logout_user()` |
| `includes/csrf.php` | `csrf_token()`, `csrf_field()`, `verify_csrf()` |
| `includes/validation.php` | `validate_required/length/email/int_range/decimal/in/time()`, `field_error()` |
| `includes/flash.php` | `flash($type, $msg)`, `get_flashes()` |
| `includes/upload.php` | `save_uploaded_image()`, `delete_uploaded_image()` |
| `includes/db.php` | `db()` → shared PDO connection |

## 7. Database

See [`database/README.md`](database/README.md) for the ERD, table list and the
integration chain **User → Group → Session → Swipe/Match → Review → Food Spot average rating**.
Every table and important column also has a `COMMENT` in `database/migrations/001_schema.sql`
(useful for the data dictionary).

**REST is locked on purpose:** the PHP app only talks to Postgres through PDO, so our tables are
not granted to Supabase's REST roles (`anon`, `authenticated`, `service_role` → `permission denied`).
Supabase Storage/Auth are unaffected. If you ever need a table over REST, run e.g.
`GRANT SELECT ON public.food_spots TO service_role;` (see [`database/README.md`](database/README.md#security)).

Seed food spots marked `-- VERIFY` in `database/seeds/001_demo_data.sql` are **real places**;
check their name, halal status, price and location before the presentation. Spots marked
`-- fictional` are made up for testing.
