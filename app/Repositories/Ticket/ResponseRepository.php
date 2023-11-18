<?php
namespace App\Repositories\Ticket;

use App\Queries\Ticket\ResponseQuery;

class ResponseRepository
{

    private $ResponseQuery;

    public function __construct(ResponseQuery $ResponseQuery)
    {
        $this->ResponseQuery = $ResponseQuery;
    }

    public function all()
    {
        return $this->ResponseQuery->all();
    }

    public function findById($id)
    {
        return $this->ResponseQuery->findById($id);
    }

    public function countResponses($my_dept, $closed = 0)
    {
        return $this->ResponseQuery->countResponses($my_dept, $closed);
    }

    public function getTicketResponses($ticket_id)
    {
        $ticketResponses = $this->ResponseQuery->getTicketResponses($ticket_id);

        $TicketRepository = app(\App\Repositories\Ticket\TicketRepository::class);
        $ticket = $TicketRepository->findById($ticket_id);

        if ($ticket->ticket_status == "Reviewing") {
            $TakeOverRepository = app(\App\Repositories\Ticket\TakeOverRepository::class);
            $takeOver = $TakeOverRepository->findByTicketId($ticket_id);

            if (isset($takeOver)) {
                $takeOver = $takeOver->last();

                if (isset($takeOver)) {
                    $ResponseCommand = new \App\Commands\Ticket\ResponseUpdateCommand();
                    $ResponseCommand->id = 0;
                    $ResponseCommand->ticket_id = $ticket_id;
                    $ResponseCommand->date = $takeOver->created_at;
                    $ResponseCommand->from_user_id = $takeOver->user_id;
                    $ResponseCommand->answer = "کاربر گرامی، هم اکنون تیکت شما توسط اپراتور $takeOver->user_id در حال بررسی است و به محض ارسال پاسخ توسط اپراتور، به شما پیامک ارسال خواهد شد.";
                    $ResponseCommand->from_state = '';
                    $ResponseCommand->to_state = '';

                    $ticketResponses->push($ResponseCommand);
                }
            }
        }

        return $ticketResponses;
    }

    public function getTicketsResponses($isClosed, $department_id, $fromLimit, $perPage)
    {
        return $this->ResponseQuery->getTicketsResponses($isClosed, $department_id, $fromLimit, $perPage);
    }

    public function GetRefferedTickets($department_id)
    {
        return $this->ResponseQuery->GetRefferedTickets($department_id);
    }

    public function getLastResponse($tid)
    {
        return $this->ResponseQuery->getLastResponse($tid);
    }

    public function getLastResponseWithDeleteds($tid)
    {
        return $this->ResponseQuery->getLastResponseWithDeleteds($tid);
    }

    public function deleteResponseTicket($rid)
    {
        return $this->ResponseQuery->deleteResponseTicket($rid);
    }

    public function getResponseAfter24Hours()
    {
        return $this->ResponseQuery->getResponseAfter24Hours();
    }

}