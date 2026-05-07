<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasFactory;
    protected $connection = 'ticket';
    protected $table = 'ticket';
    protected $primaryKey = 'id';
    public $timestamps = false;
    
    protected $fillable = [
        'id',
        'user_id',
        'to_user_id',
        'category_id',
        'name',
        'course',
        'tell',
        'date',
        'title',
        'deleted',
        'closed',
        'faq',
        'custom_category_states',
        'user_visited',
        'create_user_agent',
        'last_user_agent',
        'last_edit_time',
        'operator_editing',
        'ticket_type',
        'ticket_priority',
        'ticket_status',
        'device_type',
        'rating_level',
        'comment',
        'last_user_comment',
        'average_response',
        'no_answare'
    ];
    
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->attributes = array_fill_keys($this->fillable, null);
    }
    
    public function user()
    {
        return $this->belongsTo(\App\User::class, 'user_id', 'id');
    }
    
    public function state()
    {
        return $this->hasOne(\App\Models\Ticket\ticketState::class, 'ticket_id', 'id');
    }
    
    public function assignTicketsToUser()
    {
        return $this->hasMany(\App\Models\Ticket\AssignTicketsToUser::class, 'ticket_id', 'id');
    }
}
