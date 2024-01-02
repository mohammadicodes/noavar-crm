<?php

namespace App\Models\SalesSystem;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Models\Kosar\Customers;
use App\Models\Ticket\User;

class Invoices extends Model
{
    use HasFactory;
    protected $connection = 'salessystem';
    protected $table = 'invoices';
    protected $primaryKey = 'id';
    protected $fillable = [
        'id',
        'order_code',
        'user_id',
        'customer_code',
        'amount',
        'export_xml',
        'order_status',
        'description',
        'table_book_no_exists',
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
}
