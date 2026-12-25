<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class StatusHistory extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'StatusHistory';

    protected $fillable = [
        'complaint_id',
        'tracking_id',
        'old_status',
        'new_status',
        'remarks',
        'updated_by',
    ];

    public function complaint()
    {
        return $this->belongsTo(Complaint::class, 'complaint_id', '_id');
    }
}
