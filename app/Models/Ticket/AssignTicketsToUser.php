<?php

namespace App\Models\Ticket;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssignTicketsToUser extends Model
{
    use HasFactory;
    protected $connection = 'ticket';
    protected $table = 'assign_tickets_to_user';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $fillable = [
        'id',   
        'user_id',
        'ticket_id'
    ];
    
    
    public function user()
    {
        return $this->belongsTo(\App\Models\Ticket\User::class, 'user_id', 'id');
    }
    
    public function ticket()
    {
        return $this->belongsTo(\App\Models\Ticket::class, 'ticket_id', 'id');
    }
}
