<?php // File: app/Post.php

namespace App;

use Corcel\Model\Post as Corcel;
use App\User;

class Post extends Corcel
{
    protected $connection = 'wordpress';

    protected $fillable = [
        'ID',
        'post_author',
        'post_date',
        'post_date_gmt',
        'post_content',
        'post_title',
        'post_excerpt',
        'post_status',
        'comment_status',
        'ping_status',
        'post_password',
        'post_name',
        'to_ping',
        'pinged',
        'post_modified',
        'post_modified_gmt',
        'post_content_filtered',
        'post_parent',
        'guid',
        'menu_order',
        'post_type',
        'post_mime_type',
        'comment_count'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'post_author', 'ID');
    }
}