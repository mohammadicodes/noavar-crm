<?php

namespace App\Models\Ticket;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attach extends Model
{
    use HasFactory;
    protected $connection = 'ticket';
    protected $table = 'attach';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $fillable = [
        'id',   
        'response_id',
        'ext',
        'name',
    ];
}
