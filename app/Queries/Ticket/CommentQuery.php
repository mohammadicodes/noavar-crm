<?php
namespace App\Queries\Ticket;

use App\Models\Ticket\Comment;

class CommentQuery
{
    public function all()
    {
        return Comment::all();
    }

    public function findById($id)
    {
        return Comment::find($id);
    }

    public function getCommentsTicket($ticket_id)
    {
        return Comment::where('ticket_id', $ticket_id)->get();
    }
}