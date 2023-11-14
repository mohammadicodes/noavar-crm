<?php

namespace App\Models\Azmoon;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Entries extends Model
{
    use HasFactory;
    protected $connection = 'zero';
    protected $table = 'azmoon_entries';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $fillable = [
        'id',   
        'user_id',
        'azmoon_id',
        'start_time',
        'end_time',
        'submit_time',
        'user_questionKeys',
        'correctAnswersCount',
        'wrongAnswersCount',
        'unansweredCount',
        'classLink_sms_sent',
        'deleted_at',
        'isFake'
    ];
}
