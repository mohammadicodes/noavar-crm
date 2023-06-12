<?php // File: app/Post.php

namespace App;

use Corcel\Model\User as Corcel;
use App\UserMeta;
use App\Post;

class User extends Corcel
{
    protected $connection = 'wordpress';

    protected $fillable = [
        'user_login',
        'user_pass',
        'user_nicename',
        'display_name',
        'user_email',
    ];


    public function get_wp_capabilities() {
        return $this->meta()->where('meta_key', 'wp_capabilities')->first()->meta_value ?? null;
    }

    public function createUserRole(array $roles)
    {
        $UserMeta = new UserMeta();
        $UserMeta->user_id = $this->ID;
        $UserMeta->meta_key = 'wp_capabilities';
        $UserMeta->meta_value = strtolower(@serialize($roles));
        $UserMeta->save();
    }
    
    public function ticket()
    {
        return $this->hasMany(\App\Models\Ticket::class, 'user_id', 'ID');
    }

    public function userMeta()
    {
        return $this->hasMany(UserMeta::class, 'user_id', 'ID');
    }

    public function posts()
    {
        return $this->hasMany(Post::class, 'user_id', 'ID');
    }
}