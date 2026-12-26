<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class AdminNotification extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'AdminNotifications';

    protected $fillable = [
        'complaint_id',
        'tracking_id',
        'title',
        'category_name',
        'location',
        'priority',
        'citizen_name',
        'recipients',
        'email_sent',
        'sms_sent',
        'is_read',
    ];
}
