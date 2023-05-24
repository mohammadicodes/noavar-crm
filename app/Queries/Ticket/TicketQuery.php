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

    public function makeNull()
    {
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
            ->select(
                'ti_ticket.title',
                'ti_ticket.user_visited',
                'ti_ticket.closed',
                'ti_category.title as category',
                'ti_category.id as cid',
                'ti_ticket.course',
                'ti_ticket_state.completed_state_id',
                'ti_state.title as state',
                'ti_ticket.id',
                'ti_ticket.date',
                'ti_ticket.ticket_priority',
                'ti_ticket.ticket_type',
                'ti_ticket_state.date as sdate'
            )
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

    public function countGetMyTicketsAndMyDepartmentTicket($user_id, $department_ids)
    {
        $myTicket = \DB::table('ti_ticket')
            ->select('ti_ticket.id')
            ->where(function ($query) use ($user_id) {
                $query->where('ti_ticket.user_id', $user_id);
                $query->orWhere('ti_ticket.to_user_id', $user_id);
            })
            ->where('ti_ticket.deleted', '=', '0');

        $MyTicketsAndMyDepartmentTicket = \DB::table('ti_ticket')
            ->select('ti_ticket.id')
            ->join('ti_ticket_state', 'ti_ticket_state.ticket_id', '=', 'ti_ticket.id')
            ->join('ti_state', 'ti_ticket_state.completed_state_id', '=', 'ti_state.id')
            ->whereIn('ti_state.department_id', $department_ids)
            ->where('ti_ticket.deleted', '=', '0')
            ->union($myTicket)
            ->orderBy('id', 'desc')
            ->count();

            return $MyTicketsAndMyDepartmentTicket;
    }

    public function GetMyTicketsAndMyDepartmentTicket($user_id, $department_ids, $offset, $limit)
    {
        $myTicket = \DB::table('ti_ticket')
            ->select('ti_ticket.id')
            ->where(function ($query) use ($user_id) {
                $query->where('ti_ticket.user_id', $user_id);
                $query->orWhere('ti_ticket.to_user_id', $user_id);
            })
            ->where('ti_ticket.deleted', '=', '0');

        $MyTicketsAndMyDepartmentTicket = \DB::table('ti_ticket')
            ->select('ti_ticket.id')
            ->join('ti_ticket_state', 'ti_ticket_state.ticket_id', '=', 'ti_ticket.id')
            ->join('ti_state', 'ti_ticket_state.completed_state_id', '=', 'ti_state.id')
            ->whereIn('ti_state.department_id', $department_ids)
            ->where('ti_ticket.deleted', '=', '0')
            ->union($myTicket)
            ->orderBy('id', 'desc')
            ->offset($offset)
            ->limit($limit)
            ->get()->pluck('id')->toArray();

        $result = \DB::table('ti_ticket')
            ->select(
                'ti_ticket.user_id',
                'ti_ticket.to_user_id',
                'ti_ticket.title',
                'ti_ticket.user_visited',
                'ti_ticket.closed',
                'ti_category.title as category',
                'ti_category.id as cid',
                'ti_ticket.course',
                'ti_ticket_state.completed_state_id',
                'ti_state.title as state',
                'ti_ticket.id',
                'ti_ticket.date',
                'ti_ticket.ticket_priority',
                'ti_ticket.ticket_type',
                'ti_ticket_state.date as sdate'
            )
            ->leftJoin('ti_category', 'ti_ticket.category_id', '=', 'ti_category.id')
            ->leftJoin('ti_ticket_state', 'ti_ticket_state.ticket_id', '=', 'ti_ticket.id')
            ->leftJoin('ti_state', 'ti_ticket_state.completed_state_id', '=', 'ti_state.id')
            ->whereIn('ti_ticket.id', $MyTicketsAndMyDepartmentTicket)
            ->orderBy('ti_ticket.id', 'desc')
            ->get();

            // pdd($result, $offset, $limit);

            return $result;
    }
}