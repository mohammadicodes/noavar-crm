<?php

namespace App\Repositories\NoavarOnline;
use App\Queries\NoavarOnline\FaqQuery;

Class FaqRepository
{
   private $FaqQuery;

    public function __construct(FaqQuery $FaqQuery)
    {
        $this->FaqQuery = $FaqQuery;
    }

    public function all()
    {
        return $this->FaqQuery->all();
    }

    public function findById($id)
    {
        return $this->FaqQuery->findById($id);
    }

    public function findByQuestion($q)
    {
        return $this->FaqQuery->findByQuestion($q);
    }
}