<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Model\User;

// Deleting changes data, so only accept it over POST. A plain link (GET) would
// let anything that follows links — a crawler, a prefetcher — empty the table.
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id) {
    // destroy() takes the primary key straight — no need to fetch the row first.
    User::destroy($id);
    header('Location: index.php?deleted=' . $id);
    exit;
}

// Anything else (a GET, a missing or non-numeric id) just goes back to the list.
header('Location: index.php');
exit;
