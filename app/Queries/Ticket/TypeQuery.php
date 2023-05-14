<?php
namespace App\Queries\Ticket;

use App\Models\Ticket\Type;

class TypeQuery
{
    public function all()
    {
        return Type::all();
    }

    public function findById($id)
    {
        return Type::find($id);
    }
}