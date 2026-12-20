# Dailyexpense

> **Demo application:** this app is for demonstration purposes only. Do not
> enter any real or personal data (including real names, passwords, bank
> details, card numbers, or sensitive expense notes).

Dailyexpense is a Laravel application. It requires PHP 8.3 or newer and is
configured for PHP 8.4 with Laravel 13.

## Local setup

1. Install PHP 8.4 with the PDO MySQL, mbstring, OpenSSL, and fileinfo extensions,
   plus Composer.
2. Install PHP dependencies:

   ```sh
   composer install
   ```

3. Create a local environment file and generate an application key:

   ```sh
   cp .env.example .env
   php artisan key:generate
   ```

4. Create a MySQL database and import **one** of the SQL dumps in `info/`.
   The dumps use different database names: `daily_expeniture.sql` targets
   `daily_expeniture`, while `dailyex1_penses.sql` targets `dailyex1_penses`.
   Set `DB_DATABASE` in `.env` to the database you imported, and set its
   connection credentials there.
5. Run the application with the existing `public_html` document root:

   ```sh
   php -S 127.0.0.1:8000 -t public_html server.php
   ```

The included SQL files are legacy data dumps, not Laravel migration files.
Import one into an empty database; do not run `php artisan migrate` against an
imported dump.

Passwords are stored with bcrypt. If you use a database created from an older
dump, widen the password column once:

```sql
ALTER TABLE users MODIFY password VARCHAR(255) NOT NULL;
```

The current dumps in `info/` already use `VARCHAR(255)`.

For production, point the web server document root at `public_html`, set
`APP_DEBUG=false`, generate a unique `APP_KEY`, and configure database
credentials and writable `storage/` directories for the deployment.

## Docker deployment

Docker Compose reads `.env` by default, which is the local development file
with `DB_HOST=127.0.0.1` and the local Apache URL. Use a separate environment
file for Docker:

1. Copy `.env.docker.example` to `.env.docker` and set `APP_KEY`, `APP_URL`,
   `APP_BIND_IP`, and the database passwords.
2. `APP_URL` must exactly match the URL opened in the browser. For example, if
   the app is opened at `http://192.168.178.58:8081`, set
   `APP_URL=http://192.168.178.58:8081`.
3. To allow other devices on the LAN to connect, set `APP_BIND_IP=0.0.0.0`
   (or the host's LAN address) and allow port 8081 in the firewall. With
   `127.0.0.1` the port is reachable only from the Docker host itself.
   Compose defaults to `0.0.0.0` when `APP_BIND_IP` is not set.
4. Start the containers with the Docker environment file:

   ```sh
   docker compose --env-file .env.docker up -d --build
   ```

5. Check the result:

   ```sh
   docker compose --env-file .env.docker ps
   curl -I http://192.168.178.58:8081/
   ```

If redirects, emails or generated links point to the wrong host, `APP_URL`
does not match the browser URL.

## Tests

Run the application tests with:

```sh
composer test
```
