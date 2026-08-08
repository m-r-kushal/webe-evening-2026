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
