<?php
namespace App\Queries\Ticket;

use App\Models\Ticket\Attach;

class AttachQuery
{
    public function all()
    {
        return Attach::all();
    }

    public function findById($id = 0)
    {
        return Attach::find($id);
    }
    
    public function getAttachByResponseId($ResponseId)
    {
        return Attach::where('response_id', $ResponseId)->get();
    }
}