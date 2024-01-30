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
        return \DB::table('ti_ticket')
            ->select(
                'ti_department.title as category',
                'ti_category.id as cid',
                'ti_department.id as department_id',
                'ti_state.title as state',
                'ti_ticket.*'
            )
            ->leftJoin('ti_category', 'ti_ticket.category_id', '=', 'ti_category.id')
            ->leftJoin('ti_ticket_state', 'ti_ticket_state.ticket_id', '=', 'ti_ticket.id')
            ->leftJoin('ti_state', 'ti_ticket_state.completed_state_id', '=', 'ti_state.id')
            ->leftJoin('ti_department', 'ti_department.id', '=', 'ti_state.department_id')
            ->where('ti_ticket.id', $id)
            ->first();
    }

    public function makeNull()
    {
        return new Ticket();
    }

    private function _getTicketStatusValues()
    {
        $enumField = 'ticket_status';
        $tableName = 'ti_ticket';

        $enumValues = \DB::table('information_schema.COLUMNS')
            ->select('COLUMN_TYPE')
            ->where('TABLE_SCHEMA', config('database.connections.mysql.database'))
            ->where('TABLE_NAME', $tableName)
            ->where('COLUMN_NAME', $enumField)
            ->pluck('COLUMN_TYPE');

        $enumValues = str_replace(['["set(', 'enum(', '"', ')', ']', '['], '', $enumValues);
        $enumValues = explode(',', $enumValues);

        $index = array_search("'Reviewing'", $enumValues, false);
        if ($index !== false) {
            unset($enumValues[$index]);
            array_unshift($enumValues, "'Reviewing'");
        }

        return join(',', array_map('trim', $enumValues));
    }

    public function countTickets($userId, $ticket_status = null, $q = '')
    {
        $user_ids = [];
        if ($q != '') {
            $user_ids = \DB::table('fef_users')->select("id")->where('user_login', 'LIKE', '%' . $q . '%')->pluck('id');
        }
        $tickets = \DB::table('ti_ticket')
            ->select(\DB::raw('count(ti_ticket.id) as total'))
            ->join('ti_category', 'ti_ticket.category_id', '=', 'ti_category.id')
            ->join('ti_ticket_state', 'ti_ticket_state.ticket_id', '=', 'ti_ticket.id')
            ->join('ti_state', 'ti_ticket_state.completed_state_id', '=', 'ti_state.id')
            ->join('ti_department', 'ti_department.id', '=', 'ti_state.department_id')
            ->where('ti_ticket.user_id', '=', $userId)
            ->where('ti_ticket.deleted', '=', '0')
            ->where(function ($query) use ($q, $user_ids) {
                if ($q != '') {
                    $query->where('ti_ticket.id', 'LIKE', '%' . $q . '%');
                    $query->orWhere('ti_ticket.title', 'LIKE', '%' . $q . '%');

                    $query->orWhere('ti_ticket.user_id', $q);
                    $query->orWhere('ti_ticket.to_user_id', $q);

                    $query->orWhereIn('ti_ticket.user_id', $user_ids);
                    $query->orWhereIn('ti_ticket.to_user_id', $user_ids);
                }
            });

        if (isset($ticket_status)) {
            $tickets->where('ti_ticket.ticket_status', $ticket_status);
        }

        return $tickets->first()->total;
    }

    public function getTickets($userId, $offset, $limit, $ticket_status = null, $q = '')
    {
        $user_ids = [];
        if ($q != '') {
            $user_ids = \DB::table('fef_users')->select("id")->where('user_login', 'LIKE', '%' . $q . '%')->pluck('id');
        }

        $_getTicketStatusValues = $this->_getTicketStatusValues();

        $tickets = \DB::table('ti_ticket')
            ->select(
                'ti_ticket.title',
                'ti_ticket.user_visited',
                'ti_ticket.closed',
                'ti_department.title as category',
                'ti_category.id as cid',
                'ti_department.id as department_id',
                'ti_ticket.course',
                'ti_ticket_state.completed_state_id',
                'ti_state.title as state',
                'ti_ticket.id',
                'ti_ticket.date',
                'ti_ticket.ticket_priority',
                'ti_ticket.ticket_type',
                'ti_ticket_state.date as sdate',
                'ti_ticket.ticket_status',
                'ti_ticket.isLateResponse',
            )
            ->join('ti_category', 'ti_ticket.category_id', '=', 'ti_category.id')
            ->join('ti_ticket_state', 'ti_ticket_state.ticket_id', '=', 'ti_ticket.id')
            ->join('ti_state', 'ti_ticket_state.completed_state_id', '=', 'ti_state.id')
            ->join('ti_department', 'ti_department.id', '=', 'ti_state.department_id')
            ->where('ti_ticket.user_id', $userId)
            ->where('ti_ticket.deleted', '0')
            ->where(function ($query) use ($q, $user_ids) {
                if ($q != '') {
                    $query->where('ti_ticket.id', 'LIKE', '%' . $q . '%');
                    $query->orWhere('ti_ticket.title', 'LIKE', '%' . $q . '%');

                    $query->orWhere('ti_ticket.user_id', $q);
                    $query->orWhere('ti_ticket.to_user_id', $q);

                    $query->orWhereIn('ti_ticket.user_id', $user_ids);
                    $query->orWhereIn('ti_ticket.to_user_id', $user_ids);
                }
            });


        if (isset($ticket_status)) {
            $tickets->where('ti_ticket.ticket_status', $ticket_status);
        }

        return $tickets->orderByRaw("FIELD(ticket_status, $_getTicketStatusValues)")
            ->orderBy('sdate', 'desc')
            ->offset($offset)
            ->limit($limit)
            ->get();
    }

    public function getAssignTicketsToUserByTicketId($ticket_id)
    {
        return Ticket::find($ticket_id)->assignTicketsToUser;
    }

    public function getUserIdsWhereUserLogin($q)
    {
        if ($q != '') {
            return \DB::table('fef_users')
                ->select('id')
                ->where('user_login', 'LIKE', '%' . $q . '%')
                ->pluck('id');
        }
        return [];
    }

    private function _searchByTicketQuery(&$query, $q, $user_ids)
    {
        if ($q != '') {
            $query->where('ti_ticket.id', 'LIKE', '%' . $q . '%')
                ->orWhere('ti_ticket.title', 'LIKE', '%' . $q . '%')
                ->orWhere('ti_ticket.user_id', $q)
                ->orWhere('ti_ticket.to_user_id', $q)
                ->orWhereIn('ti_ticket.user_id', $user_ids)
                ->orWhereIn('ti_ticket.to_user_id', $user_ids);
        }
    }

    private function _getMyTicketQuery($user_id, $q, $user_ids, $ticket_status = null)
    {
        $tickets = \DB::table('ti_ticket')
            ->select('ti_ticket.id', 'ti_ticket_mark.ticket_id', 'ti_ticket.ticket_status', 'ti_ticket_state.date as sdate', 'ti_ticket.updated_at')
            ->join('ti_ticket_state', 'ti_ticket_state.ticket_id', '=', 'ti_ticket.id')
            ->leftjoin('ti_ticket_mark', function ($join) use ($user_id) {
                $join->on('ti_ticket.id', '=', 'ti_ticket_mark.ticket_id')
                    ->on('ti_ticket_mark.user_id', '=', \DB::raw($user_id));
            })
            ->where(function ($query) use ($user_id) {
                $query->where('ti_ticket.user_id', $user_id)
                    ->orWhere('ti_ticket.to_user_id', $user_id);
            })
            ->where(function ($query) use ($q, $user_ids) {
                $this->_searchByTicketQuery($query, $q, $user_ids);
            })
            ->where('ti_ticket.deleted', '0');


        if (isset($ticket_status)) {
            $tickets->where('ti_ticket.ticket_status', $ticket_status);
        }

        return $tickets;
    }

    private function _getMyDepartmentTicketQuery($department_ids, $q, $user_ids, $mark_user_id, $ticket_status = null)
    {
        $tickets = \DB::table('ti_ticket')
            ->select('ti_ticket.id', 'ti_ticket_mark.ticket_id', 'ti_ticket.ticket_status', 'ti_ticket_state.date as sdate', 'ti_ticket.updated_at')
            ->join('ti_ticket_state', 'ti_ticket_state.ticket_id', '=', 'ti_ticket.id')
            ->join('ti_state', 'ti_ticket_state.completed_state_id', '=', 'ti_state.id')
            ->leftjoin('ti_ticket_mark', function ($join) use ($mark_user_id) {
                $join->on('ti_ticket.id', '=', 'ti_ticket_mark.ticket_id')
                    ->on('ti_ticket_mark.user_id', '=', \DB::raw($mark_user_id));
            })
            ->whereIn('ti_state.department_id', $department_ids)
            ->where(function ($query) use ($q, $user_ids) {
                $this->_searchByTicketQuery($query, $q, $user_ids);
            })
            ->where('ti_ticket.deleted', '0');


        if (isset($ticket_status)) {
            $tickets->where('ti_ticket.ticket_status', $ticket_status);
        }

        return $tickets;
    }

    private function _getContentTicketQuery($department_ids, $q, $mark_user_id, $ticket_status = null)
    {
        $tickets = \DB::table('ti_ticket')
            ->select('ti_ticket.id', 'ti_ticket_mark.ticket_id', 'ti_ticket.ticket_status', 'ti_ticket_state.date as sdate', 'ti_ticket.updated_at')
            ->join('ti_ticket_state', 'ti_ticket_state.ticket_id', '=', 'ti_ticket.id')
            ->join('ti_state', 'ti_ticket_state.completed_state_id', '=', 'ti_state.id')
            ->join('ti_response', 'ti_ticket.id', '=', 'ti_response.ticket_id')
            ->leftjoin('ti_ticket_mark', function ($join) use ($mark_user_id) {
                $join->on('ti_ticket.id', '=', 'ti_ticket_mark.ticket_id')
                    ->on('ti_ticket_mark.user_id', '=', \DB::raw($mark_user_id));
            })
            ->whereIn('ti_state.department_id', $department_ids)
            ->where('answer', 'LIKE', "%$q%")
            ->where('ti_ticket.deleted', '0');

        if (isset($ticket_status)) {
            $tickets->where('ti_ticket.ticket_status', $ticket_status);
        }

        return $tickets;
    }

    public function countGetMyTicketsAndMyDepartmentTicket($user_id, $department_ids, $ticket_status = null, $q = '')
    {
        $user_ids = $this->getUserIdsWhereUserLogin($q);
        $myTicketQuery = $this->_getMyTicketQuery($user_id, $q, $user_ids, $ticket_status);
        $myDepartmentTicketQuery = $this->_getMyDepartmentTicketQuery($department_ids, $q, $user_ids, $user_id, $ticket_status);
        $contentsTicket = $this->_getContentTicketQuery($department_ids, $q, $user_id, $ticket_status);

        $MyTicketsAndMyDepartmentTicket = $myDepartmentTicketQuery
            ->union($myTicketQuery)
            ->union($contentsTicket)
            ->count();

        return $MyTicketsAndMyDepartmentTicket;
    }

    public function GetMyTicketsAndMyDepartmentTicket($user_id, $department_ids, $offset, $limit, $ticket_status = null, $q = '')
    {
        $user_ids = $this->getUserIdsWhereUserLogin($q);
        $myTicketQuery = $this->_getMyTicketQuery($user_id, $q, $user_ids, $ticket_status);
        $myDepartmentTicketQuery = $this->_getMyDepartmentTicketQuery($department_ids, $q, $user_ids, $user_id, $ticket_status);
        $contentsTicket = $this->_getContentTicketQuery($department_ids, $q, $user_id, $ticket_status);

        $_getTicketStatusValues = $this->_getTicketStatusValues();

        $MyTicketsAndMyDepartmentTicket = $myDepartmentTicketQuery
            ->union($myTicketQuery)
            ->union($contentsTicket)
            ->offset($offset)
            ->limit($limit)
            ->orderBy('ticket_id', 'desc')
            ->orderByRaw("FIELD(ticket_status, $_getTicketStatusValues)")
            ->orderBy('updated_at', 'desc')
            // ->toSql();
            ->pluck('id')
            ->toArray();

        $result = \DB::table('ti_ticket')
            ->select(
                'ti_ticket.user_id',
                'ti_ticket.to_user_id',
                'ti_ticket.title',
                'ti_ticket.user_visited',
                'ti_ticket.closed',
                'ti_department.title as category',
                'ti_category.id as cid',
                'ti_ticket.course',
                'ti_ticket_state.completed_state_id',
                'ti_state.title as state',
                'ti_ticket.id',
                'ti_ticket_mark.ticket_id',
                'ti_ticket.date',
                'ti_ticket.ticket_priority',
                'ti_ticket.ticket_type',
                'ti_ticket_state.date as sdate',
                'ti_ticket.ticket_status',
                'ti_ticket.rating_level',
                'ti_ticket.average_response',
                'ti_ticket.comment',
                'ti_ticket.updated_at',
                'ti_ticket.isLateResponse',
                'ti_ticket.device_type',
                'ti_ticket.no_answare',
            )
            ->leftJoin('ti_category', 'ti_ticket.category_id', '=', 'ti_category.id')
            ->leftJoin('ti_ticket_state', 'ti_ticket_state.ticket_id', '=', 'ti_ticket.id')
            ->leftJoin('ti_state', 'ti_ticket_state.completed_state_id', '=', 'ti_state.id')
            ->leftJoin('ti_department', 'ti_department.id', '=', 'ti_state.department_id')
            ->leftjoin('ti_ticket_mark', function ($join) use ($user_id) {
                $join->on('ti_ticket.id', '=', 'ti_ticket_mark.ticket_id')
                    ->on('ti_ticket_mark.user_id', '=', \DB::raw($user_id));
            })
            ->whereIn('ti_ticket.id', $MyTicketsAndMyDepartmentTicket)
            ->orderBy('ticket_id', 'desc')
            ->orderByRaw("FIELD(ticket_status, $_getTicketStatusValues)")
            ->orderBy('updated_at', 'desc')
            ->get();

        return $result;
    }

    public function countOpenTicket($user_id)
    {
        return Ticket::where('user_id', $user_id)->where('ticket_status', 'Replied')->count();
    }

    public function countReviewingTicket($user_id)
    {
        return Ticket::where('user_id', $user_id)->where('ticket_status', 'Reviewing')->count();
    }

    public function getListTickets($user_id)
    {
        return Ticket::where('user_id', $user_id)->get();
    }

}