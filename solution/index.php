<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use App\Database;
use App\UserRepository;

$repo  = new UserRepository(Database::connect());
$users = $repo->all();

$createdId = $_GET['created'] ?? null;
$deletedId = filter_input(INPUT_GET, 'deleted', FILTER_VALIDATE_INT);


?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bootstrap Site</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/5.0.0-alpha1/css/bootstrap.min.css" integrity="sha384-r4NyP46KrjDleawBgD5tp8Y7UzmLA05oM1iAEQ17CSuDqnUK2+k9luXQOfXJCJ4I" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.0/dist/umd/popper.min.js" integrity="sha384-Q6E9RHvbIyZFJoft+2mJbHaEWldlvI9IOYy5n3zV9zzTtmI3UksdQRVvoxMfooAo" crossorigin="anonymous"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/5.0.0-alpha1/js/bootstrap.min.js" integrity="sha384-oesi62hOLfzrys4LxRF63OJCXdXDipiYWBnvTl9Y9/TRlw5xlKIEHpNyvvDShgf/" crossorigin="anonymous"></script>
</head>

<body>
    <div class="container mt-4">

        <h1>User Management</h1>
        <a class="btn btn-primary" href="create.php">Create User</a>

        <?php if ($createdId !== null): ?>
            <div class="alert alert-success mt-3">
                User was created with id #<?= $createdId ?>.
            </div>
        <?php endif; ?>

        <?php if ($deletedId): ?>
            <div class="alert alert-warning mt-3">
                User #<?= $deletedId ?> was deleted.
            </div>
        <?php endif; ?>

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
                    <?php foreach ($users as $user): ?>
                        <tr class="">
                            <td scope="row"><?= $user->id ?></td>
                            <td><?= $user->getDisplayName() ?></td>
                            <td><?= $user->age ?></td>
                            <td><?= $user->email ?></td>
                            <td><?= $user->status->value ?></td>
                            <td>
                                <form method="post" action="delete.php"
                                      onsubmit="return confirm('Delete <?= $user->getDisplayName() ?>?');">
                                    <input type="hidden" name="id" value="<?= $user->id ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                </tbody>
            </table>
        </div>
    </div>

</body>

</html>