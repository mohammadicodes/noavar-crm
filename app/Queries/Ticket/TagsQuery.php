<?php

namespace App\Queries\Ticket;
use App\Models\Ticket\Tags;

Class TagsQuery
{


    public function all()
    {
        return Tags::all();
    }

    public function findById($id)
    {
        return Tags::find($id);
    }
}