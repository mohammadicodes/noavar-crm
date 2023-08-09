<?php
namespace App\Repositories\Ticket;

use App\Queries\Ticket\ticketStateQuery;
use Illuminate\Support\Str;


class ticketStateRepository
{
    
    private $ticketStateQuery;
    public $Intermediary;

    public function __construct(ticketStateQuery $ticketStateQuery)
    {
        $this->ticketStateQuery = $ticketStateQuery;
    }

    public function all()
    {
        return $this->ticketStateQuery->all();
    }

    public function findById($id)
    {
        return $this->ticketStateQuery->findById($id);
    }
    
    public function findByTicketId($ticket_id, $justFirst = true)
    {
        return $this->ticketStateQuery->findByTicketId($ticket_id, $justFirst);
    }

    public function getAllTicketStateByTicketId($ticket_id)
    {
        return $this->ticketStateQuery->findByTicketId($ticket_id, false);
    }
    
    public function getCompletedStates( $ticket_id ) {
	    $ticket = $this->findByTicketId($ticket_id);
    	return $ticket->completed_states;
    }
    
}