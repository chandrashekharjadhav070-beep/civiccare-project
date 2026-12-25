<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Complaint extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'Complaints';

    protected $fillable = [
        'tracking_id',
        'user_id',
        'user_name',
        'title',
        'description',
        'location',
        'category_name',
        'ai_suggested_category',
        'ai_confidence',
        'priority', // Low, Medium, High
        'status',   // Submitted, Under Review, In Progress, Resolved, Rejected
        'admin_remarks',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', '_id');
    }

    public function statusHistory()
    {
        return $this->hasMany(StatusHistory::class, 'complaint_id', '_id')->orderBy('created_at', 'desc');
    }
}
