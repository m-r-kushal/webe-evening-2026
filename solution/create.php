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

// Blade's {{ }} escapes for us, so the old e() helper is gone.
echo $view->run('users.create', [
    'old' => $old,
    'errors' => $errors,
    'statuses' => Status::cases(),
]);
