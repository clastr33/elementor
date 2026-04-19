@echo off
REM Runs create-cert.ps1 without changing PowerShell execution policy (signed-script bypass).
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0create-cert.ps1"
exit /b %ERRORLEVEL%
