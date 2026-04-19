# docker-compose.yml 
    – wordpress:latest, MySQL 8.0, named volumes for the DB and /var/www/html, healthcheck on MySQL so WordPress starts after the DB is ready.
# .env 
    – DB name/user/passwords and WORDPRESS_PORT=8080 (mapped to the container’s port 80).

# .gitignore – ignores .env so secrets are not committed.

http://localhost:8080

# Useful commands (from z:\home\as\wpElementor)
    docker compose logs -f wordpress   # follow WP logs
    docker compose stop                  # stop
    docker compose start                 # start again
    docker compose down                  # stop and remove containers (volumes kept)
    [docker compose down -v               # also delete DB + files volumes]

