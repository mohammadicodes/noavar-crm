<?php

namespace App\Models\Terms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Terms extends Model
{
    use HasFactory;
    protected $connection = 'terms';
    protected $table = 'terms';
    protected $primaryKey = 'term_id';
    public $timestamps = false;
    protected $fillable = [
        'term_id',   
        'name',
        'slug',
        'term_group',
    ];
}
