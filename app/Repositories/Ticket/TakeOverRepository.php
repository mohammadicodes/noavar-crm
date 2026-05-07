<?php

namespace App\Repositories\Ticket;
use App\Queries\Ticket\TakeOverQuery;

class TakeOverRepository
{
   private $TakeOverQuery;

    public function __construct(TakeOverQuery $TakeOverQuery)
    {
        $this->TakeOverQuery = $TakeOverQuery;
    }

    public function all()
    {
        return $this->TakeOverQuery->all();
    }

    public function findById($id)
    {
        return $this->TakeOverQuery->findById($id);
    }

    public function findByTicketId($id)
    {
        return $this->TakeOverQuery->findByTicketId($id);
    }
    
    public function insertTakeOver($data_array)
    {
        return $this->TakeOverQuery->insertTakeOver($data_array);
    }
}