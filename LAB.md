# Lab — Eloquent & Blade

**Time:** ~60 minutes · **You start from the working PDO solution.**

Last session you built the data layer by hand: a `Database` connection factory, a
`UserRepository` holding every prepared statement, and pages that mixed queries, HTML and
`htmlspecialchars()` in the same file. It works. Today you replace both halves of it —
the queries with **Eloquent**, the markup with **Blade** — and the application must
behave *identically* when you're done. Same pages, same alerts, same validation, a
fraction of the code.

By the end you'll have one model class in place of three files, a bootstrap that wires up
the ORM and the template engine, and three controllers whose entire job is: fetch data,
render a view.

> **Prerequisites:** PHP 8.1+, [Composer](https://getcomposer.org/), a running MySQL
> server, and last session's PDO solution. Check your tools with `php -v` and
> `mysql --version`.

> **On Windows?** Commands are written for macOS / Linux (bash). Wherever Windows needs
> different syntax, a **Windows (Command Prompt)** variant follows right below it — run
> those in **`cmd.exe`**, not PowerShell. If a command has no Windows variant, it works
> the same on all three.

> **Stuck at any step?** A complete, working version lives in [`solution/`](solution/).
> Peek at the matching file, get unblocked, and keep going.

---

## Step 1 — Where you're starting from

Nothing about the database changes today. Same `webe_lab` database, same `users` table,
same eight seed rows — [`schema.sql`](schema.sql) is untouched by this session.

Import it if you haven't (or re-import to get back to a clean eight rows):

```bash
mysql -u root -p < schema.sql
```

**Windows (Command Prompt):** same command.

> If your MySQL root has a password, either type it at the prompt each time or export it
> once so PHP picks it up — `config.php` reads `DB_PASS` from the environment:
>
> - macOS / Linux: `export DB_PASS=yourpassword`
> - Windows (Command Prompt): `set DB_PASS=yourpassword`

**Checkpoint:** eight rows, and the PDO version still runs.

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

Here is what you're about to delete. Keep it open in a tab — every step below is a
before/after against it:

| File | What it does today |
|---|---|
| `src/Database.php` | Builds the DSN, opens one configured `PDO` |
| `src/UserRepository.php` | Six methods, six hand-written prepared statements, plus `hydrate()` |
| `src/User.php` | The readonly entity `hydrate()` constructs |
| `src/Status.php` | The backed enum — **this one survives untouched** |
| `index.php` / `create.php` / `delete.php` | Query at the top, HTML below, `<?= ?>` threaded through it |

---

## Step 2 — Install Eloquent and BladeOne

Both tools are ordinary Composer packages. Neither one drags Laravel in with it.

```bash
cd solution
composer require illuminate/database
composer require eftec/bladeone
```

| Package | What it gives you |
|---|---|
| `illuminate/database` | Eloquent — the real one, the same code Laravel ships |
| `eftec/bladeone` | Blade templating in a single class, no framework container required |

Your `composer.json` should now look like this:

```json
{
    "name": "workshop/pdo-mysql",
    "description": "PDO with MySQL Workshop - persist users to a database (instructor solution)",
    "require": {
        "php": ">=8.1",
        "ext-pdo": "*",
        "ext-pdo_mysql": "*",
        "fakerphp/faker": "^1.23",
        "illuminate/database": "^13.24",
        "eftec/bladeone": "^4.19"
    },
    "autoload": {
        "psr-4": {
            "App\\": "src/"
        }
    }
}
```

Notice what *stays*: `ext-pdo` and `ext-pdo_mysql`. Eloquent doesn't replace PDO, it sits
on top of it and opens a `PDO` connection internally — pull the extension and the ORM
stops working too. The `autoload` rule is unchanged as well, which matters in Step 4.

**Checkpoint:** both packages resolved.

```bash
composer show --direct
```

```
eftec/bladeone      4.19.1  The standalone version Blade Template Engine fr...
fakerphp/faker      1.24.1  Faker is a PHP library that generates fake data...
illuminate/database 13.24.0 The Illuminate Database package.
```

---

## Step 3 — `bootstrap.php`

Right now every page starts with `require 'vendor/autoload.php'` and builds its own
repository. Replace that with one file that wires up both tools once. Create
`bootstrap.php` in `solution/`:

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use eftec\bladeone\BladeOne;
use Illuminate\Database\Capsule\Manager as Capsule;

// Same config.php as the PDO lesson — only the key names differ from what
// Capsule expects, so we map them here.
$dbConfig = require __DIR__ . '/config.php';

$db = new Capsule;
$db->addConnection([
    'driver'    => 'mysql',
    'host'      => $dbConfig['host'],
    'port'      => $dbConfig['port'],
    'database'  => $dbConfig['dbname'],
    'username'  => $dbConfig['user'],
    'password'  => $dbConfig['pass'],
    'charset'   => $dbConfig['charset'],
    'collation' => 'utf8mb4_unicode_ci',
    'prefix'    => '',
]);

// setAsGlobal() lets models resolve the connection without being handed one;
// bootEloquent() switches the query builder on for Model subclasses.
$db->setAsGlobal();
$db->bootEloquent();

// Blade: where the templates live, where the compiled PHP is cached.
$views = __DIR__ . '/views';
$cache = __DIR__ . '/cache';

$view = new BladeOne($views, $cache, BladeOne::MODE_AUTO);
```

**Slow down on the connection array.** `config.php` returns `dbname`, `user` and `pass`.
Capsule wants `database`, `username` and `password`. Copy the array across without
renaming those three keys and every credential silently arrives as `null` — you get
`Access denied for user ''@'localhost'` while `config.php` sits there looking perfectly
correct. This is the single most common way to lose twenty minutes today.

The three calls that follow, in order:

| Call | Why it's there |
|---|---|
| `addConnection([...])` | Registers the credentials — last session's DSN lesson, as an array instead of a string |
| `setAsGlobal()` | Makes this the default connection so a model can find it alone. This is why `User::all()` needs no wiring |
| `bootEloquent()` | Starts the ORM. Without it you have a query builder, but `Model` subclasses have nothing to resolve against |

Blade compiles each template to plain PHP and caches it, so create that folder and keep
it out of Git — it's build output, not source:

```bash
mkdir -p cache views
printf '*\n!.gitignore\n' > cache/.gitignore
```

**Windows (Command Prompt):**

```bat
mkdir cache views
echo * > cache\.gitignore
```

**Checkpoint:** the connection works through Capsule. From `solution/`:

```bash
php -r "require 'bootstrap.php'; use Illuminate\Database\Capsule\Manager as Capsule; var_dump(Capsule::select('SELECT 1 AS ok'));"
```

```
array(1) {
  [0]=>
  object(stdClass)#18 (1) {
    ["ok"]=>
    int(1)
  }
}
```

If you get `Access denied` instead, re-read the three key names above before anything
else.

---

## Step 4 — The model

This is the step that deletes the most code. Create `src/Model/User.php`:

```php
<?php

declare(strict_types=1);

namespace App\Model;

use App\Status;
use Illuminate\Database\Eloquent\Model;

class User extends Model
{
    /** Eloquent would guess "users" from the class name; being explicit is cheap. */
    protected $table = 'users';

    /**
     * The table has created_at (filled by the column default) but no updated_at,
     * so let the database own the timestamps instead of Eloquent.
     */
    public $timestamps = false;

    /** Only these may be set from a mass-assignment array like User::create($_POST). */
    protected $fillable = ['name', 'age', 'address', 'email', 'status'];

    /** Hand back real types — including the same Status enum the PDO lesson used. */
    protected $casts = [
        'age'    => 'integer',
        'status' => Status::class,
    ];

    public function getDisplayName(): string
    {
        return strtoupper($this->name);
    }
}
```

That's the whole model. There is no `find()`, no `create()`, no `hydrate()` — `extends
Model` supplies every one of them. The four properties are the entire configuration, and
each is there for a reason you can point at in `schema.sql`:

| Property | Why this value |
|---|---|
| `$table = 'users'` | Eloquent guesses the snake_case plural of the class name, so `User` → `users` is already right. The line is optional here and essential the day the table is called `tbl_user`. |
| `$timestamps = false` | Eloquent expects **both** `created_at` and `updated_at` and writes them itself. Our schema has only `created_at`, with `DEFAULT CURRENT_TIMESTAMP`. Leave this `true` and every insert dies on the missing `updated_at` column. |
| `$fillable = [...]` | The allow-list for mass assignment. Without it `User::create($data)` throws; with it, a POST carrying `id=1` is ignored instead of honoured. **This is a security control, not boilerplate** — never "fix" an error by swapping it for `protected $guarded = [];`. |
| `$casts = [...]` | `age` comes back an `int` instead of the string MySQL sent, and `status` comes back as your `Status` enum. This one line replaces all of `hydrate()`. |

**Note the namespace.** The file is `src/Model/User.php` under `namespace App\Model`. The
existing PSR-4 rule `"App\\": "src/"` already resolves a subfolder, so there is no new
autoload entry to add and no `composer dump-autoload` to run.

**Checkpoint:** read a real row through the model, and confirm the casts fired.

```bash
php -r "require 'bootstrap.php'; use App\Model\User; echo User::count() . ' users' . PHP_EOL; \$u = User::find(1); echo \$u->getDisplayName() . ' | ' . \$u->status->value . ' | age is ' . gettype(\$u->age) . PHP_EOL;"
```

**Windows (Command Prompt)** — drop the `\` before each `$`:

```bat
php -r "require 'bootstrap.php'; use App\Model\User; echo User::count() . ' users' . PHP_EOL; $u = User::find(1); echo $u->getDisplayName() . ' | ' . $u->status->value . ' | age is ' . gettype($u->age) . PHP_EOL;"
```

```
8 users
ADA LOVELACE | active | age is integer
```

`age is integer` is the cast working — without it you'd see `string`. `$u->status->value`
proves the enum survived the move to an ORM: `src/Status.php` never changed.

---

## Step 5 — Convert the queries

Now rewrite the three pages. Take them one at a time and re-run each page in the browser
before moving to the next — the point of this lab is that nothing *visible* changes.

### `index.php`

```php
require __DIR__ . '/bootstrap.php';      // was: vendor/autoload.php

use App\Model\User;

$users = User::orderBy('id')->get();     // was: (new UserRepository(...))->all()
```

Five moving parts collapse into one line. `get()` returns an Eloquent **Collection**, not
a plain array — it `foreach`es exactly the same, and it adds `->first()`, `->count()`,
`->filter()`, `->pluck('email')` on top, so your view needs no changes for this.

### `create.php`

```php
use App\Model\User;
use Illuminate\Database\QueryException;

try {
    $user = User::create([
        'name'    => $old['name'],
        'age'     => (int) $old['age'],
        'address' => $old['address'],
        'email'   => $old['email'],
        'status'  => $status,          // pass the Status enum; $casts converts it
    ]);

    header('Location: index.php?created=' . $user->id);
    exit;
} catch (QueryException $e) {
    // 23000 = integrity constraint violation; here that means the
    // UNIQUE key on users.email rejected a duplicate.
    if ($e->getCode() === '23000') {
        $errors['email'] = 'That email is already registered.';
    } else {
        throw $e;
    }
}
```

Two things to catch here, one obvious and one not:

`create()` inserts the row **and** returns the saved model with `id` already populated —
that's `lastInsertId()` read for you, which is why the redirect can use `$user->id`.

The `catch` type had to change. Eloquent wraps the driver's failure, so a duplicate email
no longer arrives as a `PDOException`. Leave the old `catch (PDOException $e)` in place
and the code still *compiles* — the duplicate-email path just quietly stops working and
your user gets a stack trace instead of a form error. The SQLSTATE is unchanged, so only
the class name in the `catch` moves.

Leave the whole validation block above it exactly as it is. Validation is the
controller's job and Eloquent has no opinion about it.

### `delete.php`

```php
require __DIR__ . '/bootstrap.php';

use App\Model\User;

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id) {
    User::destroy($id);              // was: $repo->delete($id)
    header('Location: index.php?deleted=' . $id);
    exit;
}

header('Location: index.php');
exit;
```

`destroy()` takes the primary key directly, so the row never has to be fetched first.
(Had you wanted to *change* a user instead: `$user = User::find($id); $user->status =
Status::Active; $user->save();` — and `save()` writes only the columns you touched.)

### Delete the old data layer

Three files are now dead. Remove them:

```bash
rm src/Database.php src/User.php src/UserRepository.php
```

**Windows (Command Prompt):**

```bat
del src\Database.php src\User.php src\UserRepository.php
```

`src/Status.php` stays. `config.php` stays.

**Checkpoint:** serve the app and click through it. From `solution/`:

```bash
php -S localhost:8000
```

Open <http://localhost:8000/index.php>. You should see the same table as before —
create a user, then delete it. Any `Class "App\UserRepository" not found` means a page is
still requiring `vendor/autoload.php` or still building a repository; find it and finish
the conversion before moving on.

Stop the server with `Ctrl-C` when you're done.

---

## Step 6 — The layout

The data layer is converted; the pages are still a mess. Both of them repeat the entire
`<head>`, the Bootstrap CDN tags and the container `<div>` — change the CSS link and you
edit it twice.

Create `views/layouts/app.blade.php`:

```html
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Bootstrap Site')</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/5.0.0-alpha1/css/bootstrap.min.css"
          integrity="sha384-r4NyP46KrjDleawBgD5tp8Y7UzmLA05oM1iAEQ17CSuDqnUK2+k9luXQOfXJCJ4I" crossorigin="anonymous">
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/5.0.0-alpha1/js/bootstrap.min.js"
            integrity="sha384-oesi62hOLfzrys4LxRF63OJCXdXDipiYWBnvTl9Y9/TRlw5xlKIEHpNyvvDShgf/"
            crossorigin="anonymous"></script>
</head>

<body>
<div class="container mt-4">
    @yield('content')
</div>
</body>

</html>
```

`@yield('title', 'Bootstrap Site')` prints a block a child view defines, falling back to
the second argument when it doesn't. `@yield('content')` is the hole the whole page drops
into.

The directives you need for the rest of this lab:

| Directive | Compiles to |
|---|---|
| `{{ $x }}` | `<?= htmlspecialchars($x) ?>` — **escaped output** |
| `{!! $x !!}` | `<?= $x ?>` — raw, only for HTML you generated yourself |
| `@if / @elseif / @else / @endif` | the matching `if` block |
| `@foreach / @endforeach` | `foreach` — `@forelse … @empty` handles the empty case |
| `@extends('layouts.app')` | "render me inside this layout" |
| `@section / @endsection`, `@yield` | define a block / print a block |
| `@include('users.form')` | pull in a partial, sharing the current variables |
| `{{-- note --}}` | nothing — a comment that never reaches the browser |

Dots are folder separators: `'users.index'` is `views/users/index.blade.php`, and
`@extends('layouts.app')` is `views/layouts/app.blade.php`.

---

## Step 7 — The views

### `views/users/index.blade.php`

Move everything between `<body>` and `</body>` out of `index.php` and into a section:

```html
@extends('layouts.app')

@section('title', 'User Management')

@section('content')
    <h1>User Management</h1>
    <a class="btn btn-primary" href="create.php">Create User</a>

    @if($createdId)
        <div class="alert alert-success mt-3">
            User was created with id #{{ $createdId }}.
        </div>
    @endif

    @if($deletedId)
        <div class="alert alert-warning mt-3">
            User #{{ $deletedId }} was deleted.
        </div>
    @endif

    <div class="table-responsive">
        <table class="table table-striped table-hover">
            <thead>
            <tr>
                <th scope="col">id</th>
                <th scope="col">Name</th>
                <th>Age</th>
                <th scope="col">Email</th>
                <th scope="col">Status</th>
                <th scope="col">Actions</th>
            </tr>
            </thead>
            <tbody>
            @foreach($users as $user)
                <tr>
                    <td scope="row">{{ $user->id }}</td>
                    <td>{{ $user->getDisplayName() }}</td>
                    <td>{{ $user->age }}</td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->status->value }}</td>
                    <td>
                        {{-- Confirm on the id, not the name: an escaped apostrophe
                             would break the inline JS string. --}}
                        <form method="post" action="delete.php"
                              onsubmit="return confirm('Delete user #{{ $user->id }}?');">
                            <input type="hidden" name="id" value="{{ $user->id }}">
                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
```

`{{ $user->status->value }}` still works: the enum cast from Step 4 survives all the way
into the template.

That comment about the `confirm()` is worth reading twice. Blade's escaping is
HTML-aware, not JavaScript-aware. Write `confirm('Delete {{ $user->name }}?')` and the
day a user is called *O'Brien*, `{{ }}` emits `&#039;`, the browser decodes it back to
`'` **before** the JS parser runs, the string terminates early and the button breaks.
Confirm on the id instead.

### `views/users/create.blade.php`

Same move for the form. The interesting part is the error handling, which is now a
one-liner per field:

```html
@extends('layouts.app')

@section('title', 'Create User')

@section('content')
    <h1>Create User</h1>
    <a href="index.php">&larr; Back to users</a>

    @if($errors !== [])
        <div class="alert alert-danger mt-3">Please fix the errors below.</div>
    @endif

    <form method="post" action="create.php" novalidate>
        <div class="mb-3">
            <label for="name" class="form-label">Name</label>
            <input
                    type="text"
                    class="form-control {{ isset($errors['name']) ? 'is-invalid' : '' }}"
                    id="name"
                    name="name"
                    value="{{ $old['name'] }}"
                    required
            >
            @if(isset($errors['name']))
                <div class="invalid-feedback">{{ $errors['name'] }}</div>
            @endif
        </div>

        {{-- …age, email and address follow the identical shape… --}}

        <div class="mb-3">
            <label for="status" class="form-label">Status</label>
            <select class="form-select" id="status" name="status">
                @foreach($statuses as $case)
                    <option
                            value="{{ $case->value }}"
                            {{ $old['status'] === $case->value ? 'selected' : '' }}
                    >{{ ucfirst($case->value) }}</option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="btn btn-primary">Save user</button>
        <a href="index.php" class="btn btn-danger">Cancel</a>
    </form>
@endsection
```

Build the age, email and address groups yourself by copying the name group — that
repetition is deliberate here, and stretch goal 3 shows you how to collapse it.

### Delete the `e()` helper

`create.php` carries a hand-rolled escaper that every echo had to remember to call:

```php
/** Escape anything that goes back into the HTML. */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
```

Delete it. `{{ }}` escapes by default, which means the mistake it existed to prevent
can't happen any more. The same fix lands somewhere you may not have noticed:
`index.php` echoed `$_GET['created']` straight into the page, so
`?created=<script>alert(1)</script>` executed. Through `{{ }}` it prints as text.

---

## Step 8 — Render the views

The pages are now controllers. `index.php`, complete:

```php
<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Model\User;

$users = User::orderBy('id')->get();

$createdId = $_GET['created'] ?? null;
$deletedId = filter_input(INPUT_GET, 'deleted', FILTER_VALIDATE_INT);

// The page is now just data + one render call; the markup lives in
// views/users/index.blade.php. $view was built in bootstrap.php.
echo $view->run('users.index', [
    'users'     => $users,
    'createdId' => $createdId,
    'deletedId' => $deletedId,
]);
```

`run()` takes the template name and an array; each key becomes a variable inside the
view. `$view` came from `bootstrap.php`, which is why the page never mentions BladeOne.

`create.php` ends the same way, after its validation block:

```php
echo $view->run('users.create', [
    'old'      => $old,
    'errors'   => $errors,
    'statuses' => Status::cases(),
]);
```

Note what is **not** in the view: no `Status::cases()`, no `$_POST`, no validation. The
controller decides everything and hands the template a finished set of variables. That
discipline is what makes a view replaceable.

`delete.php` needs no view at all — it only redirects.

**Checkpoint:** render a view from the command line, without a browser.

```bash
php -r "require 'bootstrap.php'; \$html = \$view->run('users.index', ['users' => App\Model\User::orderBy('id')->get(), 'createdId' => null, 'deletedId' => null]); echo strlen(\$html) . ' bytes of HTML' . PHP_EOL;"
```

**Windows (Command Prompt)** — drop the `\` before each `$`:

```bat
php -r "require 'bootstrap.php'; $html = $view->run('users.index', ['users' => App\Model\User::orderBy('id')->get(), 'createdId' => null, 'deletedId' => null]); echo strlen($html) . ' bytes of HTML' . PHP_EOL;"
```

```
4050 bytes of HTML
```

(Your byte count will differ with the number of rows — any number over a few hundred
means the layout and the view both rendered.)

Now look at what BladeOne did:

```bash
ls cache
```

```
layouts.app_2fad38f5cd1b03fdc528e1b677e09d515f454dca.bladec
users.index_aa5005183150388dd5b50ec1c995f4a84f9c35c5.bladec
```

Those are your templates compiled to plain PHP. Open one — every `{{ }}` is now an
escaped `echo`, every `@foreach` an ordinary `foreach`. `MODE_AUTO` recompiles only when
the `.blade.php` file is newer than its cached copy, so a Blade view costs the same at
runtime as the hand-written PHP it replaced.

---

## Step 9 — Run the whole thing

```bash
php -S localhost:8000
```

Open <http://localhost:8000/index.php> and work through the app:

1. The table lists all users — same columns, same order as the PDO version.
2. **Create User** → submit an empty form. Every field turns red with its own message,
   and your typed values survive.
3. Submit `ada@example.com` as the email. You get *"That email is already registered."*
   — that's `QueryException` with SQLSTATE `23000`, caught and turned into a field error.
4. Submit a valid user. You land back on the list with a green *"User was created with
   id #9."*
5. Delete that user. The confirm fires, then a yellow *"User #9 was deleted."*
6. Try `?created=<b>hello</b>` in the URL bar. It prints as literal text — Blade escaped
   it.

Reset the table so the lab is repeatable:

```bash
mysql -u root -p < ../schema.sql
```

**Windows (Command Prompt):**

```bat
mysql -u root -p < ..\schema.sql
```

(Both run from `solution/`; from the project root, drop the `..`.)

🎉 You replaced a hand-written data layer with a model, and a pile of interleaved PHP and
HTML with a layout and two views — without changing a single thing the user sees.

---

## Troubleshooting

| Symptom | Fix |
|---------|-----|
| `SQLSTATE[HY000] [1045] Access denied for user ''@'localhost' (using password: NO)` — note the **empty** username | The Capsule key names in `bootstrap.php`. `config.php` returns `dbname` / `user` / `pass`; Capsule wants `database` / `username` / `password`. Every credential is arriving as `null`. |
| `SQLSTATE[42S22]: Column not found: 1054 Unknown column 'updated_at' in 'field list'` | `public $timestamps = false;` is missing from the model. The schema has no `updated_at` column for Eloquent to write. |
| `Add [name] to fillable property to allow mass assignment` | `$fillable` is missing or doesn't list every column you're passing to `create()`. Add the column — don't replace the property with `$guarded = []`. |
| `Class "App\Model\User" not found` | The file must be `src/Model/User.php` and start with `namespace App\Model;`. If it's right, run `composer dump-autoload`. |
| `Class "App\UserRepository" not found` | A page still requires `vendor/autoload.php` and builds a repository. Point it at `bootstrap.php` and finish Step 5. |
| A duplicate email produces a stack trace instead of a form error | You're still catching `PDOException`. Eloquent throws `Illuminate\Database\QueryException`. |
| BladeOne "unable to write" / nothing renders | The `cache/` folder doesn't exist or isn't writable. Create it (Step 3) and check permissions. |
| Blade prints `@foreach` literally, or the page shows raw directives | Wrong extension. Templates must end in `.blade.php`, and the name passed to `run()` uses dots, not slashes: `'users.index'`. |
| `Undefined variable $users` inside a view | The key wasn't passed to `run()`. A view can only see the array you hand it — there are no globals in a template. |

---

## Stretch goals (if you finish early)

1. **Add an edit page.** `edit.php?id=5` loads a user with `User::findOrFail($id)`, shows
   the form pre-filled, and saves with `$user->fill($data); $user->save();`. Reuse the
   create view by passing it a different action URL.
2. **Empty state.** Swap `@foreach` for `@forelse … @empty … @endforelse` in the index
   view and show *"No users yet"* when the table is empty. Prove it with
   `DELETE FROM users;` and then re-import the schema.
3. **Extract a partial.** Pull one form field group into `views/users/_field.blade.php`
   and `@include` it four times, passing the field name and label. The four near-identical
   blocks in `create.blade.php` collapse into four lines.
4. **Scopes instead of methods.** The old `findByStatus()` stretch goal becomes
   `User::where('status', Status::Active)->get()`. Turn it into a query scope —
   `public function scopeActive($query) { return $query->where('status', 'active'); }` —
   and call `User::active()->get()`.
5. **See the SQL.** Add `Capsule::connection()->enableQueryLog();` after `bootEloquent()`
   and dump `Capsule::connection()->getQueryLog()` at the end of a page. Confirm for
   yourself that every Eloquent call came out as a prepared statement with bound values.

Compare your work against [`solution/`](solution/) when you're done.

---

## Where this goes next — relationships

You now have one model mapped to one table. Real applications have several, and the
interesting part is the joins between them. Eloquent expresses those as methods:

```php
class User extends Model
{
    public function posts()
    {
        return $this->hasMany(Post::class);
    }
}

$user->posts;                          // a Collection of Post models
User::with('posts')->get();            // every user, posts eager-loaded
```

That second line matters more than it looks. Without `with('posts')`, looping 50 users
and touching `$user->posts` inside the loop runs **51 queries** — one for the users, one
per user. That's the N+1 problem, and it's the moment an ORM stops being free: the
abstraction that saved you six methods today can quietly cost you a hundred queries
tomorrow. Knowing what `prepare()` and `execute()` are doing underneath — which you
learned by hand last session — is exactly what lets you spot it.
