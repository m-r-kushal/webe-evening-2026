<?php

require __DIR__ . '/vendor/autoload.php';

use eftec\bladeone\BladeOne;
use Illuminate\Database\Capsule\Manager as Capsule;

// Same config.php as the PDO lesson — only the key names differ from what
// Capsule expects, so we map them here.
$dbConfig = require __DIR__ . '/config.php';

$db = new Capsule;
$db->addConnection([
    'driver' => 'mysql',
    'host' => $dbConfig['host'],
    'port' => $dbConfig['port'],
    'database' => $dbConfig['dbname'],
    'username' => $dbConfig['user'],
    'password' => $dbConfig['pass'],
    'charset' => $dbConfig['charset'],
    'collation' => 'utf8mb4_unicode_ci',
    'prefix' => '',
]);

// setAsGlobal() lets models resolve the connection without being handed one;
// bootEloquent() switches the query builder on for Model subclasses.
$db->setAsGlobal();
$db->bootEloquent();


//initialize blade
$views = __DIR__ . '/views';
$cache = __DIR__ . '/cache';

$view = new BladeOne($views, $cache, BladeOne::MODE_AUTO);
