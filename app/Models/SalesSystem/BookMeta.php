<?php

namespace App\Models\SalesSystem;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Models\Kosar\Customers;
use App\Models\Ticket\User;
use App\Models\Kosar\MojudiNoavarParsiaOthers;

class BookMeta extends Model
{
    use HasFactory;
    protected $connection = 'salessystem';
    protected $table = 'book_meta';
    protected $primaryKey = 'id';
    protected $fillable = [
        'id',   
        'item_id',   
        'meta_key',
        'meta_value',
    ];

    public function mojudi_noavar_parsia()
    {
        return $this->hasOne(MojudiNoavarParsiaOthers::class, 'GoodCode', 'item_id');
    }
}