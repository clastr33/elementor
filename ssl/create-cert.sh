#!/usr/bin/env bash
# Create SSL certificate for https://elementor.test
# Run from project root: ./ssl/create-cert.sh

set -e
SSL_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$SSL_DIR"

if command -v mkcert &>/dev/null; then
  echo "Using mkcert (trusted certificate)..."
  mkcert -install 2>/dev/null || true
  mkcert -cert-file cert.pem -key-file key.pem elementor.test
  echo "Done. cert.pem and key.pem created in ssl/"
  echo "Restart the app: docker compose up -d"
else
  echo "mkcert not found. Creating self-signed certificate with openssl."
  openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
    -keyout key.pem -out cert.pem \
    -subj "/O=Local Dev/CN=elementor.test"
  echo "Done. cert.pem and key.pem created in ssl/"
  echo "Restart the app: docker compose up -d"
fi
