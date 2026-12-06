#!/usr/bin/env bash
# Prepares the database in a Codespace: schema, first admin, showcase data.
# Passwords are generated once and kept outside the web root.
set -euo pipefail
cd /var/www/html

CRED=/root/campushub-akun.txt
mkdir -p assets/uploads/organisasi assets/uploads/poster assets/uploads/dokumentasi assets/uploads/profile assets/uploads/sertifikat
chown -R www-data:www-data assets/uploads

echo "Menunggu MySQL..."
for _ in $(seq 1 60); do
  php -r 'require "config/config.php"; require "config/database.php"; try { new Database(); exit(0); } catch (Throwable) { exit(1); }' 2>/dev/null && break
  sleep 2
done

php scripts/migrate.php

if [ ! -f "$CRED" ]; then
  ADMIN_PASS="adm-$(head -c 9 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' | head -c 12)"
  DEMO_PASS="${SEED_DEMO_PASSWORD:-demo-$(head -c 9 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' | head -c 12)}"
  SEED_ADMIN_USERNAME=admin SEED_ADMIN_EMAIL=admin@campushub.test SEED_ADMIN_PASSWORD="$ADMIN_PASS" php scripts/seed.php
  SEED_DEMO_PASSWORD="$DEMO_PASS" php scripts/seed-showcase.php > /dev/null
  umask 077
  printf 'CampusHub di Codespaces\n  admin           : admin / %s\n  panitia, mhs01..: password %s\n' "$ADMIN_PASS" "$DEMO_PASS" > "$CRED"
fi

[ -n "$(ls scripts/showcase/posters/*.{jpg,jpeg,png,webp} 2>/dev/null)" ] && php scripts/apply-posters.php || true

echo
cat "$CRED"
echo "Buka tab PORTS, port 80 (CampusHub). Lihat docs/codespaces.md."
