# SSL for https://elementor.test

Place **`cert.pem`** and **`key.pem`** in this folder (ignored by git). The container mounts `./ssl` at `/run/certs` and Apache uses them when both files exist.

## Quick (openssl, self-signed)

From WSL or Git Bash in `ssl/`:

```bash
openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
  -keyout key.pem -out cert.pem \
  -subj "/O=Local Dev/CN=elementor.test"
```

Then: `docker compose up -d` from the project root.

## Trusted cert (mkcert, green padlock)

**Windows** — from the project folder, use the launcher (avoids PowerShell “script not signed” / execution policy errors):

```bat
winget install mkcert
REM Admin prompt once:
mkcert -install
ssl\create-cert.cmd
docker compose up -d
```

Or run the script explicitly with bypass:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\ssl\create-cert.ps1
```

To allow local unsigned scripts permanently (optional):  
`Set-ExecutionPolicy -Scope CurrentUser -ExecutionPolicy RemoteSigned`

**WSL/Linux:** install `mkcert`, then `./ssl/create-cert.sh`.

If the browser still warns, use Advanced → Proceed, or regenerate after `mkcert -install` on Windows.
