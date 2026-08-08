# Content Outline — PDO with MySQL

> The lecture is a single-page handout: [`class_lecture.html`](class_lecture.html). Open it in a
> browser and scroll; the sticky table-of-contents jumps between the four parts.
> This file is the section-by-section reference and presenter notes.
>
> **Format:** ~20 min walking through the page, then the ~60 min hands-on lab
> ([`LAB.md`](LAB.md)).
> **Audience:** comfortable with the classes and Composer project from the
> `modern-php-workshop` session, but new to talking to a real database from PHP.
> **Design:** light, PHP-branded (indigo/violet #777bb4); Space Grotesk + Inter +
> JetBrains Mono — the same design system as `modern-php-workshop/index.html`.

The page is one continuous document in four numbered parts that take the
in-memory `User` objects from the last session and give them a permanent home
in MySQL.

---

## Intro (hero + roadmap)

- **Hero** — *PDO with MySQL.* "You generated users in memory. Now let's give
  them a home."
- **Roadmap card** — the four steps: (1) why PDO, (2) connecting, (3) prepared
  statements & CRUD, (4) transactions & errors → next session: the ORM.

## Part 01 — Why PDO? (the extension that replaced a security hole)

- **What is PDO?** — the plain definition: PHP Data Objects, the DB layer built
  into PHP; one object-oriented API (the `PDO` connection + `PDOStatement`
  query) across many drivers; you still write SQL; not an ORM.
- **`mysql_*` has been removed** — deprecated in PHP 5.5, removed in PHP 7; `mysqli` vs
  `PDO` (one API, many drivers).
- **The takeaway: use PDO** — a short paragraph (no code triptych): `mysqli` works but is
  MySQL-only with more ceremony; the workshop uses PDO, one modern API that makes prepared
  statements the natural way to query. Sets up why the rest of the session is PDO.
- **The SQL injection vulnerability** — a clearly-labeled *NEVER* example of concatenated
  SQL (`... WHERE id = $id`), never used in the solution, next to the prepared
  fix using `:id`.
- **One API, many drivers** — DSN prefixes for MySQL, PostgreSQL, SQLite; PDO
  code barely changes when the backend does.

## Part 02 — Connecting (the DSN, credentials, and two options)

- **DSN anatomy** — `mysql:host=…;port=…;dbname=…;charset=utf8mb4`, piece by
  piece.
- **Where the credentials live — `config.php`** — the `config.php` file that
  `return`s a plain array, env-overridable (`DB_HOST`…`DB_PASS`); credentials kept
  out of the class that opens the connection.
- **The connection & its two options** — `Database::connect()` loads `config.php`,
  builds the DSN, and opens PDO with the two options that matter (`PDO::ATTR_ERRMODE`,
  `PDO::ATTR_DEFAULT_FETCH_MODE`); the full body from `solution/src/Database.php`,
  byte-identical. Includes the small UML class diagram: a stateless `«factory»` with
  one underlined `«static»` method, `connect() : PDO`, and no instance state.

## Part 03 — Prepared Statements & CRUD ★ (the core lesson)

- **The repository pattern** — the class that owns all SQL for one entity: the
  `UserRepository` shape (constructor takes `PDO`; `all`/`find`/`create`/…) and
  one-line wiring (`new UserRepository(Database::connect())`). The payoff is stated
  in one sentence (SQL in one place, callers get `User` objects, safe by
  construction), with a light aside that Laravel later formalizes this as a *model* —
  the heavy rationale/Eloquent framing is intentionally trimmed for a shaky cohort.
  Includes an inline SVG diagram of the layers — your app → `UserRepository` →
  PDO → MySQL server — with PDO and MySQL bracketed as "hidden behind the repo".
- **The `UserRepository` class** — a UML class diagram (private `pdo`; the six
  public methods + private `hydrate`) plus a table explaining each method's
  purpose (`all`/`find`/`create`/`update`/`delete`/`seedMany`/`hydrate`).
- **The domain it returns — `User` & `Status`** — a UML class diagram of the
  two reused domain types: the readonly `User` entity (name/age/address/email/
  status/id + `getDisplayName()`) with a `has-a` association to the backed
  `Status` enum (active/inactive/pending). The DB `ENUM` mirrors the PHP enum.
- **Named vs positional parameters** — `?` placeholders vs `:name`
  placeholders; why the solution uses named parameters everywhere.
- **Fetch modes** — `fetch()` (one row), `fetchAll()` (every row),
  `fetchObject()` (as an object); plus a **when to `execute()` vs `fetch()`**
  note + table (every query calls `execute()`; only `SELECT`s fetch; writes use
  `lastInsertId()` / `rowCount()`).
- **Even a plain `SELECT` uses `prepare()`** — `UserRepository::all()`
  uses `prepare()`/`execute()`, never `query()`.
- **Read one — `find()`**, **Create — `create()`**, **Update — `update()`**,
  **Delete — `delete()`** — each its own filename-tabbed code card, lifted
  byte-identical from `solution/src/UserRepository.php`.

## Part 04 — Transactions & Errors (the Laravel — er, MySQL — bridge)

- **All-or-nothing writes** — `beginTransaction()` / `commit()` / `rollBack()`;
  the real `seedMany()` card.
- **Catching `PDOException`** — setting `ATTR_ERRMODE` to `ERRMODE_EXCEPTION` turns failures (e.g. a
  duplicate email hitting the `UNIQUE` key) into catchable exceptions instead
  of silent `false` returns.
- **Recap — persistence, implemented safely** — the four parts, then a **query
  builder / Eloquent ORM teaser** (named, not taught — next session).

## Hands-on

- **Project structure** — an annotated, color-coded file-tree diagram of
  the folder layout (`class_lecture.html`, `LAB.md`, `schema.sql`, `solution/…`),
  shown just before the handoff so the pieces have a place to land.
- **Persist users to a database** — hand off to [`LAB.md`](LAB.md); `solution/` is
  the safety net.
- The handout reminds presenters/learners to have MySQL running and
  `schema.sql` imported before starting.

---

## Notes for the presenter

- **MySQL must be running**, and `schema.sql` must be imported once before the
  lecture or the lab: `mysql -u root < schema.sql`.
- **Reset between runs** — re-import `schema.sql` (it drops and recreates the
  `users` table) if you want a clean slate for a repeat demo or a new group of
  learners.
- **The ORM and JOINs are next-session material.** This session deliberately
  stops at hand-written PDO queries against a single table; Eloquent /
  query-builder is named only as a teaser in Part 04 — don't go deep.
- Keep code examples in sync across `class_lecture.html`, `LAB.md`, and `solution/`.
  All code targets PHP 8.1+.
- No build step — `class_lecture.html` loads highlight.js from a CDN, same as
  `modern-php-workshop`.
