# Windows installer (MakanMana-Setup.exe)

A one-click Windows install of the prototype that replaces XAMPP: a portable PHP 8
(official windows.php.net NTS x64 build) runs the app with `php -S`, and nothing needs
admin rights.

## For teammates: installing

1. Get `MakanMana-Setup.exe` and the Supabase credentials file (`SUPABASE_.txt`) from the
   team lead. Share the credentials privately and **never commit them**.
2. Run `MakanMana-Setup.exe`. If SmartScreen shows "Windows protected your PC" (the exe is
   unsigned), click **More info → Run anyway**.
3. On **Database credentials**, pick your `SUPABASE_.txt`. If the file is on your
   Desktop, the installer picks it up for you. The installer copies it to the install folder
   as `.env.supabase`.
4. Optional: tick **Allow phones on my Wi-Fi/hotspot to connect**. This adds a Windows
   Firewall rule for the bundled `php.exe` on *Private* networks. It needs admin (UAC
   prompt). If you skip it, Windows asks the first time PHP listens; tick *Private networks*
   there.
5. Click **Start Makan Mana** on the Desktop or in the Start Menu. The browser opens at
   `http://localhost:8080`. If a port is busy, the launcher tries 8081–8089 and leaves 8000
   free for SillyTavern. A popup shows the phone URL, for example `http://192.168.137.1:8080`
   on a Windows Mobile Hotspot.
6. Click **Stop Makan Mana** when you are done.

Demo login: `jasper@makanmana.test` / `password123`. All seed users share that password.

Uninstall from *Settings → Apps* or *Start Menu → Makan Mana → Uninstall*. Uninstalling
stops the server and removes the folder, credentials, uploads and logs.

### What gets installed (`%LOCALAPPDATA%\MakanMana`)

| Path | What |
|------|------|
| `app\` | The PHP app (document root). `BUILD_INFO.txt` has the git commit. |
| `php\` | Portable PHP + `php.ini` (pdo_pgsql, pgsql, mbstring, fileinfo, openssl), `libpq.dll`, VC++ runtime DLLs |
| `launcher\` | `start.ps1` / `stop.ps1`, hidden-console `.vbs` wrappers, `Makan Mana.bat` (console version: `"Makan Mana.bat" stop` to stop) |
| `.env.supabase` | Your credentials (copied from the file you picked) |
| `logs\server.log` | PHP server output. Check it if a page fails. |

The launcher sets `MAKANMANA_ENV_FILE` to `.env.supabase`. It also sets the Supabase
Session pooler `DB_HOST=aws-0-ap-southeast-1.pooler.supabase.com` and
`DB_USER=postgres.<project-ref>`, because the direct `db.<ref>.supabase.co` host is
IPv6-only. Keys inside `.env.supabase` take priority over these variables (see
`config/config.php`).

Silent install (for testing):

```
MakanMana-Setup.exe /VERYSILENT /CREDS="C:\path\SUPABASE_.txt" [/DIR="C:\somewhere"] [/TASKS="desktopicon,firewall"]
```

## For maintainers: rebuilding

Requirements: Windows 10/11, git, PowerShell 5.1+ and internet access. You do not need to
install Inno Setup or PHP yourself.

```powershell
# from the repo root, with the branch/commit you want to ship checked out or named:
powershell -ExecutionPolicy Bypass -File installer\build.ps1 -AppRef HEAD
# options: -PhpVersion 8.4  -AppVersion 1.0.1  -WorkDir D:\tmp\mm  -OutputDir D:\out  -DownloadInno
```

`build.ps1` does the following:

1. It reads `releases.json` from windows.php.net, downloads the latest NTS x64 zip of
   `-PhpVersion`, and checks its SHA-256.
2. It writes `php.ini` from `php.ini-production` with the five extensions enabled, then checks
   that they load and that `libpq.dll` is present.
3. It exports the app with `git archive <AppRef>`, so only committed files go in. It strips
   `.env*` (except `.env.example`) and `config.local.php`, then runs `php -l` on every file.
4. It looks for `ISCC.exe` (Inno Setup 6/7). If it is missing, or if you pass
   `-DownloadInno`, it downloads Inno Setup 6.7.4 from the official GitHub release, checks
   the Authenticode signature, and installs a portable copy into the work dir.
5. It compiles `installer\makanmana.iss` to `<WorkDir>\output\MakanMana-Setup.exe`.

All downloads, staging and output stay in `%TEMP%\makanmana-build`, never in the repo. Do
not commit the exe, PHP binaries or the staged app.

To ship features that are still in open PRs, merge them into a **local** branch first and
pass that branch as `-AppRef`. Do not push that branch:

```powershell
git switch -c local/installer-payload origin/ao/makan-mana-2/foundation
git merge -X theirs origin/feat/group-crud   # ...one per PR head
powershell -ExecutionPolicy Bypass -File installer\build.ps1 -AppRef local/installer-payload
```

Secrets: no credentials are compiled into the exe. The installer only copies the file the
user picks. Its wizard checks that the file has the expected key *names* and never shows
the values.
