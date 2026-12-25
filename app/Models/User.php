<?php

namespace App\Models;

use MongoDB\Laravel\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $connection = 'mongodb';
    protected $collection = 'Users';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role', // 'user' or 'admin'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function isAdmin(): bool
    {
        return ($this->role ?? 'user') === 'admin';
    }

    public function complaints()
    {
        return $this->hasMany(Complaint::class, 'user_id', '_id');
    }
}
