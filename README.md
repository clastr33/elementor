# wpElementor (Docker, https://elementor.test)

Same pattern as `z:\home\as\cogitastest` → **PHP 8.3 Apache**, **MySQL 8.0**, **HTTP → HTTPS redirect**, **`./ssl` for mkcert or self-signed**.



## Run (WSL2 / Docker)

1. **Hosts** — add (Windows: `C:\Windows\System32\drivers\etc\hosts`; WSL: `/etc/hosts`):

   `127.0.0.1 elementor.test`

2. **SSL (optional but recommended)** — from project root:


   - **Windows:** 
   `.\ssl\create-cert.cmd`
   (runs the PowerShell script with `-ExecutionPolicy Bypass`; requires [mkcert](https://github.com/FiloSottile/mkcert) on `PATH`)
   
   - If you prefer calling the `.ps1` directly and see “not digitally signed”:  
     `powershell -NoProfile -ExecutionPolicy Bypass -File .\ssl\create-cert.ps1`
   - **Or** self-signed / WSL: see `ssl/README.md`

3. **Start:**

   ```bash
   docker compose build
   docker compose up -d
   ```

4. Open **https://elementor.test**

Ports **80** (redirect) and **443** (HTTPS) are published. The previous **`http://localhost:8080`** layout is replaced by this hostname setup.

If another local site (e.g. **cogitas.test**) already uses **80/443**, stop that stack first or change the `ports:` mapping in `docker-compose.yml`.

### Files

| Item | Purpose |
|------|---------|
| `docker-compose.yml` | `app` (build) + `db`; volumes `db_data`, `wp_data` |
| `Dockerfile` | Apache + SSL vhosts for `elementor.test`, WordPress core seeded on first empty volume |
| `.env` | DB credentials (`MYSQL_*`), optional `WORDPRESS_TABLE_PREFIX` |
| `ssl/cert.pem`, `ssl/key.pem` | Mounted read-only; created by scripts above (gitignored) |

### Useful commands

```bash
docker compose logs -f app
docker compose stop
docker compose start
docker compose down              # volumes kept
docker compose down -v           # also drop DB + wp_data (destructive)
```

### After switching URL to elementor.test

If the site was first opened at `localhost:8080`, update WordPress **Settings → General** (or `wp_options`: `siteurl`, `home`) to **https://elementor.test**.



On install from local any plugin:
>> From local: To perform the requested action, WordPress needs to access your web server. Please enter your FTP credentials to proceed. If you do not remember your credentials, you should contact your web host.

### “FTP credentials” / filesystem errors when installing plugins

The container entrypoint adds **`define('FS_METHOD', 'direct');`** to `wp-config.php` (before `wp-settings.php`) and fixes **`wp-content`** ownership so WordPress can write without FTP.

After pulling those changes, rebuild and restart the app image:

```bash
docker compose build app && docker compose up -d
```

**Without rebuilding**, add this line yourself in `wp-config.php` **above** `require_once ... wp-settings.php`:

```php
define('FS_METHOD', 'direct');
```
