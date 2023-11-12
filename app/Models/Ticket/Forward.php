<?php

namespace App\Models\Ticket;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Forward extends Model
{
    use HasFactory;
    protected $connection = 'ticket';
    protected $table = 'tickets_forward';
    protected $primaryKey = 'id';
    protected $fillable = [
        'id',
        'ticket_id',
        'response_id',
    ];
}
