@echo off
rem Console version of the launcher (the shortcuts use "Makan Mana.vbs",
rem which does the same thing without a console window).
rem   "Makan Mana.bat"        start (opens the browser)
rem   "Makan Mana.bat" stop   stop the server
if /i "%~1"=="stop" (
  powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0stop.ps1" -Quiet
) else (
  powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0start.ps1" -Quiet %*
)
