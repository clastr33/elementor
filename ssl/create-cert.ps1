# Create mkcert certificate for https://elementor.test
# Run from project root: .\ssl\create-cert.ps1

$ErrorActionPreference = "Stop"
$sslDir = $PSScriptRoot

if (-not (Get-Command mkcert -ErrorAction SilentlyContinue)) {
    Write-Host "mkcert not found. Install it first:" -ForegroundColor Red
    Write-Host "  winget install mkcert" -ForegroundColor Yellow
    Write-Host "  Or: https://github.com/FiloSottile/mkcert/releases" -ForegroundColor Yellow
    exit 1
}

Write-Host "Installing mkcert CA into Windows trust store (run PowerShell as Administrator if it fails)..." -ForegroundColor Cyan
& mkcert -install

Write-Host "Creating certificate for elementor.test in $sslDir ..." -ForegroundColor Cyan
Push-Location $sslDir
try {
    & mkcert -cert-file cert.pem -key-file key.pem elementor.test
    if (Test-Path cert.pem) {
        Write-Host "Done. cert.pem and key.pem created in ssl\" -ForegroundColor Green
        Write-Host "Restart the app: docker compose up -d" -ForegroundColor Green
    } else {
        Write-Host "Something went wrong - cert.pem was not created." -ForegroundColor Red
        exit 1
    }
} finally {
    Pop-Location
}
