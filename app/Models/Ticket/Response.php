<?php

namespace App\Models\Ticket;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Response extends Model
{
    use HasFactory;
    protected $connection = 'ticket';
    protected $table = 'response';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $fillable = [
        'id',
        'ticket_id',
        'date',
        'from_user_id',
        'answer',
        'from_state',
        'to_state',
        'rate',
    ];
}
