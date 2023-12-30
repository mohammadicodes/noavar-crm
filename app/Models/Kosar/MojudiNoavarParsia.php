<?php

namespace App\Models\Kosar;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Scopes\Kosar\Products as ProductsScope;

class MojudiNoavarParsia extends Model
{
    use HasFactory;
    protected $connection = 'kosar';
    protected $table = 'mojudi_noavar_parsia_kowsar';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $fillable = [
        'id',
        'GoodCode',
        'Main_Code',
        'PrivateCodeForSort',
        'TotalAvailable',
        'StackRef',
        'Amount',
        'MaxSellPrice',
        'PageNo',
        'Writer',
        'GoodName',
        'Barcode',
        'nasher',
        'PrintYear',
        'PrintPeriod',
        'EditingYear',
        'EditPeriod',
        'Size',
        'PageColor',
        'CoverType',
        'BookBinding',
        'Disk',
        'DiskCount',
        'weight',
        'CardType',
        'CreationDate',
        'GroupsWhitoutCode',
        'Active',
        'sendtosite',
        'Printing',
        'forush_title',
        'tedade_forush',
        'forush_daily',
        'SellPrice1Str',
        'SellPrice2Str',
        'SellPrice3Str',
        'SellPrice4Str',
        'SellPrice5Str',
        'SellPrice6Str',
    ];

    // protected static function boot()
    // {
    //     parent::boot();
    //     static::addGlobalScope(new ProductsScope);
    // }
}