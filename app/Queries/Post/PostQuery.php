<?php

namespace App\Queries\Post;
use App\Models\Post\Post;

Class PostQuery
{


    public function all()
    {
        return Post::all();
    }

    public function findById($id)
    {
        return Post::find($id);
    }
}