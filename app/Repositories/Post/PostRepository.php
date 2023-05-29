<?php

namespace App\Repositories\Post;
use App\Queries\Post\PostQuery;

Class PostRepository
{
   private $PostQuery;

    public function __construct(PostQuery $PostQuery)
    {
        $this->PostQuery = $PostQuery;
    }

    public function all()
    {
        return $this->PostQuery->all();
    }

    public function findById($id)
    {
        return $this->PostQuery->findById($id);
    }
}