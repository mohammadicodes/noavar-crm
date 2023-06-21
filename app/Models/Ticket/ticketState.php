<?php

namespace App\Models\Ticket;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ticketState extends Model
{
    use HasFactory;
    protected $connection = 'ticket';
    protected $table = 'ticket_state';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $fillable = [
        'id',
        'ticket_id',
        'completed_state_id',
        'date',
        'next_state',
        'completed_states'
    ];
    
    
    public function ticket(){
        return $this->belongsTo(\App\Models\Ticket::class, 'ticket_id', 'id');
    }
}
