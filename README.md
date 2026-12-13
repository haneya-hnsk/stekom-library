# STEKOM Library

STEKOM Library is a Laravel application for managing a book catalog, stock,
barcode registration, and physical or digital book loans.

## Requirements

Install the tools and PHP extensions listed in [requirements.txt](requirements.txt).
In particular, the default database uses SQLite and requires the `pdo_sqlite`
and `sqlite3` PHP extensions.

## Fork and clone

1. Fork `haneya-hnsk/stekom-library` on GitHub.
2. Clone your fork and enter the project directory in PowerShell:

   ```powershell
   git clone https://github.com/<your-github-username>/stekom-library.git
   Set-Location stekom-library
   ```

## First-time setup (PowerShell)

Create the local environment file and SQLite database if they do not already
exist:

```powershell
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
}

if (-not (Test-Path database\database.sqlite)) {
    New-Item -ItemType File -Path database\database.sqlite | Out-Null
}
```

In `.env`, keep `DB_CONNECTION=sqlite` and set `SESSION_DRIVER=file`. The
example environment currently selects database-backed sessions, but this
project does not include a sessions-table migration.

Install dependencies, generate the app key, run migrations, and build frontend
assets:

```powershell
composer run setup
```

Add the sample catalog and loan records:

```powershell
php artisan db:seed
```

The seeder is safe to rerun; it does not duplicate its demo books or loans.

## Run the application

Start the Laravel server, queue worker, and Vite development server:

```powershell
composer run dev
```

Open [http://localhost:8000](http://localhost:8000). Stop the processes with
`Ctrl+C`.

The barcode scanner uses the device camera. Camera access requires browser
permission and a secure context: use `localhost` for local development or
HTTPS when deployed.

## Pull updates into your fork

Commit or stash local work before syncing. From the project directory, add the
upstream remote once, then merge the latest `main` branch into your fork:

```powershell
git remote add upstream https://github.com/haneya-hnsk/stekom-library.git
git fetch upstream
git switch main
git merge upstream/main
git push origin main
```

If `upstream` is already configured, skip the `git remote add` command. After
pulling updates:

```powershell
composer install
npm install
php artisan migrate
```

Run `npm run build` if frontend dependencies or assets changed. Run
`php artisan db:seed` if you want to add any new demo records.

## Tests

Run the Laravel test suite with:

```powershell
php artisan test --compact
```

## Local data and secrets

`.env` and `database/database.sqlite` are local files. Do not commit `.env` or
share it publicly; it may contain machine-specific settings and secrets.
`php artisan migrate:fresh --seed` drops all existing tables before rebuilding
the database, so use it only when you are willing to erase local data.
