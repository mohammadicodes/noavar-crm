<?php
namespace App\Queries\Ticket;

use App\Models\Ticket\Response;

class ResponseQuery
{
    public function all()
    {
        return Response::all();
    }

    public function findById($id = 0)
    {
        return Response::find($id);
    }
    
    public function countResponses($my_dept, $closed) {
        return \DB::table('ti_response')
                ->join('ti_state', 'ti_response.to_state', '=', 'ti_state.id')
                ->join('ti_ticket', 'ti_response.ticket_id', '=', 'ti_ticket.id')
                ->join('ti_category', 'ti_ticket.category_id', '=', 'ti_category.id')
                ->join('ti_ticket_state', 'ti_ticket_state.next_state', '=', 'ti_state.id')
                ->join('ti_response as ti_response2', function ($join) {
                    $join->on('ti_response2.id', '=', \DB::raw('(select respToSelect.id from ti_response as respToSelect where respToSelect.ticket_id = ti_ticket.id ORDER BY respToSelect.id DESC limit 1 )'));
                })
                ->join('ti_state as ti_state2', 'ti_state2.id', '=', 'ti_response2.to_state')
                ->join('ti_assign_tickets_to_user as assign2user', 'assign2user.ticket_id', '=', 'ti_ticket.id')
                ->where('ti_ticket.closed', '=', $closed)
                ->where('ti_state2.department_id', '=', $my_dept)
                ->groupBy('ti_response.ticket_id')
                ->count();
    }
    
    public function getTicketResponses($ticket_id)
    {
        // department_id
        // from_user as ti_users.fn, ' ', ti_users.ln
        return \DB::table('ti_response')
            ->select('ti_response.id', 'ti_response.ticket_id', 'ti_response.date', 'ti_response.from_user_id', 
                'ti_response.answer', 'state_from.title AS from_state', 'state_to.title AS to_state')
            ->join('ti_state AS state_from', 'ti_response.from_state', '=', 'state_from.id')
            ->join('ti_state AS state_to', 'ti_response.to_state', '=', 'state_to.id')
            ->where('ticket_id', '=', $ticket_id)
            ->orderBy('id')
            ->get();
    }
}