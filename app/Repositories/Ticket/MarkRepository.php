<?php
namespace App\Repositories\Ticket;

use App\Queries\Ticket\MarkQuery;

class MarkRepository
{
    private $MarkQuery;

    public function __construct(MarkQuery $MarkQuery)
    {
        $this->MarkQuery = $MarkQuery;
    }

    public function all()
    {
        return $this->MarkQuery->all();
    }

    public function findById($id)
    {
        return $this->MarkQuery->findById($id);
    }

    public function findByUserIdAndTicketId($usert_id, $ticket_id)
    {
        return $this->MarkQuery->findByUserIdAndTicketId($usert_id, $ticket_id);
    }
}