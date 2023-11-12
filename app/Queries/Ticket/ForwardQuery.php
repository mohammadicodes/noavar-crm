<?php
namespace App\Queries\Ticket;

use App\Models\Ticket\Forward;

class ForwardQuery
{
    public function all()
    {
        return Forward::all();
    }

    public function findById($id)
    {
        return Forward::find($id);
    }
}