<?php

namespace App\Models\Ticket;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    use HasFactory;
    protected $connection = 'ticket';
    protected $table = 'ticket_comments';
    protected $primaryKey = 'id';
    protected $fillable = [
        'id',
        'ticket_id',
        'user_id',
        'content',
    ];
}
