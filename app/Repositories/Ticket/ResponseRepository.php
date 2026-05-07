<?php
namespace App\Repositories\Ticket;

use Illuminate\Support\Facades\Storage;
use App\Queries\Ticket\ResponseQuery;
use App\Commands\Ticket\ResponseUpdateCommand;
use App\Handlers\Ticket\ResponseHandler;
use App\Repositories\Ticket\AttachRepository;

class ResponseRepository
{

    private $ResponseQuery;
    private $StateRepository;
    private $ResponseUpdateCommand;
    private $ResponseHandler;
    private $AttachRepository;
 
    public function __construct(ResponseQuery $ResponseQuery , ResponseUpdateCommand $ResponseUpdateCommand ,ResponseHandler $ResponseHandler , AttachRepository $AttachRepository)
    {
        $this->ResponseQuery = $ResponseQuery;
        $this->ResponseUpdateCommand = $ResponseUpdateCommand;
        $this->ResponseHandler = $ResponseHandler;
        $this->AttachRepository = $AttachRepository;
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

    public function getCountTicketResponsesByTicketId($tid)
    {
        return $this->ResponseQuery->countTicketResponsesByTicketId($tid);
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

    public function getLastResponse($tid, $skipSystemMessages = false)
    {
        return $this->ResponseQuery->getLastResponse($tid, $skipSystemMessages);
    }

    public function getLastResponseWithDeleteds($tid)
    {
        return $this->ResponseQuery->getLastResponseWithDeleteds($tid);
    }

    public function deleteResponseTicket($rid)
    {
        $this->ResponseQuery->deleteResponseTicket($rid);
        
        return response()->json([
            'code' => 204,
            'message' => 'response deleted successfully',
        ]);
    }

    public function getResponseAfter24Hours()
    {
        return $this->ResponseQuery->getResponseAfter24Hours();
    }
    
    public function insertResponse($response_data_arr)
    {
        return $this->ResponseQuery->insert($response_data_arr);
    }
    
    public function getTicketResponsesApi($ticket_id)
    {
        $ticketResponses = $this->ResponseQuery->getTicketResponses($ticket_id);
        $TicketRepository = app(\App\Repositories\Ticket\TicketRepository::class);
        $ticket = $TicketRepository->findById($ticket_id);
        
        foreach ($ticketResponses as $ticketResponse) {
            
            $answers = html_entity_decode($ticketResponse->answer);
            $trimmed = trim($answers);
            $response_id = $ticketResponse->id;
            $attachments_info = $this->AttachRepository->getAttachByResponseId($response_id);
            
            
            foreach($attachments_info as $attachment_info){
                $attachment_info['base_url'] = "https://noav.ir/projects/laravel-core".Storage::url("uploads/".$attachment_info['name'].".".$attachment_info['ext']);
            }
            
            if ( strpos($trimmed, '{"type":') === 0 || strpos($trimmed, "{\"type\":") === 0 || strpos($trimmed, "{'type':") === 0 )
            {
                
                $ticketResponse->answer = json_decode($answers);
                $ticketResponse->answer->department_title = $ticketResponse->from_state;
                
            }else{
                
                $ticketResponse->answer = [
                    "type" => "message",
                    "content" => html_entity_decode($answers)
                ];
                
            }
            
            //check if ticket is closed by system after 24 hours
            if(isset($ticketResponse->answer->userId) && $ticketResponse->answer->userId == 0)
            {
                $ticketResponse->answer->type = "closeTicketBySystem";
            }
            
            //if specific response of ticket is deleted then change answer type to deletedMessage
            if($ticketResponse->deleted_at != null)
            {
                $ticketResponse->answer = (object) ['type' => 'deletedMessage' , 'content' => null];
            }
            
            //if specific response of ticket has attachment files then add them to response result
            if(count($attachments_info) > 0)
            {
                $ticketResponse->attachments_info = $attachments_info;
            }
        
            //if user checks the response of admin, can not edit or delete the response anymore
            $ResponseTipe = (array)$ticketResponse->answer;
            if($ResponseTipe['type'] == 'message')
            {
                if($ticket->user_visited == 1)
                {
                    $ticketResponse->can_edit = false;
                    $ticketResponse->can_delete = false;
                }else{
                    $ticketResponse->can_edit = true;
                    $ticketResponse->can_delete = true;
                }
                
            }
        
        }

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
    
    public function updateResponse($array_data , $response_id)
    {
        $date = new \DateTime(null, new \DateTimeZone('Asia/Tehran'));
        $time = $date->format('Y-m-d H:i:s');
        $answer = $array_data['answer'];
        $user_id = $array_data['user_id'];
        
        $response_info = $this->findById($response_id);
        
        if($user_id == $response_info['from_user_id'])
        {
            $this->ResponseUpdateCommand->id = $response_id;
            $this->ResponseUpdateCommand->answer = $answer;
            $this->ResponseUpdateCommand->date = $time;
        
            $this->ResponseHandler->update($this->ResponseUpdateCommand);
            
            $code = 200;
            $message = 'content for response_id '.$response_id.' updated successfully';
        }else{
            $code = 403;
            $message = 'this user isnt owner of this response';
        }
        
        return response()->json([
            'code' => $code,
            'message' => $message,
        ], $code);
    }
    
    public function deleteResponseTicketApi($response_id , $user_id)
    {
        
        $response_info = $this->findById($response_id);
        
        if($response_info != null)
        {
            if($user_id == $response_info['from_user_id'])
            {
                $this->ResponseQuery->deleteResponseTicket($response_id);
                $message = 'response deleted successfully';
                $code = 200;
            }else{
                $message = 'this user isnt owner of this response';
                $code = 403;
            }
        }else{
            $message = 'there is no response';
            $code = 500;
        }
        
        return response()->json([
            'code' => $code,
            'message' => $message,
        ], $code);
        
    }

}
