<?php
namespace App\Repositories\Ticket;

use App\Queries\Ticket\CommentQuery;

class CommentRepository
{
    
    private $CommentQuery;

    public function __construct(CommentQuery $CommentQuery)
    {
        $this->CommentQuery = $CommentQuery;
    }
    
    public function all()
    {
        return $this->CommentQuery->all();
    }
    
    public function findById($id)
    {
        return $this->CommentQuery->findById($id);
    }

    public function getCommentsTicket($ticket_id)
    {
        return $this->CommentQuery->getCommentsTicket($ticket_id);
    }
}

