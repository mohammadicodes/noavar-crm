<?php

namespace App\Models\Ticket;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Ticket\Department;
use Illuminate\Support\Str;

class User extends \App\User
{
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $fillable = [
        'id',
        'fn',
        'ln',
        'user_id',
        'email',
        'mobile',
        'active',
        'department_id',
        'password',
        'type_id'
    ];
    
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->attributes = array_fill_keys($this->fillable, null);
    }
    
    // Field : id
    public function getIdAttribute($value)
    {
        return $this->attributes['ID'];
    }
    
    // Field : fn
    public function getFnAttribute()
    {
        $fn = $this->meta->where('meta_key','first_name')->first()->meta_value ?? null;
        if(!isset($fn)) {
            if(empty(trim($this->attributes['display_name']))) return 'کاربر';
            $fn = explode(' ', $this->attributes['display_name']);
            return $fn[0];
        }
        return $fn;
    }
    
    // Field : ln
    public function getLnAttribute()
    {
        $ln = $this->meta->where('meta_key','last_name')->first()->meta_value ?? null;
        if(!isset($ln)) {
            $ln = explode(' ', $this->attributes['display_name']);
            return $ln[1] ?? '';
        }
        return $ln;
    }
    
    // Field : user_id
    public function getUserIdAttribute($value)
    {
        return $this->attributes['ID'];
    }
    
    // Field : email
    public function getEmailAttribute($value)
    {
        return $this->attributes['user_email'];
    }
    
    // Field : mobile
    public function getMobileAttribute($value)
    {
        return (string) Str::of($this->attributes['user_login'])->substr(11);
    }
    
    // Field : active
    public function getActiveAttribute($value)
    {
        return $this->attributes['user_status'] == 0 ? false:true;
    }
    
    // Field : department_id
    public function getDepartmentIdAttribute($value)
    {
        $caps = $this->meta->where('meta_key','fef_capabilities')->first()->meta_value ?? null;
        if(isset($caps)) {
            $arr = unserialize($caps);
            $DepartmentQuery = app(\App\Queries\Ticket\DepartmentQuery::class);
            $ids = $DepartmentQuery->findByTitles(array_keys($arr))->pluck('id')->toArray();

            if(count($ids) > 0) return $ids;
        }
        
        return [10];
    }
    
    // Field : password
    public function getPasswordAttribute($value)
    {
        return $this->attributes['user_pass'];
    }
    
    // Field : type_id
    public function getTypeIdAttribute($value)
    {
        return $this->meta->where('meta_key','type_id')->first()->meta_value ?? 2;
    }
    
    public function state()
    {
        return $this->hasOne(\App\Models\Ticket\ticketState::class, 'user_id', 'id');
    }
    
    public function ticket()
    {
        return $this->hasMany(\App\Models\Ticket::class, 'user_id', 'id');
    }
    
}