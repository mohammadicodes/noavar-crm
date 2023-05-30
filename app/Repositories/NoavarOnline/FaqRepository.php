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

    public function findByAnswer($q)
    {
        return $this->FaqQuery->findByAnswer($q);
    }

    public function findByQuestionAndAnswer($q)
    {
        return $this->FaqQuery->findByQuestionAndAnswer($q);
    }

    public function regexpByQuestionAndAnswer($q){
        return $this->FaqQuery->regexpByQuestionAndAnswer($q);
    }
}