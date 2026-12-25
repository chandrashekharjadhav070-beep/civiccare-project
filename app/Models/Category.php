<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Category extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'Categories';

    protected $fillable = [
        'name',
        'department',
        'description',
        'sla_days',
    ];
}
