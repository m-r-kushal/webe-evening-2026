# Lab — PDO with MySQL

**Time:** ~60 minutes · **You start from the `pdo-mysql-workshop/` folder.**

Last session you built a modern PHP project that generated fake users and printed
them to the screen — then the script ended and every user vanished. Today those users
get a real home: a MySQL database, reached through PDO, with prepared statements doing
all the talking. By the end you'll have a `Database` connection factory, a
`UserRepository` with full CRUD, a transaction that seeds many rows atomically, and a
narrated script that proves the whole thing works end to end.

> **Prerequisites:** PHP 8.1+, [Composer](https://getcomposer.org/), and a running
> MySQL server. Check your tools with `php -v` and `mysql --version`.

> **On Windows?** Commands are written for macOS / Linux (bash). Wherever Windows needs
> different syntax, a **Windows (Command Prompt)** variant follows right below it — run
> those in **`cmd.exe`**, not PowerShell. (PowerShell handles quoting and `<` redirection
> differently; Command Prompt behaves like the examples here.) If a command has no Windows
> variant, it works the same on all three.

> **Stuck at any step?** A complete, working version lives in [`solution/`](solution/).
> Peek at the matching file, get unblocked, and keep going.

---

## Step 1 — Import the database

Everything in this lab reads and writes a `webe_lab` database with one `users` table.
Here's the full schema and seed data, [`schema.sql`](schema.sql):

```sql
-- PDO with MySQL Workshop — schema + seed data.
-- Import once before the lab:  mysql -u root < schema.sql

CREATE DATABASE IF NOT EXISTS webe_lab
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE webe_lab;

DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name       VARCHAR(120)  NOT NULL,
    age        TINYINT UNSIGNED NOT NULL,
    address    VARCHAR(255)  NOT NULL,
    email      VARCHAR(190)  NOT NULL,
    status     ENUM('active', 'inactive', 'pending') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

INSERT INTO users (name, age, address, email, status) VALUES
    ('Ada Lovelace',      36, '12 Analytical Ave, London',      'ada@example.com',     'active'),
    ('Alan Turing',       41, '7 Enigma Rd, Bletchley',         'alan@example.com',    'active'),
    ('Grace Hopper',      52, '3 Compiler Ct, New York',        'grace@example.com',   'inactive'),
    ('Linus Torvalds',    45, '1 Kernel Way, Portland',         'linus@example.com',   'active'),
    ('Margaret Hamilton', 39, '9 Apollo Blvd, Cambridge',       'margaret@example.com','active'),
    ('Dennis Ritchie',    58, '5 Unix St, Murray Hill',         'dennis@example.com',  'inactive'),
    ('Barbara Liskov',    47, '8 Substitution Sq, Boston',      'barbara@example.com', 'pending'),
    ('Ken Thompson',      55, '2 Pipe Ln, Berkeley',            'ken@example.com',     'pending');
```

Import it:

```bash
mysql -u root -p < schema.sql
```

`-p` makes the client prompt you for your MySQL root password. If your local root
account has no password, just press Enter at the prompt (some setups also accept
dropping `-p` entirely — try that if the prompt trips you up).

> If your MySQL root **does** have a password, remember it — you'll need it again in
> Step 6. Either type it at the prompt each time, or set it once so the PHP solution
> picks it up automatically. `config.php` (Step 3) reads `DB_PASS` straight out of the
> environment:
>
> - macOS / Linux: `export DB_PASS=yourpassword`
> - Windows (Command Prompt): `set DB_PASS=yourpassword`
>
> The variable only lives for the current terminal session, so set it in the same window
> you'll run `php` from.

**Checkpoint:** confirm the table exists and has 8 rows.

```bash
mysql -u root -p -e "SELECT COUNT(*) AS n FROM webe_lab.users;"
```

```
+---+
| n |
+---+
| 8 |
+---+
```

---

## Step 2 — Composer setup

This is the same PSR-4 move from last session's `user-generator`, just in a new folder.
Create `solution/composer.json` (or edit the one already scaffolded for you):

```json
{
    "name": "workshop/pdo-mysql",
    "description": "PDO with MySQL Workshop - persist users to a database (instructor solution)",
    "require": {
        "php": ">=8.1",
        "ext-pdo": "*",
        "ext-pdo_mysql": "*",
        "fakerphp/faker": "^1.23"
    },
    "autoload": {
        "psr-4": {
            "App\\": "src/"
        }
    }
}
```

Two new lines worth noticing: `ext-pdo` and `ext-pdo_mysql` under `require`. They don't
download anything — Composer just refuses to install if those PHP extensions aren't
enabled, so a missing extension fails loudly at `composer install` instead of quietly
at runtime.

The `autoload` block is the same rule as last time: *any class in the `App\` namespace
lives in `src/`*. `App\Database` → `src/Database.php`, `App\UserRepository` →
`src/UserRepository.php`.

Install:

```bash
cd solution
composer install
```

**Checkpoint:** `vendor/autoload.php` exists and `composer.lock` was created.

```bash
ls vendor/autoload.php composer.lock
```

**Windows (Command Prompt):**

```bat
dir vendor\autoload.php composer.lock
```

---

## Step 3 — `config.php` and `Database.php`

### `config.php`

Connection settings don't belong hard-coded inside your classes — they belong in one
place you can override per environment. Create `config.php` in `solution/`:

```php
<?php

declare(strict_types=1);

// Database connection settings. Override any value with an environment variable,
// e.g. DB_HOST, DB_PASS — handy for CI or a shared classroom server.
return [
    'host'    => getenv('DB_HOST') ?: '127.0.0.1',
    'port'    => getenv('DB_PORT') ?: '3306',
    'dbname'  => getenv('DB_NAME') ?: 'webe_lab',
    'user'    => getenv('DB_USER') ?: 'root',
    'pass'    => getenv('DB_PASS') ?: '',
    'charset' => 'utf8mb4',
];
```

This file just `return`s a plain array — no class, no framework. Each value falls back
to a sane local default (`127.0.0.1`, `root`, no password) but can be overridden with an
environment variable, which is exactly how `DB_PASS` finds its way in if you exported
it in Step 1.

### `Database.php`

Create `src/Database.php`:

```php
<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * Builds a correctly-configured PDO connection to MySQL.
 *
 * The whole "connecting" lesson in one place: load the settings, build the
 * DSN, then open one PDO connection with the two options that matter.
 */
final class Database
{
    public static function connect(): PDO
    {
        // 1. Load the credentials and settings from config.php.
        $config = require __DIR__ . '/../config.php';

        // 2. Build the DSN — driver + where the database lives + charset.
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['dbname'],
            $config['charset'],
        );

        // 3. Open the connection. User and password are separate
        //    arguments — never part of the DSN.
        return new PDO($dsn, $config['user'], $config['pass'], [
            // Turn silent failures into exceptions we can catch.
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // Rows come back as associative arrays by default.
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
}
```

Two things worth slowing down on:

**The DSN.** `mysql:host=127.0.0.1;port=3306;dbname=webe_lab;charset=utf8mb4` is a
single connection string: the driver (`mysql:`), then `key=value` pairs telling PDO
*which server*, *which port*, *which database*, and *which character set* to use.
Credentials (`user`/`pass`) are **not** part of the DSN — they're separate constructor
arguments, so they never end up printed in a stack trace alongside the DSN string.

**The two options**, passed as the fourth constructor argument:

| Option | Value | Why |
|---|---|---|
| `PDO::ATTR_ERRMODE` | `PDO::ERRMODE_EXCEPTION` | Without this, a failed query returns `false` and fails *silently*. With it, PDO throws a `PDOException` you can catch — you find out immediately, not three lines later. |
| `PDO::ATTR_DEFAULT_FETCH_MODE` | `PDO::FETCH_ASSOC` | Rows come back as `['name' => 'Ada', ...]` instead of a numbered-and-named hybrid array. One predictable shape everywhere. |

**Checkpoint:** a 3-line inline connect test. From `solution/`, run:

```bash
php -r "require 'vendor/autoload.php'; var_dump(App\Database::connect()->query('SELECT 1')->fetch());"
```

```
array(1) {
  ["1"]=>
  string(1) "1"
}
```

If you see a `PDOException` instead, MySQL probably isn't running, or your
`DB_USER`/`DB_PASS` don't match your local root credentials (see Step 1's note about
`DB_PASS`).

---

## Step 4 — `UserRepository`, method by method

One class, one job: every piece of SQL that touches the `users` table lives here, and
every single query is a **prepared statement**. Not "most of them" — all of them.
Values are never concatenated into a SQL string, not even values you're sure are safe.
That's the whole discipline this class teaches.

Start the file:

```php
<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;

/**
 * All database access for users. Every method uses a prepared statement —
 * no value is ever glued into the SQL string.
 */
final class UserRepository
{
    public function __construct(private readonly PDO $pdo) {}

    // ...methods go here...

    /** Turn one database row into a User object. */
    private function hydrate(array $row): User
    {
        return new User(
            name: $row['name'],
            age: (int) $row['age'],
            address: $row['address'],
            email: $row['email'],
            status: Status::from($row['status']),
            id: (int) $row['id'],
        );
    }
}
```

`hydrate()` is the one place a raw database row turns back into a typed `App\User`
object — every read method below funnels through it.

### The rhythm every method follows

Before the methods themselves, learn the shape they *all* share. Every query — read or
write, with parameters or without — moves through the same three beats:

1. **`prepare($sql)`** — hand the SQL (with `:named` placeholders, never glued-in values)
   to PDO. You get back a `PDOStatement`: the query, compiled and waiting for its values.
2. **`execute($values)`** — run it, passing the placeholder values *separately*. This
   returns `true`/`false`, and it is the beat **every** query performs, read or write.
3. **`fetch()` / `fetchAll()`** — pull rows back. This beat happens **only for a
   `SELECT`** — there is nothing to fetch after an `INSERT`, `UPDATE`, or `DELETE`.

| Query | After `execute()`… |
|---|---|
| `SELECT` one row | `fetch()` → the row, or `false` |
| `SELECT` many rows | `fetchAll()` → an array of rows |
| `INSERT` | nothing to fetch — call `lastInsertId()` for the new id |
| `UPDATE` / `DELETE` | nothing to fetch — `execute()`'s `true`/`false` is your answer |

Hold that pattern in your head: every method below is just this rhythm wrapped around a
different piece of SQL. If you ever feel lost, find the `prepare` → `execute` → (maybe)
`fetch` and the method will make sense again.

### `all()`

```php
    /** @return User[] */
    public function all(): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users ORDER BY id');
        $stmt->execute();
        $rows = $stmt->fetchAll();

        return array_map([$this, 'hydrate'], $rows);
    }
```

No placeholders needed here — there's no user input in the query — but it's still
`prepare()` then `execute()`, the same two-step shape as every other method. Consistency
beats "this one query is probably fine." `fetchAll()` pulls every row back as an array
of associative arrays; `array_map` hydrates each one into a `User`.

### `find()`

```php
    public function find(int $id): ?User
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->hydrate($row) : null;
    }
```

`:id` is a **named placeholder**, and understanding *why* it's safe is the single most
important idea in this whole lab — so slow down here.

`execute(['id' => $id])` sends the query and the value to MySQL as **two separate
messages**. First the query text — `SELECT * FROM users WHERE id = :id` — goes to the
server, which parses and compiles it while `:id` is still an empty slot. *Then* the value
arrives and drops into that slot as pure **data**. The value never gets the chance to be
read as SQL, because the SQL was already finalized before the value showed up.

Contrast that with the dangerous version — gluing the value straight into the string:

```php
// NEVER do this
$sql = "SELECT * FROM users WHERE id = " . $_GET['id'];
```

If an attacker sends `?id=0 OR 1=1`, that string becomes
`SELECT * FROM users WHERE id = 0 OR 1=1` — and now `OR 1=1` is *part of the query*, so
every row leaks out. Nastier inputs can drop tables entirely. With a prepared statement,
that same `0 OR 1=1` arrives as the *value* of `:id`; MySQL dutifully looks for a user
whose id equals the literal text `"0 OR 1=1"`, finds none, and returns nothing. The
attack can't bend the query because there was never a string-building step for it to
hijack. **That separation — SQL as one message, data as another — is the entire security
model.**

Named placeholders (`:id`) are preferred over positional ones (`?`) because
`execute(['status' => ..., 'id' => ...])` reads like documentation — order doesn't
matter and typos are obvious.

### `create()`

```php
    public function create(User $user): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (name, age, address, email, status)
             VALUES (:name, :age, :address, :email, :status)'
        );
        $stmt->execute([
            'name'    => $user->name,
            'age'     => $user->age,
            'address' => $user->address,
            'email'   => $user->email,
            'status'  => $user->status->value,
        ]);

        return (int) $this->pdo->lastInsertId();
    }
```

Five placeholders, five array keys, one `execute()` call. `$user->status->value` unwraps
the `Status` enum down to the plain string (`'active'`, `'pending'`, ...) the `ENUM`
column expects. `lastInsertId()` asks MySQL for the auto-incremented `id` it just
assigned, so the caller gets a real, persisted `User` id back.

### `update()`

```php
    public function update(int $id, Status $status): bool
    {
        $stmt = $this->pdo->prepare('UPDATE users SET status = :status WHERE id = :id');

        return $stmt->execute(['status' => $status->value, 'id' => $id]);
    }
```

`execute()` itself returns `true`/`false` — no separate check needed. Note the `WHERE`
clause: an `UPDATE` (or `DELETE`) without one touches *every row in the table*. Prepared
statements protect your data from bad input; they do nothing to protect you from a
missing `WHERE`.

### `delete()`

```php
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM users WHERE id = :id');

        return $stmt->execute(['id' => $id]);
    }
```

Same shape as `update()`: prepare, execute with the id, return the boolean result.

**Checkpoint:** with the schema imported and `vendor/` installed, run this inline
script from `solution/` to exercise all four methods:

```bash
php -r "
require 'vendor/autoload.php';
use App\{Database, Status, User, UserRepository};
\$repo = new UserRepository(Database::connect());
echo count(\$repo->all()) . ' users found' . PHP_EOL;
\$id = \$repo->create(new User(name: 'Lab Test', age: 30, address: '1 Test St', email: 'labtest@example.com', status: Status::Pending));
echo 'created #' . \$id . PHP_EOL;
\$repo->update(\$id, Status::Active);
echo 'now: ' . \$repo->find(\$id)->status->value . PHP_EOL;
\$repo->delete(\$id);
echo 'after delete: ' . var_export(\$repo->find(\$id), true) . PHP_EOL;
"
```

**Windows (Command Prompt)** — Command Prompt can't split a `php -r` across lines, so keep it on one line and drop the `\` before each `$`:

```bat
php -r "require 'vendor/autoload.php'; use App\{Database, Status, User, UserRepository}; $repo = new UserRepository(Database::connect()); echo count($repo->all()) . ' users found' . PHP_EOL; $id = $repo->create(new User(name: 'Lab Test', age: 30, address: '1 Test St', email: 'labtest@example.com', status: Status::Pending)); echo 'created #' . $id . PHP_EOL; $repo->update($id, Status::Active); echo 'now: ' . $repo->find($id)->status->value . PHP_EOL; $repo->delete($id); echo 'after delete: ' . var_export($repo->find($id), true) . PHP_EOL;"
```

```
8 users found
created #9
now: active
after delete: NULL
```

(Your new id may differ if you've run this more than once — that's fine, it just means
`AUTO_INCREMENT` kept counting.)

---

## Step 5 — Transactions

Add one more method to `UserRepository`, after `delete()`:

```php
    /**
     * Insert many users as one unit of work: either all rows land, or none do.
     *
     * @param User[] $users
     */
    public function seedMany(array $users): void
    {
        $this->pdo->beginTransaction();

        try {
            foreach ($users as $user) {
                $this->create($user);
            }
            $this->pdo->commit();
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
```

Every `create()` call inside the loop is still its own prepared statement — transactions
don't replace prepared statements, they wrap *several* of them into one all-or-nothing
unit. `beginTransaction()` tells MySQL "hold everything after this until I say
otherwise." If every insert in the loop succeeds, `commit()` makes them all permanent at
once. If *any* of them throws — a duplicate email hitting the `UNIQUE` constraint, a
lost connection, anything — the `catch` block calls `rollBack()` and MySQL discards
every insert from this transaction, as if none of them had happened. Then the exception
is rethrown so the caller still finds out something went wrong.

This is the difference between "3 users inserted, 1 failed, database now has 2 of them
half-seeded" and "either all 3 landed, or the table looks exactly like it did before you
called `seedMany()`."

**Trace the control flow once, slowly**, because the `try`/`catch` is doing real work
here — it's not decoration:

1. `beginTransaction()` opens the transaction. From this point, nothing the loop writes
   is permanent yet — MySQL holds every insert in a pending state.
2. The `foreach` calls `create()` for each user. These are ordinary prepared-statement
   inserts; they simply aren't committed yet.
3. **Happy path:** the loop finishes with no error, execution reaches `commit()`, and
   *all* the pending inserts become permanent together, in one atomic step.
4. **Sad path:** some `create()` throws a `PDOException` mid-loop. PHP abandons the rest
   of the `try` — **skipping `commit()`** — and jumps into the `catch`. There,
   `rollBack()` discards *every* insert since `beginTransaction()`, so the table looks
   untouched. Finally `throw $e` re-raises the error so the caller isn't fooled into
   thinking it worked.

The rule of thumb: **`commit()` only on success, `rollBack()` on any failure, and never
leave a transaction hanging open.** That is exactly why `commit()` sits at the end of the
`try` and `rollBack()` sits in the `catch`.

**Checkpoint:** run the inline check from Step 4 again but seed a batch first:

```bash
php -r "
require 'vendor/autoload.php';
use App\{Database, Status, User, UserRepository};
\$repo = new UserRepository(Database::connect());
\$before = count(\$repo->all());
\$repo->seedMany([
    new User(name: 'Tx One', age: 22, address: 'a', email: 'tx1@example.com', status: Status::Pending),
    new User(name: 'Tx Two', age: 23, address: 'b', email: 'tx2@example.com', status: Status::Pending),
]);
echo (count(\$repo->all()) - \$before) . ' rows added by seedMany' . PHP_EOL;
"
```

**Windows (Command Prompt)** — one line, no `\` before the `$`:

```bat
php -r "require 'vendor/autoload.php'; use App\{Database, Status, User, UserRepository}; $repo = new UserRepository(Database::connect()); $before = count($repo->all()); $repo->seedMany([new User(name: 'Tx One', age: 22, address: 'a', email: 'tx1@example.com', status: Status::Pending), new User(name: 'Tx Two', age: 23, address: 'b', email: 'tx2@example.com', status: Status::Pending)]); echo (count($repo->all()) - $before) . ' rows added by seedMany' . PHP_EOL;"
```

```
2 rows added by seedMany
```

Re-run the schema import to reset back to the 8 canonical rows before moving on:

```bash
mysql -u root -p < ../schema.sql
```

**Windows (Command Prompt):**

```bat
mysql -u root -p < ..\schema.sql
```

(Both run from `solution/`; from the project root, drop the `..` — `mysql -u root -p < schema.sql`.)

---

## Step 6 — Wire `index.php` and run

Everything comes together in one narrated script. Create `index.php` in `solution/`:

```php
<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use App\Database;
use App\Status;
use App\User;
use App\UserRepository;
use Faker\Factory;

$repo  = new UserRepository(Database::connect());
$faker = Factory::create();

// 1. SEED — generate 3 users with Faker and insert them in one transaction.
echo "=== Seeding 3 users (in a transaction) ===" . PHP_EOL;
$repo->seedMany(array_map(fn (): User => new User(
    name: $faker->name(),
    age: $faker->numberBetween(18, 65),
    address: str_replace("\n", ', ', $faker->address()),
    email: $faker->unique()->safeEmail(),
    status: Status::Pending,
), range(1, 3)));

// 2. READ — list everyone.
echo PHP_EOL . "=== All users ===" . PHP_EOL;
$users = $repo->all();
foreach ($users as $user) {
    echo "#{$user->id}  {$user->getDisplayName()} ({$user->email}) · {$user->status->value}" . PHP_EOL;
}

// 3. UPDATE — activate the most recently added user, then prove it changed.
$last = end($users);
echo PHP_EOL . "=== Activating #{$last->id} ===" . PHP_EOL;
$repo->update($last->id, Status::Active);
echo "Status is now: " . ($repo->find($last->id)?->status->value ?? 'unknown') . PHP_EOL;

// 4. DELETE — remove that user, then prove it is gone.
echo PHP_EOL . "=== Deleting #{$last->id} ===" . PHP_EOL;
$repo->delete($last->id);
echo "find(#{$last->id}) now returns: " . var_export($repo->find($last->id), true) . PHP_EOL;
```

Notice the `?->` on `$repo->find($last->id)?->status->value` — the nullsafe operator.
`find()` returns `?User`, so if the row somehow isn't there, the whole chain short-circuits
to `null` instead of crashing on "call to a member function on null." Same instinct as
`?? 'unknown'` right after it: read code defensively, because a database can always
hand you back nothing.

This script needs Faker, so pull it in if you haven't already:

```bash
composer require fakerphp/faker
```

Run it:

```bash
php index.php
```

Expected shape (your Faker-generated names, emails, and ids will differ):

```
=== Seeding 3 users (in a transaction) ===

=== All users ===
#1  ADA LOVELACE (ada@example.com) · active
#2  ALAN TURING (alan@example.com) · active
#3  GRACE HOPPER (grace@example.com) · inactive
#4  LINUS TORVALDS (linus@example.com) · active
#5  MARGARET HAMILTON (margaret@example.com) · active
#6  DENNIS RITCHIE (dennis@example.com) · inactive
#7  BARBARA LISKOV (barbara@example.com) · pending
#8  KEN THOMPSON (ken@example.com) · pending
#9  RANDOM NAME (random9@example.com) · pending
#10  RANDOM NAME (random10@example.com) · pending
#11  RANDOM NAME (random11@example.com) · pending

=== Activating #11 ===
Status is now: active

=== Deleting #11 ===
find(#11) now returns: NULL
```

That's connect → transactional seed → read → update → delete, all against a real
MySQL database, all through prepared statements.

Reset the table so the lab is repeatable for your next run:

```bash
mysql -u root -p < ../schema.sql
```

**Windows (Command Prompt):**

```bat
mysql -u root -p < ..\schema.sql
```

(run from `solution/`; from the project root, drop the `..` — `mysql -u root -p < schema.sql`)

🎉 You persisted PHP objects to MySQL by hand: a DSN, connection options, prepared
statements for every query, and a transaction that keeps a batch insert all-or-nothing.

---

## Troubleshooting

| Symptom | Fix |
|---------|-----|
| `SQLSTATE[HY000] [1045] Access denied for user 'root'@...` | Your MySQL root password doesn't match `config.php`. Set it before running PHP — `export DB_PASS=yourpassword` (macOS/Linux) or `set DB_PASS=yourpassword` (Windows cmd) — or edit `config.php`'s `pass` fallback for local testing (never commit a real password). |
| `SQLSTATE[HY000] [2002] Connection refused` | MySQL isn't running. Start it however your machine does — macOS/Linux: `brew services start mysql` or `mysql.server start`; Windows: `net start MySQL` (the service name may differ, e.g. `MySQL80`; check `services.msc`), or start it from the XAMPP/Laragon control panel — then try again. |
| `SQLSTATE[42S02]: Base table or view not found: ... users` | You haven't imported `schema.sql` yet, or imported it against the wrong database. Re-run Step 1. |
| `Class "App\Database" not found` | Check the file is `src/Database.php`, starts with `namespace App;`, and you ran `composer install` (or `composer dump-autoload` after adding it). |
| `SQLSTATE[23000]: Integrity constraint violation ... Duplicate entry ... uq_users_email` | You tried to insert an email that's already in the table (the `UNIQUE` constraint from `schema.sql` doing its job). Re-run Step 1 to reset the seed data. |

---

## Stretch goals (if you finish early)

1. **Add a search method.** Write `UserRepository::findByStatus(Status $status): array`
   using a prepared `SELECT ... WHERE status = :status`, returning hydrated `User[]`.
2. **Guard against duplicate emails yourself.** Before `seedMany()`'s transaction, add a
   `findByEmail(string $email): ?User` lookup and skip (or throw on) a duplicate instead
   of letting MySQL's `UNIQUE` constraint throw first.
3. **Add pagination.** Extend `all()` into `paginate(int $page, int $perPage): array`
   using `LIMIT :limit OFFSET :offset` — both still named placeholders, never
   string-built.

Compare your work against [`solution/`](solution/) when you're done.

---

## Where this goes next — Eloquent

Look at what you just wrote by hand:

- A DSN string and two connection options, wrapped in one `Database::connect()`.
- Every single query going through `prepare()` + `execute()` with named placeholders —
  never a concatenated string.
- A `beginTransaction()` / `commit()` / `rollBack()` pair keeping a batch insert
  all-or-nothing.

An ORM like Laravel's **Eloquent** (or a query builder like Doctrine DBAL) generates
these exact prepared statements for you, behind a friendlier API:

```php
User::where('status', 'active')->get();
```

...compiles down to the same `SELECT * FROM users WHERE status = :status` with a bound
parameter that you just wrote by hand in `find()`. Nothing about that call is new magic
— it's `UserRepository`, generalized. Understanding what's underneath is exactly what
lets you debug it, or drop down to raw PDO, when the ORM's abstraction gets in your way.
