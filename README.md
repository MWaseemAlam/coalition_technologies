# Task Manager

A small Laravel application for managing tasks. Tasks belong to a project, are listed in
priority order, and can be re-prioritised by dragging them around the page.

## Features

- **Create, edit, delete tasks** — each task stores a name, a priority, and `created_at` /
  `updated_at` timestamps.
- **Drag-and-drop reordering** — dropping a task in a new spot rewrites the priorities of the
  whole list: the task at the top becomes #1, the next #2, and so on.
- **Projects** — every task belongs to a project. A dropdown at the top of the page filters the
  list down to the selected project, and projects can be created or deleted from the same page.
- **MySQL storage** — all data is persisted via Eloquent models and migrations.

## Requirements

| Dependency | Version                           |
| ---------- | ---------------------------------- |
| PHP        | 8.3 or newer                       |
| Composer   | 2.x                                 |
| MySQL      | 8.0 or newer (or MariaDB 10.6+)     |
| Node.js    | 20 or newer (for the asset build)   |

Built on Laravel 12.

## Setup

### 1. Install dependencies

```bash
git clone https://github.com/MWaseemAlam/coalition_technologies task-manager
cd task-manager
composer install
npm install
```

### 2. Create the database

```sql
CREATE DATABASE coalition_technologies CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 3. Configure the environment

```bash
cp .env.example .env
php artisan key:generate
```

Then point the database credentials in `.env` at the database you just created:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=coalition_technologies
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Create the tables and demo data

```bash
php artisan migrate --seed
```

The seeder adds two example projects with a handful of tasks. Skip `--seed` to start empty — you
can create your first project from the UI instead.

### 5. Build the front-end assets

```bash
npm run build
```

### 6. Serve the application

```bash
php artisan serve
```

The app is then available at <http://127.0.0.1:8000>, which redirects to `/tasks`.

> Steps 1 and 3–5 are also wrapped up in a single command: `composer run setup`.

### Working on the code

Run Vite in watch mode instead of building once, so changes to Blade, CSS and JS are hot-reloaded:

```bash
npm run dev
```

### Serving with Apache / Nginx (e.g. WAMP, XAMPP, Valet)

Point the virtual host's document root at the **`public/`** directory, never at the project root.
With WAMP, placing the project in `www/` and browsing to `http://localhost/task-manager/public`
also works.

## Tests

```bash
php artisan test
```

The suite runs against an in-memory SQLite database (configured in `phpunit.xml`), so it never
touches your MySQL data. It covers creating, renaming, moving and deleting tasks, the resulting
priority bookkeeping, the reorder endpoint and its validation, and the project filter.

## Deployment

```bash
# 1. Install production dependencies
composer install --no-dev --optimize-autoloader
npm ci && npm run build

# 2. Configure the environment
cp .env.example .env        # then edit it: APP_ENV=production, APP_DEBUG=false, APP_URL, DB_*
php artisan key:generate

# 3. Migrate
php artisan migrate --force

# 4. Cache the framework's configuration
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Also make sure that:

- the web server's document root is `public/`;
- `storage/` and `bootstrap/cache/` are writable by the web server user;
- `APP_DEBUG` is `false` and `APP_ENV` is `production`.

After deploying new code, re-run the build and the `*:cache` commands (or `php artisan optimize`).

## How it works

### Priorities

`tasks.priority` is the task's 1-based position **within its project**, so each project keeps its
own gapless `1..N` sequence:

- a new task is appended with the next free priority;
- deleting a task pulls everything below it up one place;
- moving a task to another project appends it to the bottom of the new list and closes the gap it
  left behind;
- dropping a dragged task posts the new order to `POST /tasks/reorder`, which rewrites every
  priority in the project inside a single transaction.

The reorder endpoint rejects any payload that isn't exactly the selected project's task list, so a
stale page can never write a broken sequence. If that happens, the browser reloads to resync with
the database.

### Routes

| Method   | URI                    | Action                                                |
| -------- | ---------------------- | ------------------------------------------------------ |
| `GET`    | `/tasks`               | List the selected project's tasks (`?project={id}`)     |
| `POST`   | `/tasks`               | Create a task                                          |
| `PATCH`  | `/tasks/{task}`        | Rename a task or move it to another project             |
| `DELETE` | `/tasks/{task}`        | Delete a task                                          |
| `POST`   | `/tasks/reorder`       | Persist a new drag-and-drop order                       |
| `POST`   | `/projects`            | Create a project                                       |
| `DELETE` | `/projects/{project}`  | Delete a project and its tasks                         |

### Where things live

```
app/Http/Controllers/         TaskController, ReorderTasksController, ProjectController
app/Http/Requests/            Validation for each write action
app/Models/                   Project (owns the priority bookkeeping) and Task
database/migrations/          projects and tasks tables
resources/views/tasks/        The task list page
resources/views/components/   Layout, alert and task-item Blade components
resources/js/app.js           SortableJS wiring, inline edit toggles, delete confirmations
tests/                        Feature and unit tests
```

### Scope

This is intentionally a single-list task manager with no user accounts: anyone with access to the
app can see and edit every project and task. Authentication/authorization wasn't part of the
brief, so it was left out rather than bolted on — adding it later would mean scoping `Project` and
`Task` queries to the authenticated user and wrapping the routes in `auth` middleware.