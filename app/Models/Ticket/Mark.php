<?php

namespace App\Models\Ticket;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Mark extends Model
{
    use HasFactory;
    protected $connection = 'ticket';
    protected $table = 'ticket_mark';
    protected $primaryKey = 'ticket_mark_id';
    public $timestamps = false;
    protected $fillable = [
        'ticket_mark_id',
        'user_id',
        'ticket_id'
    ];
}
