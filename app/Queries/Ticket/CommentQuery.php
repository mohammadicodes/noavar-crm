<?php
namespace App\Queries\Ticket;

use App\Models\Ticket\Comment;

class CommentQuery
{
    public function all()
    {
        return Comment::all();
    }

    public function findById($id = 0)
    {
        return Comment::find($id);
    }
}