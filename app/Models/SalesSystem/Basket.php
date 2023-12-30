<?php

namespace App\Models\SalesSystem;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Models\Kosar\Customers;
use App\Models\Ticket\User;
use App\Models\Kosar\MojudiNoavarParsiaOthers;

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

    public function customer()
    {
        return $this->hasOne(Customers::class, 'CustomerCode', 'customer_code');
    }

    public function user()
    {
        return $this->hasOne(User::class, 'ID', 'user_id');
    }

    public function mojudi_noavar_parsia()
    {
        return $this->hasOne(MojudiNoavarParsiaOthers::class, 'GoodCode', 'item_id');
    }
}
