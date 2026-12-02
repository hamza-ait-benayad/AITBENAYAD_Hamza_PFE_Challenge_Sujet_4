#!/bin/sh
set -eu

if [ ! -s .env.local ]; then
    umask 027
    php -r 'echo "APP_SECRET=", bin2hex(random_bytes(32)), PHP_EOL;' > .env.local
fi
chgrp www-data .env.local

php bin/console doctrine:migrations:migrate --no-interaction
chown -R www-data:www-data var

exec apache2-foreground
