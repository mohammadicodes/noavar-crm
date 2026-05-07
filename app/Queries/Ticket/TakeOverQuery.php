<?php

namespace App\Queries\Ticket;
use App\Models\Ticket\TakeOver;

class TakeOverQuery
{


    public function all()
    {
        return TakeOver::all();
    }

    public function findById($id)
    {
        return TakeOver::find($id);
    }

    public function findByTicketId($id)
    {
        return TakeOver::where('ticket_id', $id)->with(['ticket', 'user'])->get();
    }
    
    public function insertTakeOver($data_array)
    {
        $TakeOver = TakeOver::create([
            'ticket_id' => $data_array['ticket_id'],
            'user_id' => $data_array['user_id'],
        ]);
        
        $TakeOver_id = $TakeOver->id;
        
        return $TakeOver_id;
    }
}