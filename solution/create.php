<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Model\User;
use App\Status;
use Illuminate\Database\QueryException;

// Values we echo back into the form so a failed submit does not wipe the inputs.
$old = ['name' => '', 'age' => '', 'address' => '', 'email' => '', 'status' => Status::Pending->value];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Collect — trim everything that came from the browser.
    $old = [
            'name' => trim((string)($_POST['name'] ?? '')),
            'age' => trim((string)($_POST['age'] ?? '')),
            'address' => trim((string)($_POST['address'] ?? '')),
            'email' => trim((string)($_POST['email'] ?? '')),
            'status' => (string)($_POST['status'] ?? Status::Pending->value),
    ];

    // 2. Validate — never trust the client, even when the input has `required`.
    if ($old['name'] === '') {
        $errors['name'] = 'Name is required.';
    }

    if (filter_var($old['age'], FILTER_VALIDATE_INT) === false) {
        $errors['age'] = 'Age must be a whole number.';
    }

    if ($old['address'] === '') {
        $errors['address'] = 'Address is required.';
    }

    if (filter_var($old['email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Enter a valid email address.';
    }

    // Anything that is not one of our three cases falls back to Pending.
    $status = Status::tryFrom($old['status']) ?? Status::Pending;

    // 3. Save — Eloquent inserts the row and fills in the new id, then redirect.
    //    Redirecting after a successful POST stops a browser refresh from
    //    inserting the same user twice.
    if ($errors === []) {
        try {
            $user = User::create([
                    'name' => $old['name'],
                    'age' => (int)$old['age'],
                    'address' => $old['address'],
                    'email' => $old['email'],
                    'status' => $status,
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
    }
}

/** Escape anything that goes back into the HTML. */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bootstrap Site</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/5.0.0-alpha1/css/bootstrap.min.css"
          integrity="sha384-r4NyP46KrjDleawBgD5tp8Y7UzmLA05oM1iAEQ17CSuDqnUK2+k9luXQOfXJCJ4I" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.0/dist/umd/popper.min.js"
            integrity="sha384-Q6E9RHvbIyZFJoft+2mJbHaEWldlvI9IOYy5n3zV9zzTtmI3UksdQRVvoxMfooAo"
            crossorigin="anonymous"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/5.0.0-alpha1/js/bootstrap.min.js"
            integrity="sha384-oesi62hOLfzrys4LxRF63OJCXdXDipiYWBnvTl9Y9/TRlw5xlKIEHpNyvvDShgf/"
            crossorigin="anonymous"></script>
</head>
<body>
<div class="container mt-4">
    <h1>Create User</h1>
    <a href="index.php">&larr; Back to users</a>

    <?php if ($errors !== []): ?>
        <div class="alert alert-danger">Please fix the errors below.</div>
    <?php endif; ?>

    <form method="post" action="create.php" novalidate>
        <!-- Name -->
        <div class="mb-3">
            <label for="name" class="form-label">Name</label>
            <input
                    type="text"
                    class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                    id="name"
                    name="name"
                    value="<?= e($old['name']) ?>"
                    required
            >
            <?php if (isset($errors['name'])): ?>
                <div class="invalid-feedback"><?= e($errors['name']) ?></div>
            <?php endif; ?>
        </div>

        <!-- Age -->
        <div class="mb-3">
            <label for="age" class="form-label">Age</label>
            <input
                    type="number"
                    class="form-control <?= isset($errors['age']) ? 'is-invalid' : '' ?>"
                    id="age"
                    name="age"
                    min="1"
                    max="150"
                    value="<?= e($old['age']) ?>"
                    required
            >
            <?php if (isset($errors['age'])): ?>
                <div class="invalid-feedback"><?= e($errors['age']) ?></div>
            <?php endif; ?>
        </div>

        <!-- Email -->
        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input
                    type="email"
                    class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                    id="email"
                    name="email"
                    value="<?= e($old['email']) ?>"
                    required
            >
            <?php if (isset($errors['email'])): ?>
                <div class="invalid-feedback"><?= e($errors['email']) ?></div>
            <?php endif; ?>
        </div>

        <!-- Address -->
        <div class="mb-3">
            <label for="address" class="form-label">Address</label>
            <textarea
                    class="form-control <?= isset($errors['address']) ? 'is-invalid' : '' ?>"
                    id="address"
                    name="address"
                    rows="2"
                    required
            ><?= e($old['address']) ?></textarea>
            <?php if (isset($errors['address'])): ?>
                <div class="invalid-feedback"><?= e($errors['address']) ?></div>
            <?php endif; ?>
        </div>

        <!-- Status -->
        <div class="mb-3">
            <label for="status" class="form-label">Status</label>
            <select class="form-select" id="status" name="status">
                <?php foreach (Status::cases() as $case): ?>
                    <option
                            value="<?= e($case->value) ?>"
                            <?= $old['status'] === $case->value ? 'selected' : '' ?>
                    ><?= e(ucfirst($case->value)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn btn-primary">Save user</button>
        <a href="index.php" class="btn btn-danger">Cancel</a>
    </form>

</body>
</html>
