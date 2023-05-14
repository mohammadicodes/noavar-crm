<?php

namespace App\Models\Ticket;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ticketTag extends Model
{
    use HasFactory;

    protected $connection = 'ticket';
    protected $table = 'ticket_tag';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $fillable = [
        'id',
        'ticket_id',
        'tag_id'
    ];

}
