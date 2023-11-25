<?php

namespace App\Models\SalesSystem;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Basket extends Model
{
    use HasFactory;
    protected $connection = 'salessystem';
    protected $table = 'basket';
    protected $primaryKey = 'id';
    protected $fillable = [
        'id',   
        'user_id',   
        'customer_code',
        'invoice_id',
        'item_id',
        'count',
        'price',
        'final_price',
        'created_at',
        'updated_at',
    ];
}
