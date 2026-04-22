# wpElementor (Docker, https://elementor.test)

Same pattern as `z:\home\as\cogitastest` → **PHP 8.3 Apache**, **MySQL 8.0**, **HTTP → HTTPS redirect**, **`./ssl` for mkcert or self-signed**.

---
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

3. **Start** — from the **WSL** project directory (e.g. `cd /home/as/wpElementor`), run:

   ```bash
   docker compose build
   docker compose up -d
   ```

   WordPress lives in **`./wordpress`** on disk. Running Compose only from `Z:\...` in PowerShell can bind a different view than your WSL checkout, so the folder may look empty in the IDE until you use the Linux path above (or recreate the stack after `cd` there).

4. Open **https://elementor.test**

Ports **80** (redirect) and **443** (HTTPS) are published. The previous **`http://localhost:8080`** layout is replaced by this hostname setup.

If another local site (e.g. **cogitas.test**) already uses **80/443**, stop that stack first or change the `ports:` mapping in `docker-compose.yml`.

---
### Files

| Item | Purpose |
|------|---------|
| `docker-compose.yml` | `app` (build) + `db`; volume `db_data`; `./wordpress` → `/var/www/html` |
| `wordpress/` | WordPress install on disk (bind-mounted to the container; contents gitignored except `.gitkeep`). Core is copied on first start if the folder is empty. |
| `Dockerfile` | Apache + SSL vhosts for `elementor.test`; WordPress tarball in image seeds empty web root |
| `.env` | DB credentials (`MYSQL_*`), optional `WORDPRESS_TABLE_PREFIX` |
| `ssl/cert.pem`, `ssl/key.pem` | Mounted read-only; created by scripts above (gitignored) |

If you previously used the **`wp_data` Docker volume**, copy your site into `./wordpress` (or export from the old volume) before switching; otherwise this layout starts fresh.

---
### Useful commands

```bash
docker compose logs -f app
docker compose stop
docker compose start
docker compose down              # volumes kept
docker compose down -v           # also drop DB volume (destructive); ./wordpress files stay on disk
```

---
### After switching URL to elementor.test

If the site was first opened at `localhost:8080`, update WordPress **Settings → General** (or `wp_options`: `siteurl`, `home`) to **https://elementor.test**.

---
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

---
### Change access to files
   sudo chown -R "$(whoami):$(whoami)" /home/as/wpElementor/wordpress/

---
### Elementor styles missing after reinstall / plugin update

Elementor saves generated CSS under `wordpress/wp-content/uploads/elementor/css/` (for example `post-33.css`). After reinstalling the plugin, those files can be gone while the page still links to them, so layouts look unstyled.

1. **Preferred:** WP Admin → **Elementor → Tools → Regenerate CSS & Data**, then reload the front page (hard refresh: Ctrl+F5).

2. **From the project directory (WSL):** clear Elementor’s file cache, then reload the site:

   ```bash
   docker compose exec -T app php < docker/regenerate-elementor-css.php
   ```

3. **Temporary workaround:** **Elementor → Settings → Advanced → CSS Print Method** → switch to **Internal Embedding** so styles load inline until files regenerate.

4. Confirm **Settings → General** uses **https://elementor.test** for WordPress Address and Site Address (mixed HTTP/HTTPS breaks asset URLs).

---
### Media Library shows no thumbnails / broken images

WordPress stores **attachment rows** in the database and the **files** under `wordpress/wp-content/uploads/` (by year/month). If you imported the database but not the `uploads` folder, or switched from an old Docker volume without copying files, the library lists items but **the files are missing**—thumbnails fail and the grid can look empty.

**Check for missing files** (from the project directory in WSL):

```bash
docker compose exec -T app php < docker/check-media-on-disk.php
```

**Fix:** Restore the matching **`uploads`** tree from your backup (or copy `wp-content/uploads/` from the environment where those media were created). After files exist on disk, reload **Media → Library**; new uploads should land under `wordpress/wp-content/uploads/` with ownership **`www:www`** (the entrypoint fixes `wp-content` on container start—if uploads still fail, run `docker compose restart app` after adding files).

If an older Docker **`wp_data`** volume still exists with your site, you can copy media out of it into `./wordpress/wp-content/uploads/` (same paths under `uploads/`). Use `docker volume ls` to find volume names, then a temporary container with `-v OLD_VOLUME:/mnt` and copy `/mnt/wp-content/uploads/` into your project.


---
### Reset Elementor in the database (clean reinstall)

After **deleting the Elementor plugin files**, remove leftover database rows so you can install again without old options, the template library, or builder metadata.

From the project directory (WSL), with containers running:

```bash
docker compose exec -T app php < docker/clean-elementor-db.php
```

This removes Elementor **custom post types** (e.g. `elementor_library`), **taxonomies**, all **`_elementor…` and `elementor…` post meta** (pages and posts will no longer have Elementor layout data), **options**, **transients**, and related **user/term** meta. It is **destructive** to any design you had in the editor; use a database backup if you might need to undo it.

Optional: `rm -rf wordpress/wp-content/uploads/elementor` to clear generated CSS and similar files. Then install Elementor again from **Plugins → Add New**.


---
### Change data in DB
On the main page "Oublé © 2024 All Rights Reserved." How to change date to 2026 changing files or DB?

docker exec wpelementor-db-1 mysql -uwordpress -pwordpress wordpress -e "
   SELECT 'posts' AS src, ID, post_title
   FROM wp_posts
   WHERE post_content LIKE '%All Rights Reserved%';

   SELECT 'postmeta' AS src, post_id, meta_key
   FROM wp_postmeta
   WHERE meta_value LIKE '%All Rights Reserved%';

   SELECT 'options' AS src, option_id, option_name
   FROM wp_options
   WHERE option_value LIKE '%All Rights Reserved%';
"

UPDATE wp_postmeta
SET meta_value = REPLACE(meta_value, '2024 All Rights Reserved.', '2026 All Rights Reserved.')
WHERE meta_key = '_elementor_page_settings'
  AND meta_value LIKE '%hello_footer_copyright_text%'
  AND meta_value LIKE '%2024 All Rights Reserved.%';

---
### What set in HeidiSQL to connect?
>> localhost - 3306 - wordpress - wordpress - wordpress

---
### Edit styles
Place content on desktop on pages in the center and set this central block not wider than 1200px
>> AS: made manually in header.php using style=""

---
### Change in DB the `library.elementor.com` links inside pages

Those URLs usually come from imported Elementor templates (demo content). They are stored in page/template content in the database (not in theme files).

- **Recommended**: edit the page/template in **Elementor** and replace the link targets.
- **To find where they are stored** (in DB):

```sql
SELECT ID, post_title, post_type
FROM wp_posts
WHERE post_content LIKE '%library.elementor.com%';

SELECT post_id, meta_key
FROM wp_postmeta
WHERE meta_value LIKE '%library.elementor.com%';
```

Avoid blind SQL `REPLACE()` on `wp_postmeta.meta_value` because Elementor stores some values as serialized/structured data; a wrong replace can corrupt the value. If you want a scripted bulk replace, do it via WordPress/PHP so serialization is handled safely.