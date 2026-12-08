<#
  Makan Mana? - start the bundled PHP server.

  Install layout (see installer/makanmana.iss):
    <root>\app\            the PHP app (document root)
    <root>\php\            portable PHP 8 (NTS x64) + php.ini
    <root>\launcher\       this script
    <root>\.env.supabase   database credentials (copied by the installer)
    <root>\logs\           server log + pid/port files

  Switches:
    -NoBrowser   do not open the browser
    -Quiet       no message box (prints the URLs to the console instead)
#>
param(
    [switch]$NoBrowser,
    [switch]$Quiet
)

$ErrorActionPreference = 'Stop'

$Root    = Split-Path -Parent $PSScriptRoot
$AppDir  = Join-Path $Root 'app'
$PhpDir  = Join-Path $Root 'php'
$PhpExe  = Join-Path $PhpDir 'php.exe'
$PhpIni  = Join-Path $PhpDir 'php.ini'
$LogDir  = Join-Path $Root 'logs'
$TmpDir  = Join-Path $Root 'tmp'
$PortFile = Join-Path $LogDir 'server.port'
$EnvFile = Join-Path $Root '.env.supabase'

# Ports: 8000 is left alone (SillyTavern); try 8080 first, then 8081-8089.
$Ports = 8080..8089

# Supabase Session pooler (IPv4). The direct db.<ref>.supabase.co host is
# IPv6-only, which most home/campus/hotspot networks cannot reach.
# A value already set in the environment wins.
$PoolerHost = 'aws-0-ap-southeast-1.pooler.supabase.com'
$PoolerUser = 'postgres.czrhpmrwmzxsekosmkux'

function Show-Message([string]$text, [string]$title = 'Makan Mana?', [string]$icon = 'Information') {
    if ($Quiet) { Write-Host $text; return }
    Add-Type -AssemblyName System.Windows.Forms
    [void][System.Windows.Forms.MessageBox]::Show($text, $title, 'OK', $icon)
}

function Get-RunningServer {
    # Any php.exe started from THIS install's php folder (other PHP installs are ignored).
    $target = (Resolve-Path $PhpExe).Path
    Get-Process -Name php -ErrorAction SilentlyContinue |
        Where-Object { $_.Path -and ($_.Path -ieq $target) } | Select-Object -First 1
}

function Test-PortFree([int]$port) {
    $listener = $null
    try {
        $listener = [System.Net.Sockets.TcpListener]::new([System.Net.IPAddress]::Any, $port)
        $listener.Start()
        return $true
    } catch {
        return $false
    } finally {
        if ($listener) { $listener.Stop() }
    }
}

function Get-LanAddresses {
    # Adapters with a default gateway first (Wi-Fi / Ethernet), then the
    # Windows Mobile Hotspot address (192.168.137.1) if the hotspot is on.
    # VPN / virtual adapters (ZeroTier, Radmin, VirtualBox, Hyper-V/WSL...) are
    # skipped because a phone cannot reach those addresses.
    $result = @()
    $usable = { param($ip) $ip -and $ip -notlike '127.*' -and $ip -notlike '169.254.*' }
    try {
        $cfg = @(Get-NetIPConfiguration -ErrorAction Stop |
            Where-Object { $_.IPv4DefaultGateway -and $_.NetAdapter.Status -eq 'Up' })
        $real = $cfg | Where-Object { $_.NetAdapter.HardwareInterface -and -not $_.NetAdapter.Virtual } |
            Sort-Object { if ($_.NetAdapter.PhysicalMediaType -like '*802.11*') { 0 } else { 1 } }
        foreach ($c in $real) { foreach ($a in $c.IPv4Address) { if (& $usable $a.IPAddress) { $result += $a.IPAddress } } }
        if (-not $result) {
            foreach ($c in $cfg) { foreach ($a in $c.IPv4Address) { if (& $usable $a.IPAddress) { $result += $a.IPAddress } } }
        }
    } catch { }
    try {
        Get-NetIPAddress -AddressFamily IPv4 -ErrorAction Stop |
            Where-Object { $_.IPAddress -like '192.168.137.*' } |
            ForEach-Object { $result += $_.IPAddress }
    } catch { }
    return $result | Where-Object { $_ } | Select-Object -Unique
}

function Show-Urls([int]$port, [string]$prefix) {
    $local = "http://localhost:$port"
    $lan = Get-LanAddresses | ForEach-Object { "http://${_}:$port" }
    $text = "$prefix`n`nOn this computer:`n  $local`n"
    if ($lan) {
        $text += "`nOn a phone (same Wi-Fi / hotspot):`n  " + ($lan -join "`n  ") + "`n"
        $text += "`nIf the phone cannot connect, allow PHP through Windows Firewall (Private networks).`n"
    }
    $text += "`nUse the 'Stop Makan Mana' shortcut to shut the server down."
    if (-not $NoBrowser) { Start-Process $local }
    Show-Message $text
}

# ---------------------------------------------------------------------------
if (-not (Test-Path $PhpExe)) { Show-Message "PHP not found at $PhpExe. Please reinstall Makan Mana." 'Makan Mana?' 'Error'; exit 1 }
if (-not (Test-Path $EnvFile)) {
    Show-Message "Database credentials file is missing:`n$EnvFile`n`nRe-run the installer and pick your Supabase credentials file." 'Makan Mana?' 'Warning'
}
New-Item -ItemType Directory -Force -Path $LogDir, $TmpDir | Out-Null

# Already running? Just reopen the browser.
$running = Get-RunningServer
if ($running -and (Test-Path $PortFile)) {
    $port = [int]((Get-Content $PortFile -Raw).Trim())
    Show-Urls $port 'Makan Mana is already running.'
    exit 0
}

$port = $null
foreach ($p in $Ports) { if (Test-PortFree $p) { $port = $p; break } }
if (-not $port) {
    Show-Message "Ports $($Ports[0])-$($Ports[-1]) are all busy. Close another server and try again." 'Makan Mana?' 'Error'
    exit 1
}

# Environment for the PHP process (inherited by Start-Process).
$env:MAKANMANA_ENV_FILE = $EnvFile
if (-not $env:DB_HOST) { $env:DB_HOST = $PoolerHost }
if (-not $env:DB_USER) { $env:DB_USER = $PoolerUser }
$env:PHPRC = $PhpDir

$phpArgs = @(
    "`"$PhpExe`"",
    '-c', "`"$PhpIni`"",
    '-d', "extension_dir=`"$(Join-Path $PhpDir 'ext')`"",
    '-d', "session.save_path=`"$TmpDir`"",
    '-d', "upload_tmp_dir=`"$TmpDir`"",
    '-d', "sys_temp_dir=`"$TmpDir`"",
    '-S', "0.0.0.0:$port",
    '-t', "`"$AppDir`""
) -join ' '
$errLog = Join-Path $LogDir 'server.log'
# Run through a hidden cmd.exe so the output goes to a log file and php.exe
# does not inherit this script's console/pipe handles (it keeps running after
# this script exits).
$cmdLine = "/d /s /c `"$phpArgs > `"$errLog`" 2>&1`""
$proc = Start-Process -FilePath "$env:WINDIR\System32\cmd.exe" -ArgumentList $cmdLine `
    -WorkingDirectory $AppDir -WindowStyle Hidden -PassThru

# Wait until it answers (max ~10 s).
$ok = $false
for ($i = 0; $i -lt 40; $i++) {
    Start-Sleep -Milliseconds 250
    if ($proc.HasExited) { break }
    try {
        $c = [System.Net.Sockets.TcpClient]::new()
        $c.Connect('127.0.0.1', $port); $c.Close(); $ok = $true; break
    } catch { }
}
if (-not $ok) {
    Show-Message "The PHP server did not start. See the log:`n$errLog" 'Makan Mana?' 'Error'
    exit 1
}

Set-Content -Path $PortFile -Value $port -Encoding ascii
Show-Urls $port "Makan Mana is running on port $port."
exit 0
