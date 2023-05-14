<?php

namespace App\Models\Ticket;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    use HasFactory;
    protected $connection = 'ticket';
    protected $table = 'department';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $fillable = [
        'id',
        'title',
        'name',
        'description',
    ];
    
    public function state()
    {
        return $this->belongsTo(\App\Models\Ticket\State::class, 'department_id', 'id');
    }
}
