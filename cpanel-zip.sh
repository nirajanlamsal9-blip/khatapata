#!/bin/sh
# Makes the zip for cPanel, next to this file. Nothing private goes in: no .env, books, uploads or logs.
#   sh cpanel-zip.sh you@example.com      (the email that becomes super admin)
set -e
cd "$(dirname "$0")"
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
npm run build
composer install --no-dev --optimize-autoloader --no-interaction --quiet
mkdir "$tmp/site"
cp -R .htaccess .env.cpanel CPANEL.md README.md artisan composer.json composer.lock app bootstrap config public resources routes vendor "$tmp/site/"
mkdir -p "$tmp/site/database"
cp -R database/migrations "$tmp/site/database/"
rm -rf "$tmp/site/public/storage" "$tmp/site/public/hot"
find "$tmp/site/bootstrap/cache" -name '*.php' -delete
for d in app/private app/public framework/cache/data framework/sessions framework/views logs; do
    mkdir -p "$tmp/site/storage/$d"
    printf '*\n!.gitignore\n' > "$tmp/site/storage/$d/.gitignore"
done
if [ -n "$1" ]; then
    sed "s/^SUPER_ADMIN=.*/SUPER_ADMIN=$1/" .env.cpanel > "$tmp/site/.env.cpanel"
fi
find "$tmp/site" -name .DS_Store -delete
find "$tmp/site" -type d -exec chmod 755 {} +
find "$tmp/site" -type f -exec chmod 644 {} +
rm -f khatapataapp-cpanel.zip
(cd "$tmp/site" && zip -qrX "$tmp/out.zip" .)
mv "$tmp/out.zip" khatapataapp-cpanel.zip
ls -lh khatapataapp-cpanel.zip
