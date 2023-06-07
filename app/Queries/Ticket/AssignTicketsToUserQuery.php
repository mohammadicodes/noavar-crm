<?php

namespace App\Queries\Ticket;
use App\Models\Ticket\AssignTicketsToUser;

Class AssignTicketsToUserQuery
{


    public function all()
    {
        return AssignTicketsToUser::all();
    }

    public function findById($id)
    {
        return AssignTicketsToUser::find($id);
    }
}