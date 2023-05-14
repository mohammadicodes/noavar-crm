<?php
namespace App\Queries\Ticket;

use App\Models\Ticket\ticketState;

class ticketStateQuery
{
    public function all()
    {
        return ticketState::all();
    }

    public function findById($id)
    {
        return ticketState::find($id);
    }
    
    public function findByTicketId($id)
    {
        return ticketState::where('ticket_id', $id)->first();
    }
}