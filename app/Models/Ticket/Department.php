<?php

namespace App\Models\Ticket;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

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

    public function scopeTicket(Builder $query): void
    {
        $query->where('name', 'LIKE', 'ticket_%');
    }

    public function state()
    {
        return $this->belongsTo(\App\Models\Ticket\State::class, 'department_id', 'id');
    }
}