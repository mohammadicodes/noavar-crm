<?php

namespace App\Queries\Ticket;
use App\Models\Ticket\ticketTag;

Class ticketTagQuery
{


    public function all()
    {
        return ticketTag::all();
    }

    public function findById($id)
    {
        return ticketTag::find($id);
    }
}