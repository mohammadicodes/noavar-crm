<?php

namespace App\Models\Application;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Dialog extends Model
{
    use HasFactory;
    
    protected $connection = 'application';
    protected $table = 'dialog';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $fillable = [
        'id',   
        'user_id',
        'class_id',
    ];
}
