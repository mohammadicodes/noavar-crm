<?php

namespace App\Models\Ticket;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;

class Response extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $connection = 'ticket';
    protected $table = 'response';
    protected $primaryKey = 'id';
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
