<?php

namespace App\Models\Ticket;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TakeOver extends Model
{
    use HasFactory;
    protected $connection = 'ticket';
    protected $table = 'ticket_takeover';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $fillable = [
        'id',
        'ticket_id',
        'user_id',
        'created_at'
    ];

    const CREATED_AT = 'created_at';

    public function user(){
        return $this->belongsTo(\App\Models\Ticket\User::class, 'user_id', 'ID');
    }

    public function ticket(){
        return $this->belongsTo(\App\Models\Ticket::class, 'ticket_id', 'id');
    }

}
