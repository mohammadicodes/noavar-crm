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

    public function findByTicketId($id, $justFirst = true)
    {
        if ($justFirst === false){
            return ticketState::where('ticket_id', $id)->latest('date')->first();
        } elseif ($justFirst) {
            return ticketState::where('ticket_id', $id)->first();
        } else {
            return ticketState::where('ticket_id', $id)->get();
        }
    }
}