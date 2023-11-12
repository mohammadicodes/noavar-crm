<?php
namespace App\Repositories\Ticket;

use App\Queries\Ticket\ForwardQuery;

class ForwardRepository
{
    private $ForwardQuery;

    public function __construct(ForwardQuery $ForwardQuery)
    {
        $this->ForwardQuery = $ForwardQuery;
    }

    public function all()
    {
        return $this->ForwardQuery->all();
    }

    public function findById($id)
    {
        return $this->ForwardQuery->findById($id);
    }
}