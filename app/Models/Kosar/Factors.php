<?php

namespace App\Models\Kosar;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Factor extends Model
{
    use HasFactory;
    protected $connection = 'kosar';
    protected $table = 'kosar_factors';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $fillable = [
        'id',
        'FactorRef',
        'FactorPrivateCode',
        'PrintCount',
        'OrderID',
        'sub',
        'SumPrice',
        'orderTotal_isNotEqualTo_Items',
        'TotalItemsCount',
        'time',
        'content',
        'CustName',
        'CustomerCode',
        'Explains',
        'baz_shode',
        'jam_shode',
        'baygani_shode',
        'clicks_count',
        'clicks_books',
        'khorooj',
        'hidden_from_dashboard',
        'user0',
        'user',
        'errors',
        'moqayerat_nadare',
        'sms_time',
    ];

    public function customer()
    {
        return $this->hasOne(Customers::class, 'CustomerCode', 'customer_code');
    }
}