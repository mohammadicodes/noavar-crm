<?php

namespace App\Models\Terms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Relationships extends Model
{
    use HasFactory;
    protected $connection = 'terms';
    protected $table = 'term_relationships';
    protected $primaryKey = 'object_id';
    public $timestamps = false;
    protected $fillable = [
        'object_id',   
        'term_taxonomy_id',
        'term_order',
    ];
}
