<?php

namespace App\Queries\Ticket;
use App\Models\Ticket\TakeOver;

Class TakeOverQuery
{


    public function all()
    {
        return TakeOver::all();
    }

    public function findById($id)
    {
        return TakeOver::find($id);
    }
}