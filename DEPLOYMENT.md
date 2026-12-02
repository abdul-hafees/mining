DEPLOYMENT AND BACKUPS

PART 3 answer. How I would put this on a fresh ubuntu server and keep backups safe.

SERVER SETUP:

- new deploy user, ssh keys only, root and password login turned off
- unattended-upgrades for security updates and fail2ban for login attempts
- firewall only allows ssh, http and https

firewall

    ufw default deny incoming
    ufw allow OpenSSH
    ufw allow 'Nginx Full'
    ufw enable

DEPLOY:

- install nginx, php 8.3 fpm, mysql and composer
- APP_ENV=production and APP_DEBUG=false in .env
- code owned by deploy user, www-data can only write to storage and bootstrap/cache
- nginx points to public folder and only index.php can run as php

commands

    cd /var/www/mining
    composer install --no-dev --optimize-autoloader
    php artisan migrate --force
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache

SSL:

- free lets encrypt cert with certbot, auto renews and redirects http to https
- SESSION_SECURE_COOKIE=true so cookies only go over https

command

    certbot --nginx -d example.com

BACKUPS:

- database every night with mysqldump --single-transaction
- avatars folder storage/app/private
- .env kept in a password manager, not in backups
- backup runs as root cron job, not www-data, so a hacked web server cant touch it
- encrypted with a public key (age or gpg) before upload, private key is not on the server
- uploaded to s3 or r2 with a key that can only upload, cant list, download or delete
- bucket has object lock for 30 days so nobody can delete or overwrite backups
- other option is a separate backup server that pulls the files, then web server has no backup keys at all
- keep 14 daily, 8 weekly and 6 monthly
- test a restore once a month
