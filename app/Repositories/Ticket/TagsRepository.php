<?php

namespace App\Repositories\Ticket;
use App\Queries\Ticket\TagsQuery;

Class TagsRepository
{
   private $TagsQuery;

    public function __construct(TagsQuery $TagsQuery)
    {
        $this->TagsQuery = $TagsQuery;
    }

    public function all()
    {
        return $this->TagsQuery->all();
    }

    public function findById($id)
    {
        return $this->TagsQuery->findById($id);
    }
}