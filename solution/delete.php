<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use App\Database;
use App\UserRepository;

$repo = new UserRepository(Database::connect());

// Deleting changes data, so only accept it over POST. A plain link (GET) would
// let anything that follows links — a crawler, a prefetcher — empty the table.
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id) {
    $repo->delete($id);
    header('Location: index.php?deleted=' . $id);
    exit;
}

// Anything else (a GET, a missing or non-numeric id) just goes back to the list.
header('Location: index.php');
exit;
