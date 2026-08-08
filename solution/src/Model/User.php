<?php

declare(strict_types=1);

namespace App\Model;

use App\Status;
use Illuminate\Database\Eloquent\Model;

class User extends Model
{
    protected $table = 'users';

    public $timestamps = false;
    /** Only these may be set from a mass-assignment array like User::create($_POST). */
    protected $fillable = ['name', 'age', 'address', 'email', 'status'];

    /** Hand back real types — including the same Status enum the PDO lesson used. */
    protected $casts = [
        'age' => 'integer',
        'status' => Status::class,
    ];

    public function getDisplayName(): string
    {
        return strtoupper($this->name);
    }
}
