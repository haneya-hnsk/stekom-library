# Stekom Library

Stekom Library is a Laravel application. This guide explains how to set it up on
a new computer for local development.

This App is built by me and one of my colleague for last semester web programming task

## Requirements

Install the tools and PHP extensions listed in [requirements.txt](requirements.txt)
before setting up the project. This is a PHP/Node.js project; `requirements.txt`
is an environment checklist, not a Python package list.

## Set up on another computer

1. Get the project files on the new computer by cloning the repository or
   copying the project folder. If cloning:

   ```sh
   git clone <repository-url>
   cd stekom-library
   ```

2. From the project root, install the PHP dependencies, create local
   configuration, generate an application key, migrate the SQLite database,
   install JavaScript dependencies, and build the frontend:

   ```sh
   composer run setup
   ```

   This creates `.env` from `.env.example` if it does not exist. The default
   configuration uses SQLite and creates the database locally. If you have
   custom settings, edit `.env` after setup.

3. Start the development server, queue worker, and Vite:

   ```sh
   composer run dev
   ```

4. Open [http://localhost:8000](http://localhost:8000). Press `Ctrl+C` in the
   terminal to stop the development processes.

## Starting it later

After the first setup, start the project from its root directory with:

```sh
composer run dev
```

If frontend dependencies have changed, run `npm install` and then
`npm run build`. If new database migrations were added, run
`php artisan migrate`.

## Moving project files safely

Keep `composer.json`, `composer.lock`, `package.json`, and the application source
files when copying or publishing the project. Do not copy `vendor/` or
`node_modules/`; the setup command installs those on the new computer.

Keep `.env` local to each computer and do not share it publicly. It can contain
machine-specific settings and secrets. The setup command creates a new `.env`
and application key on the new computer. The SQLite database is local too; if
you need to move existing data, transfer `database/database.sqlite` securely
after setup.
"# stekom-library" 
