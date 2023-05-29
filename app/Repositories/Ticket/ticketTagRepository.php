<?php

namespace App\Repositories\Ticket;
use App\Queries\Ticket\ticketTagQuery;

Class ticketTagRepository
{
   private $ticketTagQuery;

    public function __construct(ticketTagQuery $ticketTagQuery)
    {
        $this->ticketTagQuery = $ticketTagQuery;
    }

    public function all()
    {
        return $this->ticketTagQuery->all();
    }

    public function findById($id)
    {
        return $this->ticketTagQuery->findById($id);
    }
}