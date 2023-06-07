<?php
namespace App\Repositories\Ticket;

use App\Queries\Ticket\ResponseQuery;
use Illuminate\Support\Str;


class ResponseRepository
{
    
    private $ResponseQuery;

    public function __construct(ResponseQuery $ResponseQuery)
    {
        $this->ResponseQuery = $ResponseQuery;
    }

    public function all()
    {
        return $this->ResponseQuery->all();
    }

    public function findById($id)
    {
        return $this->ResponseQuery->findById($id);
    }
    
    public function countResponses($my_dept, $closed = 0) {
        return $this->ResponseQuery->countResponses($my_dept, $closed);
    }
    
    public function getTicketResponses($ticket_id)
    {
        return $this->ResponseQuery->getTicketResponses($ticket_id);
    }

    public function getTicketsResponses($isClosed, $department_id, $fromLimit, $perPage)
    {
        return $this->ResponseQuery->getTicketsResponses($isClosed, $department_id, $fromLimit, $perPage);
    }

    public function GetRefferedTickets($department_id)
    {
        return $this->ResponseQuery->GetRefferedTickets($department_id);
    }
    
}