<?php
namespace App\Queries\Ticket;

use App\Models\Ticket;

class TicketQuery
{
    public function all()
    {
        return Ticket::all();
    }

    public function findById($id)
    {
        return Ticket::find($id);
    }
    
    public function makeNull(){
        return new Ticket();
    }
    
    public function countTickets($userId)
    {
        return \DB::table('ti_ticket')
            ->select(\DB::raw('count(ti_ticket.id) as total'))
            ->join('ti_category', 'ti_ticket.category_id', '=', 'ti_category.id')
            ->join('ti_ticket_state', 'ti_ticket_state.ticket_id', '=', 'ti_ticket.id')
            ->join('ti_state', 'ti_ticket_state.completed_state_id', '=', 'ti_state.id')
            ->where('ti_ticket.user_id', '=', $userId)
            ->where('ti_ticket.deleted', '=', '0')
            ->first()->total;
    }
    
    public function getTickets($userId, $offset, $limit)
    {
        return \DB::table('ti_ticket')
                ->select('ti_ticket.title', 'ti_ticket.user_visited', 'ti_ticket.closed', 'ti_category.title as category', 'ti_category.id as cid',
                         'ti_ticket.course', 'ti_ticket_state.completed_state_id', 'ti_state.title as state', 'ti_ticket.id', 'ti_ticket.date',
                         'ti_ticket.ticket_priority', 'ti_ticket.ticket_type', 'ti_ticket_state.date as sdate')
                ->join('ti_category', 'ti_ticket.category_id', '=', 'ti_category.id')
                ->join('ti_ticket_state', 'ti_ticket_state.ticket_id', '=', 'ti_ticket.id')
                ->join('ti_state', 'ti_ticket_state.completed_state_id', '=', 'ti_state.id')
                ->where('ti_ticket.user_id', '=', $userId)
                ->where('ti_ticket.deleted', '=', '0')
                ->orderBy('ti_ticket.closed')
                ->orderBy('ti_ticket.id', 'desc')
                ->offset($offset)
                ->limit($limit)
                ->get();
    }
    
    public function getAssignTicketsToUserByTicketId($ticket_id)
    {
        return Ticket::find($ticket_id)->assignTicketsToUser;
    }
}