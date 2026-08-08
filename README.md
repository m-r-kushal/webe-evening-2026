# PDO with MySQL Workshop

A short workshop that takes developers through **persisting data with PDO**: connecting to
MySQL, prepared statements, full CRUD, and transactions with proper error handling.

**Format:** a ~20-minute lecture (a single-page handout), then a ~60-minute hands-on lab.

Last session (`modern-php-workshop`) you generated users in memory with Faker. This
session, you persist them to a real MySQL database with PDO.

## Contents

| File / folder | What it is |
|---------------|------------|
| [`class_lecture.html`](class_lecture.html) | The lecture — a single-page handout. Open in any browser and scroll. |
| [`LAB.md`](LAB.md) | The hands-on lab. Students wire up a database connection and a repository from a starter project. |
| [`schema.sql`](schema.sql) | The `users` table + seed rows. Import this once before the lab. |
| [`solution/`](solution/) | Complete, working version of the lab (instructor / safety net). |

## For students

1. Read through the lecture (`class_lecture.html`).
2. Open [`LAB.md`](LAB.md) and follow it from the top — you'll connect to MySQL with PDO
   and build a repository that reads, writes, updates, and deletes real rows.

**Prerequisites:** PHP 8.1+, [Composer](https://getcomposer.org/), and a running MySQL
server. Check with `php -v`, `composer --version`, and `mysql --version`.

## Quick start

```bash
mysql -u root -p < schema.sql
cd solution && composer install && php index.php
```

If your local MySQL `root` user has a password, enter it at the `-p` prompt for the
`mysql` command. For `php index.php`, set the same password via an environment variable —
`config.php` reads it from `DB_PASS`:

```bash
export DB_PASS=yourpassword
php index.php
```

## What you'll learn

- **Connecting** — the DSN string, credentials, and the PDO options every connection
  should set (`ERRMODE_EXCEPTION`, `FETCH_ASSOC`, real prepared statements)
- **Prepared statements** — binding parameters instead of interpolating values into SQL
- **Full CRUD** — create, read, update, and delete rows through a small repository class
- **Transactions and error handling** — grouping multiple writes into one unit of work,
  and rolling back cleanly when something fails

## For instructors

- Lecture: `class_lecture.html`.
- Lab: `LAB.md`.
- Reference solution: `solution/`.
