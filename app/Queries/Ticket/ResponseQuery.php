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

    public function getLastResponse($tid, $skipSystemMessages = false)
    {
        if( $skipSystemMessages === true ){

            $lastResponse = Response::where('ticket_id', $tid)
            ->where('answer', 'not like', '%":"%')
            ->where('answer', 'not like', '%&quot;:&quot;%')
            ->orderBy('id', 'desc')->first();

            if( $lastResponse === null ){
                return $this->getLastResponse($tid);
            }

            return $lastResponse;
        }

        return Response::where('ticket_id', $tid)->orderBy('id', 'desc')->first();
    }

    public function getLastResponseWithDeleteds($tid)
    {
        return \DB::select("SELECT * FROM ti_response r WHERE r.ticket_id = ? ORDER BY r.`id` DESC LIMIT 1;", [$tid]);
    }

    public function deleteResponseTicket($rid)
    {
        return Response::destroy((array) $rid);
    }

    public function countTicketResponsesByTicketId($tid)
    {
        return Response::query()->where('ticket_id', $tid)->count();
    }

    public function getResponseAfter24Hours()
    {
        return \DB::select("SELECT * FROM ti_response r
        WHERE r.`date` BETWEEN DATE_SUB(NOW(), INTERVAL 48 HOUR) AND DATE_SUB(NOW(), INTERVAL 24 HOUR)
        AND r.`answer` NOT LIKE '{%'
        AND r.`deleted_at` IS NULL
        AND EXISTS(SELECT t.user_id from ti_ticket t WHERE t.ticket_status = 'Pending Review' and t.isLateResponse = 0 and t.id = r.ticket_id)
        AND NOT EXISTS(SELECT f.response_id from ti_tickets_forward f WHERE r.ticket_id = f.ticket_id)
        AND NOT EXISTS(SELECT ts.id from ti_ticket_state ts WHERE ts.ticket_id = r.ticket_id AND ts.completed_state_id = 3)
        GROUP BY r.ticket_id
        ORDER BY r.`date`;");
    }

    public function countResponses($department_id, $closed)
    {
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
            ->whereIn('ti_state2.department_id', $department_id)
            ->groupBy('ti_response.ticket_id')
            ->count();
    }

    public function getTicketResponses($ticket_id)
    {
        // department_id
        // from_user as ti_users.fn, ' ', ti_users.ln
        return \DB::table('ti_response')
            ->select(
                'ti_response.id'
                ,'ti_response.ticket_id'
                ,'ti_response.date'
                ,'ti_response.from_user_id'
                ,'ti_response.answer'
                ,'ti_response.deleted_at'
                ,'state_from.title AS from_state'
                ,'state_to.title AS to_state'
                ,'ti_response.rate'
            )
            ->join('ti_state AS state_from', 'ti_response.from_state', '=', 'state_from.id')
            ->join('ti_state AS state_to', 'ti_response.to_state', '=', 'state_to.id')
            ->where('ticket_id', '=', $ticket_id)
            ->orderBy('id')
            ->get();
    }

    public function getTicketsResponses($isClosed, $department_id, $fromLimit, $perPage)
    {
        return \DB::select("SELECT ti_ticket.id as `id`,
                ti_response.id as `resp_id`,
                ti_response.ticket_id,
                ti_response.date,
                ti_response.from_user_id,
                ti_response.answer,
                ti_response.from_state AS `from`,
                ti_response.to_state AS `to`,
                ti_ticket.`name`,
                ti_ticket.course,
                ti_ticket.category_id as `cid`,
                ti_ticket.tell,
                ti_ticket.date,
                ti_ticket.title,
                ti_ticket.ticket_priority,
                ti_ticket.ticket_type,
                ti_state.title as `state`,
                ti_category.title as `category`
            FROM
                ti_response
            INNER JOIN ti_state ON ti_response.to_state = ti_state.id
            INNER JOIN ti_ticket ON ti_response.ticket_id = ti_ticket.id
            INNER JOIN ti_category ON ti_ticket.category_id = ti_category.id
            INNER JOIN ti_ticket_state ON ti_ticket_state.next_state = ti_state.id
            INNER JOIN ti_response as ti_response2 ON ti_response2.id = (select respToSelect.id from ti_response as respToSelect where respToSelect.ticket_id = ti_ticket.id ORDER BY respToSelect.id DESC limit 1 )
            INNER JOIN ti_state as ti_state2  ON ti_state2.id = ti_response2.to_state
            WHERE ti_ticket.closed = ? AND
                ti_state2.department_id IN (?)
            group by ti_response.ticket_id order by ti_ticket.id desc limit ?,? ", [$isClosed, join(',', (array) $department_id), $fromLimit, $perPage]);
    }

    public function GetRefferedTickets($department_id)
    {
        return \DB::select("SELECT
                                        ti_ticket.id as `id`,
                                        ti_response.id as `resp_id`,
                                        ti_response.ticket_id,
                                        ti_response.date,
                                        ti_response.from_user_id,
                                        ti_response.answer,
                                        ti_response.from_state AS `from`,
                                        ti_response.to_state AS `to`,
                                        ti_ticket.`name`,
                                        ti_ticket.course,
                                        ti_ticket.category_id as `cid`,
                                        ti_ticket.tell,
                                        ti_ticket.date,
                                        ti_ticket.title,
                                        ti_state.title as `state`,
                                        ti_category.title as `category`
                                    FROM
                                        ti_response
                                    INNER JOIN ti_state ON ti_response.to_state = ti_state.id
                                    INNER JOIN ti_ticket ON ti_response.ticket_id = ti_ticket.id
                                    INNER JOIN ti_category ON ti_ticket.category_id = ti_category.id
                                    WHERE
                                        ti_state.department_id IN(?)
                                     group by ti_response.ticket_id", [join(',', (array) $department_id)]);
    }
    
    public function insert($response_data_arr)
    {
        $response = new Response();
        $response->fill($response_data_arr);
        $response->save();
        
        $response_id = $response->id;
        
        return $response_id;
    }
}
