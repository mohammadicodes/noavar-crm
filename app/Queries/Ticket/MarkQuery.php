<?php
namespace App\Queries\Ticket;

use App\Models\Ticket\Mark;

class MarkQuery
{
    public function all()
    {
        return Mark::all();
    }

    public function findById($id)
    {
        return Mark::find($id);
    }

    public function findByUserIdAndTicketId($usert_id, $ticket_id)
    {
        return Mark::where('user_id', $usert_id)->where('ticket_id', $ticket_id)->first();
    }
}