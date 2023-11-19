<?php

namespace App\Models\Kosar;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customers extends Model
{
    use HasFactory;
    protected $connection = 'kosar';
    protected $table = 'kosar_customers';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $fillable = [
        'id',
        'CustomerCode',
        'CustomerName',
        'PriceTip',
        'Takhfif'
    ];
}