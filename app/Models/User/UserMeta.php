<?php // File: app/Post.php

namespace App;

use Corcel\Model\Meta\UserMeta as Corcel;

class UserMeta extends Corcel
{
    protected $connection = 'wordpress';

    protected $fillable = ['umeta_id', 'meta_key', 'meta_value', 'user_id'];
}