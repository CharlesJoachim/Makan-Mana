# Hosting Makan Mana online (Render, free)

This guide puts the app on a public `https://…onrender.com` address, so phones can use it
when nobody's PC is on. The database is already online on Supabase. The hosted app connects
to the same database as the Windows installer, so the same accounts and data appear in both.

Files used: `Dockerfile` (PHP 8.4 + Apache + pdo_pgsql), `.dockerignore`,
`deploy/apache-makanmana.conf` and `render.yaml` (the Render "Blueprint").

## One-time setup (about 10 minutes)

1. Merge the PRs into `main`. Render deploys the `main` branch, and after setup it redeploys
   on every push or merge.
2. Sign up at <https://render.com> with GitHub. The free plan needs no credit card.
3. In Render, go to **New → Blueprint**, pick the `sai8an/Makan-Mana` repo and the `main`
   branch, and continue. Render reads `render.yaml`.
4. Render asks for two secret values. Copy them from `SUPABASE_.txt`:
   - `SUPABASE_DB_URL`: the `postgresql://…` line
   - `SUPABASE_DB_PASSWORD`: the database password

   Render stores them in its dashboard only. Never put them in git.
5. Click **Apply**. The first build takes about 5 minutes. When it finishes, the service
   page shows the URL, for example `https://makan-mana.onrender.com`.
6. Open the URL on a phone. You can add it to the home screen (Share → *Add to Home
   Screen*). Log in with a demo account, for example `jasper@makanmana.test` /
   `password123`.

If the name `makan-mana` is taken, Render adds a suffix to the URL. You can also rename the
service in **Settings**.

## Things to know about the free plan

- **It sleeps after 15 minutes without visits.** The next visit takes about 30–60 seconds
  to wake it up. After that it is fast. Before a demo or presentation, open the URL once a
  minute or two in advance.
- **Uploaded photos are temporary.** The server's disk is wiped on every redeploy or
  restart, which includes waking up. Avatars and food spot or dish photos uploaded online
  can disappear. All other data (users, groups, food spots, sessions, swipes, reviews) is
  in Supabase and stays.
- **Login sessions** are also reset on restart, so users may need to log in again after the
  app wakes up.
- **The site is public.** Anyone with the link can open it. The demo accounts share the
  password `password123`. Error details are hidden (`APP_DEBUG=0`). Folders such as
  `config/`, `includes/`, `database/` and dotfiles are blocked.

## Changing settings

In Render, go to **makan-mana → Environment**:

| Key | Value |
|-----|-------|
| `SUPABASE_DB_URL`, `SUPABASE_DB_PASSWORD` | secrets from `SUPABASE_.txt` |
| `DB_HOST` | `aws-0-ap-southeast-1.pooler.supabase.com`, the Supabase Session pooler. Render has no IPv6, so the direct `db.<ref>` host does not work. |
| `DB_USER` | `postgres.<project-ref>` |
| `APP_DEBUG` | `0` on the public site. Set `1` temporarily to see error details. |

After you change a value, Render restarts the service.

## Troubleshooting

- **The build failed:** open the deploy log in Render. It is usually a typo in a PHP file.
  Run `php -l` on that file locally.
- **"Oops" page or database error:** check the two secrets and `DB_USER` in **Environment**.
  Supabase may also have paused the project after a week without activity. Restore it in
  the Supabase dashboard.
- **Links or QR codes show `http://`:** Render forwards `X-Forwarded-Proto`, and
  `deploy/apache-makanmana.conf` maps it to `HTTPS=on`. Check that this file is still
  enabled in the `Dockerfile`.
