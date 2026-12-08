<#
.SYNOPSIS
  Builds MakanMana-Setup.exe (portable PHP 8 + app + launcher, Inno Setup).

.DESCRIPTION
  1. Downloads the official PHP NTS x64 zip from windows.php.net (SHA-256 checked)
  2. Writes php.ini with pdo_pgsql, pgsql, mbstring, fileinfo, openssl enabled
  3. Exports the app from a git ref (git archive - only committed files, so no
     .env.supabase / secrets can end up in the installer)
  4. Downloads + installs Inno Setup 6 into the work dir if ISCC.exe is not found
  5. Compiles installer\makanmana.iss

  Everything (downloads, Inno Setup, staging, output) lives in -WorkDir
  (default %TEMP%\makanmana-build), never in the repo.

.EXAMPLE
  powershell -ExecutionPolicy Bypass -File installer\build.ps1 -AppRef local/installer-payload
#>
param(
    [string]$AppRef = 'HEAD',
    [string]$PhpVersion = '8.4',
    [string]$WorkDir = (Join-Path $env:TEMP 'makanmana-build'),
    [string]$AppVersion = '1.0.0',
    [string]$OutputDir,
    # Ignore an installed Inno Setup and use a private copy in -WorkDir.
    [switch]$DownloadInno,
    [string]$InnoUrl = 'https://github.com/jrsoftware/issrc/releases/download/is-6_7_4/innosetup-6.7.4.exe'
)

$ErrorActionPreference = 'Stop'
$ProgressPreference = 'SilentlyContinue'
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12

$InstallerDir = $PSScriptRoot
$RepoRoot = (git -C $InstallerDir rev-parse --show-toplevel).Trim()
if (-not $OutputDir) { $OutputDir = Join-Path $WorkDir 'output' }
$Dl    = Join-Path $WorkDir 'downloads'
$Stage = Join-Path $WorkDir 'stage'

function Step($m) { Write-Host "==> $m" -ForegroundColor Cyan }

New-Item -ItemType Directory -Force -Path $WorkDir, $Dl, $OutputDir | Out-Null
if (Test-Path $Stage) { Remove-Item -Recurse -Force $Stage }
New-Item -ItemType Directory -Force -Path $Stage | Out-Null

# --- 1. PHP ---------------------------------------------------------------
Step "Looking up PHP $PhpVersion NTS x64 on windows.php.net"
$rel = Invoke-RestMethod 'https://windows.php.net/downloads/releases/releases.json'
$branch = $rel.$PhpVersion
if (-not $branch) { throw "PHP $PhpVersion not found in releases.json" }
$build = $branch.PSObject.Properties | Where-Object { $_.Name -like 'nts-*-x64' } | Select-Object -First 1
if (-not $build) { throw "No NTS x64 build for PHP $PhpVersion" }
$zipName = $build.Value.zip.path
$zipSha  = $build.Value.zip.sha256
$zipFile = Join-Path $Dl $zipName
if (-not (Test-Path $zipFile) -or (Get-FileHash $zipFile -Algorithm SHA256).Hash -ne $zipSha.ToUpper()) {
    Step "Downloading $zipName"
    Invoke-WebRequest "https://windows.php.net/downloads/releases/$zipName" -OutFile $zipFile -UseBasicParsing
}
$hash = (Get-FileHash $zipFile -Algorithm SHA256).Hash
if ($hash -ne $zipSha.ToUpper()) { throw "SHA-256 mismatch for $zipName" }
Write-Host "    $zipName  sha256 OK"

$PhpStage = Join-Path $Stage 'php'
Expand-Archive -Path $zipFile -DestinationPath $PhpStage -Force

# Drop parts the app does not need (dev headers, debug pack, phpdbg, cgi).
Remove-Item -Recurse -Force -ErrorAction SilentlyContinue `
    (Join-Path $PhpStage 'dev'), (Join-Path $PhpStage 'phpdbg.exe'), (Join-Path $PhpStage 'php-cgi.exe'), (Join-Path $PhpStage 'extras')

foreach ($dll in 'libpq.dll', 'libcrypto-3-x64.dll', 'libssl-3-x64.dll') {
    if (-not (Test-Path (Join-Path $PhpStage $dll))) { throw "$dll missing from the PHP zip" }
}

# App-local Visual C++ runtime, so PCs without the VC++ redistributable work.
foreach ($dll in 'vcruntime140.dll', 'vcruntime140_1.dll', 'msvcp140.dll') {
    $src = Join-Path $env:WINDIR "System32\$dll"
    if (Test-Path $src) { Copy-Item $src $PhpStage -Force } else { Write-Warning "$dll not found; target PCs will need the VC++ 2015-2022 redistributable" }
}

# --- 2. php.ini -------------------------------------------------------------
Step 'Writing php.ini'
$ini = Get-Content (Join-Path $PhpStage 'php.ini-production')
$enable = 'pdo_pgsql', 'pgsql', 'mbstring', 'fileinfo', 'openssl'
$ini = $ini | ForEach-Object {
    $line = $_
    foreach ($e in $enable) { if ($line -match "^\s*;\s*extension\s*=\s*$e\s*$") { $line = "extension=$e" } }
    if ($line -match '^\s*;\s*extension_dir\s*=\s*"ext"') { $line = 'extension_dir = "ext"' }
    $line
}
$ini += @(
    '',
    '; ---- Makan Mana overrides ----',
    'date.timezone = Asia/Kuala_Lumpur',
    'upload_max_filesize = 10M',
    'post_max_size = 12M',
    'memory_limit = 256M',
    'session.gc_maxlifetime = 7200'
)
Set-Content -Path (Join-Path $PhpStage 'php.ini') -Value $ini -Encoding ascii

$phpExe = Join-Path $PhpStage 'php.exe'
$mods = & $phpExe -c (Join-Path $PhpStage 'php.ini') -d "extension_dir=$(Join-Path $PhpStage 'ext')" -m
foreach ($e in $enable) {
    if (-not ($mods -match "^$e$")) { throw "PHP extension $e did not load" }
}
Write-Host "    $(& $phpExe -n -v | Select-Object -First 1)"
Write-Host "    extensions OK: $($enable -join ', ')"

# --- 3. App payload ----------------------------------------------------------
Step "Exporting app from git ref '$AppRef'"
$commit = (git -C $RepoRoot rev-parse $AppRef).Trim()
$appZip = Join-Path $WorkDir 'app.zip'
git -C $RepoRoot archive --format=zip -o $appZip $commit
if ($LASTEXITCODE) { throw 'git archive failed' }
$AppStage = Join-Path $Stage 'app'
Expand-Archive -Path $appZip -DestinationPath $AppStage -Force
Remove-Item $appZip
# Not needed at runtime / never ship secrets.
Remove-Item -Recurse -Force -ErrorAction SilentlyContinue (Join-Path $AppStage 'installer'), (Join-Path $AppStage '.claude')
Get-ChildItem $AppStage -Recurse -Force -File | Where-Object {
    ($_.Name -like '.env*' -and $_.Name -ne '.env.example') -or $_.Name -eq 'config.local.php'
} | Remove-Item -Force
Set-Content -Path (Join-Path $AppStage 'BUILD_INFO.txt') -Value "commit=$commit`nbuilt=$(Get-Date -Format s)" -Encoding ascii

Step 'PHP syntax check of the app'
$bad = 0
Get-ChildItem $AppStage -Recurse -Filter *.php | ForEach-Object {
    $out = & $phpExe -n -l $_.FullName 2>&1
    if ($LASTEXITCODE) { $bad++; Write-Warning ($out -join ' ') }
}
if ($bad) { throw "$bad PHP file(s) failed lint" }

# --- Launcher + icon ----------------------------------------------------------
Copy-Item -Recurse (Join-Path $InstallerDir 'launcher') (Join-Path $Stage 'launcher')

Step 'Generating icon'
Add-Type -AssemblyName System.Drawing
$bmp = New-Object System.Drawing.Bitmap 256, 256
$g = [System.Drawing.Graphics]::FromImage($bmp)
$g.SmoothingMode = 'AntiAlias'; $g.TextRenderingHint = 'AntiAliasGridFit'
$g.Clear([System.Drawing.Color]::Transparent)
$g.FillEllipse((New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 234, 88, 12))), 8, 8, 240, 240)
$font = New-Object System.Drawing.Font 'Segoe UI', 120, ([System.Drawing.FontStyle]::Bold), ([System.Drawing.GraphicsUnit]::Pixel)
$sf = New-Object System.Drawing.StringFormat; $sf.Alignment = 'Center'; $sf.LineAlignment = 'Center'
$g.DrawString('M?', $font, [System.Drawing.Brushes]::White, (New-Object System.Drawing.RectangleF 0, 8, 256, 248), $sf)
$g.Dispose()
$ms = New-Object System.IO.MemoryStream
$bmp.Save($ms, [System.Drawing.Imaging.ImageFormat]::Png); $bmp.Dispose()
$png = $ms.ToArray()
$ico = New-Object System.IO.MemoryStream
$w = New-Object System.IO.BinaryWriter $ico
$w.Write([uint16]0); $w.Write([uint16]1); $w.Write([uint16]1)          # ICONDIR
$w.Write([byte]0); $w.Write([byte]0); $w.Write([byte]0); $w.Write([byte]0) # 256x256
$w.Write([uint16]1); $w.Write([uint16]32); $w.Write([uint32]$png.Length); $w.Write([uint32]22)
$w.Write($png); $w.Flush()
[System.IO.File]::WriteAllBytes((Join-Path $Stage 'makanmana.ico'), $ico.ToArray())

# --- 4. Inno Setup -------------------------------------------------------------
$candidates = @(Join-Path $WorkDir 'innosetup\ISCC.exe')
if (-not $DownloadInno) {
    foreach ($v in 6, 7) {
        $candidates += "${env:ProgramFiles(x86)}\Inno Setup $v\ISCC.exe", "$env:ProgramFiles\Inno Setup $v\ISCC.exe",
            "$env:LOCALAPPDATA\Programs\Inno Setup $v\ISCC.exe"
    }
}
$iscc = $candidates | Where-Object { Test-Path $_ } | Select-Object -First 1
if (-not $iscc) {
    Step 'Inno Setup not found - installing a private copy into the work dir'
    $isExe = Join-Path $Dl 'innosetup.exe'
    Invoke-WebRequest $InnoUrl -OutFile $isExe -UseBasicParsing
    $sig = Get-AuthenticodeSignature $isExe
    if ($sig.Status -ne 'Valid' -or $sig.SignerCertificate.Subject -notmatch 'Pyrsys B.V.|Jordan Russell') {
        throw "Inno Setup download signature check failed ($($sig.Status))"
    }
    $isDir = Join-Path $WorkDir 'innosetup'
    $p = Start-Process $isExe -ArgumentList '/VERYSILENT', '/SUPPRESSMSGBOXES', '/NORESTART', '/CURRENTUSER', '/NOICONS', '/PORTABLE=1', "/DIR=`"$isDir`"" -Wait -PassThru
    if ($p.ExitCode) { throw "Inno Setup install failed ($($p.ExitCode))" }
    $iscc = Join-Path $isDir 'ISCC.exe'
}
Write-Host "    ISCC: $iscc"

# --- 5. Compile ---------------------------------------------------------------
Step 'Compiling installer'
& $iscc /Q "/DStageDir=$Stage" "/DOutputDir=$OutputDir" "/DAppVersion=$AppVersion" (Join-Path $InstallerDir 'makanmana.iss')
if ($LASTEXITCODE) { throw "ISCC failed ($LASTEXITCODE)" }

$exe = Get-Item (Join-Path $OutputDir 'MakanMana-Setup.exe')
Step ("Done: {0}  ({1:N1} MB)  app commit {2}" -f $exe.FullName, ($exe.Length / 1MB), $commit.Substring(0, 7))
