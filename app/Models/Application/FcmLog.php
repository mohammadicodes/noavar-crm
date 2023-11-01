<?php

namespace App\Models\Application;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FcmLog extends Model
{
    use HasFactory;
    
    protected $connection = 'application';
    protected $table = 'fcm_log';
    protected $primaryKey = 'id';
    protected $fillable = [
        'id',   
        'user_id',
        'android_channel_id',
        'message_id',
        'title',
        'content',
    ];
}
