<#
  Makan Mana? - stop the bundled PHP server.
  Stops the process in logs\server.pid and any other php.exe started from
  this install's php folder (never touches other PHP installs).
  -Quiet  no message box.
#>
param([switch]$Quiet)

$Root    = Split-Path -Parent $PSScriptRoot
$PhpExe  = Join-Path $Root 'php\php.exe'
$LogDir  = Join-Path $Root 'logs'
$PidFile = Join-Path $LogDir 'server.pid'

$stopped = 0
$target = if (Test-Path $PhpExe) { (Resolve-Path $PhpExe).Path } else { $PhpExe }
Get-Process -Name php -ErrorAction SilentlyContinue | Where-Object {
    $_.Path -and ($_.Path -ieq $target)
} | ForEach-Object {
    try { Stop-Process -Id $_.Id -Force -ErrorAction Stop; $stopped++ } catch { }
}
Remove-Item -Path $PidFile, (Join-Path $LogDir 'server.port') -ErrorAction SilentlyContinue

$msg = if ($stopped) { 'Makan Mana server stopped.' } else { 'Makan Mana was not running.' }
if ($Quiet) {
    Write-Host $msg
} else {
    Add-Type -AssemblyName System.Windows.Forms
    [void][System.Windows.Forms.MessageBox]::Show($msg, 'Makan Mana?', 'OK', 'Information')
}
exit 0
