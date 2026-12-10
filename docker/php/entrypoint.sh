#!/bin/sh
set -e
chmod -R a+w /var/www/storage/cache 2>/dev/null || true
exec docker-php-entrypoint "$@"