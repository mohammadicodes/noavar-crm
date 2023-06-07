<?php

namespace App\Repositories\Ticket;
use App\Queries\Ticket\AssignTicketsToUserQuery;

Class AssignTicketsToUserRepository
{
   private $AssignTicketsToUserQuery;

    public function __construct(AssignTicketsToUserQuery $AssignTicketsToUserQuery)
    {
        $this->AssignTicketsToUserQuery = $AssignTicketsToUserQuery;
    }

    public function all()
    {
        return $this->AssignTicketsToUserQuery->all();
    }

    public function findById($id)
    {
        return $this->AssignTicketsToUserQuery->findById($id);
    }
}