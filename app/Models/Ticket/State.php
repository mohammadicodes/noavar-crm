<?php

namespace App\Models\Ticket;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class State extends Model
{
    use HasFactory;
    protected $connection = 'ticket';
    protected $table = 'state';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $fillable = [
        'id',
        'title',
        'description',
        'department_id'
    ];
    
    public function department()
    {
        return $this->hasOne(\App\Models\Ticket\Department::class, 'id', 'department_id');
    }
}