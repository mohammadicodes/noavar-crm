<?php // File: app/Post.php

namespace App;

use Corcel\Model\Meta\PostMeta as Corcel;
use App\User;

class PostMeta extends Corcel
{
    protected $connection = 'wordpress';

    protected $fillable = [
        'meta_id',
        'post_id',
        'meta_key',
        'meta_value'
    ];
}