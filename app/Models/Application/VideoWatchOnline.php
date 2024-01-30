<?php

namespace App\Models\Application;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VideoWatchOnline extends Model
{
    use HasFactory;

    protected $connection = 'application';
    protected $table = 'video_watch_online';
    protected $primaryKey = 'id';
    protected $fillable = [
        'id',
        'user_id',
        'class_id',
        'application_id',
        'video_name',
        'video_token',
        'duration'
    ];
}