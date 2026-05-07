<?php
namespace App\Repositories\Ticket;

use App\Queries\Ticket\TicketQuery;
use App\Repositories\Ticket\MarkRepository;
use App\Commands\Ticket\MarkUpdateCommand;
use App\Commands\Ticket\MarkCreateCommand;
use App\Handlers\Ticket\MarkHandler;
use Illuminate\Support\Str;
use App\Commands\TicketUpdateCommand;
use App\Commands\Ticket\ResponseUpdateCommand;
use App\Handlers\Ticket\TicketHandler;
use App\Handlers\Ticket\ResponseHandler;
use App\Handlers\Ticket\ticketStateHandler;
use App\Repositories\Ticket\UserRepository;
use App\Repositories\Ticket\ResponseRepository;
use App\Repositories\Ticket\ticketStateRepository;
use App\Repositories\Ticket\StateRepository;
use App\Repositories\Ticket\TakeOverRepository;
use App\Commands\Ticket\ticketStateUpdateCommand;

class TicketRepository
{
    
    private $TicketQuery;
    private $MarkRepository;
    public $Intermediary;
    private $TicketUpdateCommand;
    private $ResponseUpdateCommand;
    private $TicketHandler;
    private $ResponseHandler;
    private $UserRepository;
    private $ResponseRepository;
    private $ticketStateRepository;
    private $MarkUpdateCommand;
    private $MarkCreateCommand;
    private $MarkHandler;
    private $TakeOverRepository;
    private $StateRepository;
    private $ticketStateUpdateCommand;
    private $ticketStateHandler;
 
    public function __construct(TicketQuery $TicketQuery, MarkRepository $MarkRepository, TicketUpdateCommand $TicketUpdateCommand,TicketHandler $TicketHandler , UserRepository $UserRepository, ResponseRepository $ResponseRepository , ResponseUpdateCommand $ResponseUpdateCommand , ResponseHandler $ResponseHandler , ticketStateRepository  $ticketStateRepository , MarkUpdateCommand $MarkUpdateCommand , MarkCreateCommand $MarkCreateCommand , MarkHandler $MarkHandler , TakeOverRepository $TakeOverRepository , StateRepository $StateRepository , ticketStateUpdateCommand $ticketStateUpdateCommand , ticketStateHandler $ticketStateHandler)
    {
        $this->TicketQuery = $TicketQuery;
        $this->MarkRepository = $MarkRepository;
        $this->TicketUpdateCommand = $TicketUpdateCommand;
        $this->TicketHandler = $TicketHandler;
        $this->UserRepository = $UserRepository;
        $this->ResponseRepository = $ResponseRepository;
        $this->ResponseUpdateCommand = $ResponseUpdateCommand;
        $this->ResponseHandler = $ResponseHandler;
        $this->ticketStateRepository =  $ticketStateRepository;
        $this->MarkUpdateCommand = $MarkUpdateCommand;
        $this->MarkCreateCommand = $MarkCreateCommand;
        $this->MarkHandler = $MarkHandler;
        $this->TakeOverRepository = $TakeOverRepository;
        $this->StateRepository = $StateRepository;
        $this->ticketStateUpdateCommand = $ticketStateUpdateCommand;
        $this->ticketStateHandler = $ticketStateHandler;
    }

    public function addTicketJson($tid, $json, $state_id, $user_id = null)
	{
		$ResponseCreateCommand = new \App\Commands\Ticket\ResponseCreateCommand();
		$ResponseCreateCommand->ticket_id = $tid;
		$ResponseCreateCommand->date = date('Y-m-d H:i:s');
		$ResponseCreateCommand->from_user_id = $user_id;
		$ResponseCreateCommand->answer = $json;
		$ResponseCreateCommand->from_state = 7;
		$ResponseCreateCommand->to_state = $state_id;
		$ResponseCreateCommand->rate = 0;
		return \App\Handlers\Ticket\ResponseHandler::create($ResponseCreateCommand);
	}

    public function all()
    {
        return $this->TicketQuery->all();
    }

    public function findById($id)
    {
        return $this->TicketQuery->findById($id);
    }
    
    public function makeNull()
    {
        return $this->TicketQuery->makeNull();
    }
    
    public function getTicket( $tid )
    {
	    if($tid != 0) { // Todo: fix notice
	        $Ticket = $this->findById($tid);
            if(!isset($Ticket)) return null;
            
	        $result = collect($Ticket)->toArray();

    		$UserRepository = app(\App\Repositories\UserRepository::class);
    		$user   = $UserRepository->setNewUserById($Ticket->user_id);
    		$result['name'] = $user->getUserFirstName() . ' ' . $user->getUserLastName();
    		$result['user_mobile'] = $user->getUserMobile();
    		$result['mark'] = $this->MarkRepository->findByUserIdAndTicketId($Ticket->user_id, $tid);
	    } else {
	        $result = $this->makeNull()->toArray();
	    }
		
		return $result;
	}
	
	public function closeTicket( $tid )
	{
	    $ticket = $this->findById($tid);
        $state = $ticket->state;
        
        $TicketUpdateCommand = new \App\Commands\TicketUpdateCommand();
        $TicketUpdateCommand->id = $tid;
        $TicketUpdateCommand->closed = 1;

        \App\Handlers\TicketCommandHandler::ticketClose($TicketUpdateCommand);
        
    	$ticketStateUpdateCommand = hydrate(new \App\Commands\Ticket\ticketStateUpdateCommand(), $state);
    	\App\Handlers\ticketStateCommandHandler::completedStates($ticketStateUpdateCommand);
    	
    	$get_params = [];
    	
    // 	if ($completedStates)
    	    $get_params['Msg'] = 'G_128';
    // 	else 
    // 	    $get_params['Msg'] = 'R_108';
    	
    	return redirect()->away('./?'. http_build_query($get_params))->send();
    }
    
    public function getCustomState( $tid )
    {
	    $ticket = $this->findById($tid);
    	return $ticket->custom_category_states;
    }
    
    public function countTickets($userId, $ticket_status, $q)
    {
        return $this->TicketQuery->countTickets($userId, $ticket_status, $q);
    }
    
    public function getTickets($userId, $offset, $limit, $ticket_status, $q)
    {
        return $this->TicketQuery->getTickets($userId, $offset, $limit, $ticket_status, $q);
    }
    
    public function getAssignTicketsToUserByTicketId($ticket_id, $userId)
    {
        $AssignTicketsToUser = $this->TicketQuery->getAssignTicketsToUserByTicketId($ticket_id);
        
        return $AssignTicketsToUser->where('user_id', $userId);
    }
    
    public function getAllTickets()
    {
        return \DB::table('ti_ticket')
            ->join('ti_category', 'ti_ticket.category_id', '=', 'ti_category.id')
            ->join(\DB::raw('fef_users'), 'ti_ticket.user_id', '=', \DB::raw('fef_users.id'))
            ->join('ti_ticket_state', 'ti_ticket.id', '=', 'ti_ticket_state.ticket_id')
            ->join('ti_state as state_c', 'ti_ticket_state.completed_state_id', '=', 'state_c.id')
            ->join('ti_state as state_n', 'ti_ticket_state.next_state', '=', 'state_n.id')
            ->select('ti_ticket.user_id', 'ti_category.title as category', 'ti_ticket.id', 'ti_category.id AS cid', 'ti_ticket.date as sdate',
                'ti_ticket.tell', 'ti_ticket.title as answer', 'ti_ticket.ticket_priority', 'ti_ticket.closed', 'ti_ticket.course',
                'state_n.title as state', 'state_c.title')
            ->where('deleted', '=', 0)
            ->orderBy('ti_ticket.id', 'DESC')
            ->orderBy('ti_ticket.closed', 'ASC')
            ->get();
    }

    public function countGetMyTicketsAndMyDepartmentTicket($user_id, $department_ids, $ticket_status, $q)
    {
        return $this->TicketQuery->countGetMyTicketsAndMyDepartmentTicket($user_id, $department_ids, $ticket_status, $q);
    }

    public function GetMyTicketsAndMyDepartmentTicket($userId, $department_ids, $offset, $perPage, $ticket_status, $q)
    {
        return $this->TicketQuery->GetMyTicketsAndMyDepartmentTicket($userId, $department_ids, $offset, $perPage, $ticket_status, $q);
    }
    
    public function GetMyTicketsAndMyDepartmentTicketApi($userId, $department_ids, $offset, $perPage, $ticket_status, $q)
    {
        return $this->TicketQuery->GetMyTicketsAndMyDepartmentTicketApi($userId, $department_ids, $offset, $perPage, $ticket_status, $q);
    }
    
    public function searchFaq($q)
    {
        return $this->TicketQuery->searchFaq($q);
    }

    public function countOpenTicket($user_id)
    {
        return $this->TicketQuery->countOpenTicket($user_id);
    }

    public function countReviewingTicket($user_id)
    {
        return $this->TicketQuery->countReviewingTicket($user_id);
    }

    public function getListTickets($user_id)
    {
        return $this->TicketQuery->getListTickets($user_id);
    }
    
    public function changeTicketStatus($tid, $status)
	{
	    
		$this->TicketUpdateCommand->id = $tid;
		$this->TicketUpdateCommand->ticket_status = $status;
        $this->TicketHandler->update($this->TicketUpdateCommand);
        
        return response()->json([
            "code" => 200,
            "message" => "ticket status changed successfully",
        ]);

	}
	
	public function GetUserTitle($user_id)
	{

		$user = $this->UserRepository->findById($user_id);
		$user_title = '';
		if (isset($user)) {
			$user_title = $user->fn . ' ' . $user->ln;
			if (trim($user_title) == '') {
				$user_title = $user->mobile;
			}
		}

		return $user_title;
	}

	public function GetUserMobile($user_id)
	{
		$user = $this->UserRepository->findById($user_id);
		return $user->mobile ?? '';
	}
	
	public function insertTicket($insert_data_arr)
	{
	    return $this->TicketQuery->insert($insert_data_arr);
	}
	
	public function getListOfTickets($user_id , $department_id , $offset , $limit , $ticket_status , $search_query)
	{
	    return $this->TicketQuery->getListOfTickets($user_id , $department_id , $offset , $limit , $ticket_status , $search_query);
	}
	
	public function getTicketApi($tid , $user_id)
    {
	    if($tid != 0) {
	        $Ticket = $this->findById($tid);
            if(!isset($Ticket)) return null;
            
            if($user_id == $Ticket->user_id)
            {
                $result = collect($Ticket)->toArray();
        		$UserRepository = app(\App\Repositories\UserRepository::class);
        		$user   = $UserRepository->setNewUserById($Ticket->user_id);
        		$result['name'] = $user->getUserFirstName() . ' ' . $user->getUserLastName();
        		$result['user_mobile'] = $user->getUserMobile();
        		$result['mark'] = $this->MarkRepository->findByUserIdAndTicketId($Ticket->user_id, $tid);
            }else{
                return response()->json([
        		   'message'  => 'this user can not access to this specific ticket',
        		   'code' => 500,
        		], 500);
            }
	    }
	    
	    $ticket_responses = $this->ResponseRepository->getTicketResponsesApi($tid);
		
		return response()->json([
		   'ticket_info'  => $result,
		   'ticket_responses' => $ticket_responses,
		], 200); 
	}
	
	public function showTicket($validated , $ticket_id)
	{
	    return response()->json([
	        'user_id' => $validated['user_id'],
	        'ticket_id' => $ticket_id,
	    ]);
	}
	
	public function setRateTicket($rate , $ticket_id , $user_id)
	{
	    $ticket_info = $this->getTicket( $ticket_id );
	    $ticket_user_id = $ticket_info['user_id'];
	    
	    if($user_id == $ticket_user_id)
	    {
	        $this->TicketUpdateCommand->id = $ticket_id;
    	    $this->TicketUpdateCommand->rating_level = $rate;
    	    $this->TicketHandler->update($this->TicketUpdateCommand);
    	    
    	    $code = 200;
    	    $message = "ticket rate added successfully";
	    }else{
	        $code = 403;
    	    $message = "just the owner of this ticket can rate it";
	    }
	    
	    return response()->json([
           'code' => $code,
           'message' => $message,
        ],$code);
	}
	
	public function setRateResponse($rate , $response_id , $user_id)
	{
	    
	    $response_info = $this->ResponseRepository->findById($response_id);
	    
	    if($user_id == $response_info['from_user_id'])
	    {
	        $this->ResponseUpdateCommand->id = $response_id;
    	    $this->ResponseUpdateCommand->rate = $rate;
    	    $this->ResponseHandler->update($this->ResponseUpdateCommand);
    	    
    	    $code = 200;
    	    $message = 'response rate added successfully';
	    }else{
	        $code = 403;
    	    $message = 'just the owner of this response can rate it';
	    }
	    
	    return response()->json([
            'code' => $code,
            'message' => $message,
        ],$code);
	}
    
    public function insertResponse($array_data , $ticket_id)
    {
        $course = 1;
        $date = new \DateTime(null, new \DateTimeZone('Asia/Tehran'));
        $time = $date->format('Y-m-d H:i:s');
        $completed_states = $this->ticketStateRepository->getCompletedStates($ticket_id);
        $completed_states_arr = explode(",", $completed_states);
        $completed = $completed_states_arr[0];
		$next = $completed_states_arr[1] ?? $completed;
		$to_state = $next ?? 0;
		$ticket_info = $this->getTicket( $ticket_id );
        $user_id = $array_data['user_id'];
        $category_id = $ticket_info['category_id'];
        $attachments = $array_data['attachments'] ?? null;
        $ticket_status = $ticket_info['ticket_status'];
		
		if($attachments != null)
    	{
    		foreach ($attachments as $index => $file) {
                $filenames[] = $file->getClientOriginalName();
        	}
    	}
		
		$response_array = array(
            'ticket_id' => $ticket_id,
        	'date' => $time,
        	'to_state' => $to_state,
        	'from_user_id' => $user_id,
        	'answer' => $array_data['answer'],
        	'from_state' => !empty($completed) ? $completed : 0,
        );
		
		if($category_id > 0)
		{
		   //Admin Inserts Response to Ticket
		   
		    if($ticket_status == 'Closed')
            {
                
                $message = 'this Ticket is closed admin can not open closed ticket';
                $code = 400;
                
            }else{
                
                $response_id = $this->ResponseRepository->insertResponse($response_array);
                $this->TicketUpdateCommand->id = $ticket_id;
                $this->TicketUpdateCommand->ticket_status = 'Replied';
                $this->TicketHandler->update($this->TicketUpdateCommand);
                $message = 'new response added to ticket successfully by admin';
                $code = 201;
                
            }
		   
		}else{
		   //User Inserts Response to Ticket
		   
		    if($ticket_status == 'Closed')
            {
                
                $response_id = $this->ResponseRepository->insertResponse($response_array);
                $this->TicketUpdateCommand->id = $ticket_id;
                $this->TicketUpdateCommand->ticket_status = 'Pending Review';
                $this->TicketUpdateCommand->closed = 0;
                $this->TicketHandler->update($this->TicketUpdateCommand);
                $message = 'ticket opened again and new response added to that successfully';
                $code = 201;
                
            }else{

                $response_id = $this->ResponseRepository->insertResponse($response_array);
                $message = 'new response added to ticket successfully by user';
                $code = 201;
                
            }
		}
		
		return response()->json([
		    'response_id' => $response_id,
		    'message' => $message,
		    'code' => $code,
		], $code);
    }
    
    public function changeToUserVisited($ticket_id)
    {
        $ticket_info = $this->getTicket($ticket_id);
        $user_visited = $ticket_info['user_visited'];
        
        if($user_visited == 0)
        {
            $this->TicketUpdateCommand->id = $ticket_id;
            $this->TicketUpdateCommand->user_visited = 1;
            $this->TicketHandler->update($this->TicketUpdateCommand);
            
            $code = 200;
            $message = "user visited this ticket successfully";
        }else{
            $code = 400;
            $message = "user has been visited this ticket before";
        }
        
        return response()->json([
            'code' => $code,
            'message' => $message,
        ]);
        
    }
    
    public function takeOverTicket($ticket_id , $user_id)
    {
        $accessibleRolesArray = ['ticket_administrator','ticket_management','ticket_fanni','ticket_pakhsh','ticket_classes'];
        $UserRepository = app(\App\Repositories\UserRepository::class);
        $checkUserCapabilities = $UserRepository->checkUserHasAccessToApi($accessibleRolesArray , false , $user_id);
        $ticket_info = $this->findById($ticket_id);
        
        if($ticket_info->ticket_status == 'Reviewing')
        {
            if($checkUserCapabilities)
            {
                $TakeOver_info = $this->TakeOverRepository->findByTicketId($ticket_id);
            }
            
            return response()->json([
                'message' => 'ticket has been taken over by admin',
                'TakeOver_info' => $TakeOver_info,
                'code' => 500,
            ],500);
        }
        
        if($checkUserCapabilities)
        {
            
            $this->changeTicketStatus($ticket_id ,$status = 'Reviewing');
            
            $insert_data_array = [
                'ticket_id' => $ticket_id,
                'user_id' => $user_id,
            ];
            
            $TakeOver_id = $this->TakeOverRepository->insertTakeOver($insert_data_array);
            
            return response()->json([
                'message' => 'this user ('.$user_id.') accepted this ticket ('.$ticket_id.')',
                'TakeOver_id' => $TakeOver_id,
                'code' => 200,
            ],200);

        }else{
            return response()->json([
                'message' => 'you are not allowed to take this ticket over',
                'code' => 403,
            ],403);
        }
    }
    
    public function markTicket($ticket_id , $user_id)
    {
        $is_marked_ticket = $this->MarkRepository->findByUserIdAndTicketId($user_id , $ticket_id);
        
        if (isset($is_marked_ticket)) {
            
            $this->MarkUpdateCommand->user_id = $user_id;
            $this->MarkUpdateCommand->ticket_id = $ticket_id;
            $this->MarkHandler->delete($this->MarkUpdateCommand);
            
            $message = 'mark removed successfully';
            $code = 200;
            
        }else{
            
            $this->MarkCreateCommand->user_id = $user_id;
            $this->MarkCreateCommand->ticket_id = $ticket_id;
            $this->MarkHandler->create($this->MarkCreateCommand);
            
            $message = 'mark added successfully';
            $code = 200;
            
        }
        
        return response()->json([
            'message' => $message,
            'code' => $code,
        ], $code);
    }
    
    public function addTicketComment($validated , $ticket_id)
    {
        $user_id = $validated['user_id'];
        $comment = $validated['comment'];
        
        $this->TicketUpdateCommand->id = $ticket_id;
        $this->TicketUpdateCommand->comment = $comment;
        $this->TicketUpdateCommand->last_user_comment = $user_id;
        $this->TicketHandler->update($this->TicketUpdateCommand);

        $this->changeTicketStatus($ticket_id, 'Pending Review');
    }
    
    public function changeTicketDepartment($validated , $ticket_id)
    {
        
        $accessibleRolesArray = ['ticket_administrator','ticket_management','ticket_fanni','ticket_pakhsh','ticket_classes'];
        $UserRepository = app(\App\Repositories\UserRepository::class);
        $checkUserCapabilities = $UserRepository->checkUserHasAccessToApi($accessibleRolesArray , false , $validated['user_id']);
        
        if(!$checkUserCapabilities)
        {
            return response()->json([
                'message' => 'this user can not change the department of ticket',
                'code' => 500,
            ], 500);
        }
        
        $department_id = $validated['department_id'];
        $state_info = $this->StateRepository->findByDepartmentId($department_id);
        $state_id = $state_info->id;
        $ticketState_info = $this->ticketStateRepository->findByTicketId($ticket_id);
        $ticketState_id = $ticketState_info->id;
        
        $this->ticketStateUpdateCommand->id = $ticketState_id;
        $this->ticketStateUpdateCommand->ticket_id = $ticket_id;
        $this->ticketStateUpdateCommand->completed_state_id = $state_id;


        if ($ticketState_info->completed_states != $ticketState_info->completed_state_id) 
        {
			$this->ticketStateUpdateCommand->completed_states = $ticketState_info->completed_states . ',' . $ticketState_info->completed_state_id;
		}
        
        $this->ticketStateHandler->update($this->ticketStateUpdateCommand);
        $js = json_encode(['type' => 'changeDepartment', 'department_id' => $department_id]);
		$responseJson = $this->addTicketJson($ticket_id, $js, $state_id);
		$this->changeTicketStatus($ticket_id, 'Pending Review');
        
        return response()->json([
            'message' => 'this ticket has been forwarded to an other department successfully',
            'code' => 200,
        ], 200);
    }
    
    public function GetUsersIsForward($validated)
    {
        $accessibleRolesArray = ['ticket_administrator','ticket_management','ticket_fanni','ticket_pakhsh','ticket_classes'];
        $UserRepository = app(\App\Repositories\UserRepository::class);
        $checkUserCapabilities = $UserRepository->checkUserHasAccessToApi($accessibleRolesArray , false , $validated['user_id']);
        
        if(!$checkUserCapabilities)
        {
            return response()->json([
                'message' => 'this user can not access to this data',
                'code' => 403,
            ], 403);
        }
        
        $user_info_arr = [];
        $users_info = $this->UserRepository->getUsersIsForward();
        foreach($users_info as $user_info)
        {
            $first_name = $user_info->first_name;
            $last_name = $user_info->last_name;
            $user_id = $user_info->ID;
            $mobile = $user_info->mobile;
            
            if(!empty($mobile))
            {
                $user_info_arr[] = [
                    'user_id' => $user_id,
                    'first_name' => $first_name,
                    'last_name' => $last_name,
                    'mobile' => $mobile,
                ]; 
            }
        }
        
        return $user_info_arr;
    }
    
    public function forwardTicketToUser($validated , $ticket_id)
    {
        $accessibleRolesArray = ['ticket_administrator','ticket_management','ticket_fanni','ticket_pakhsh','ticket_classes'];
        $UserRepository = app(\App\Repositories\UserRepository::class);
        $checkUserCapabilities = $UserRepository->checkUserHasAccessToApi($accessibleRolesArray , false , $validated['user_id']);
        
        if(!$checkUserCapabilities)
        {
            return response()->json([
                'message' => 'this user can not forward ticket to an other user',
                'code' => 500,
            ], 500);
        }
        
        $this->TicketUpdateCommand->id = $ticket_id;
        $this->TicketUpdateCommand->to_user_id = $validated['forward_user_id'];
        $this->TicketHandler->update($this->TicketUpdateCommand);
        //$state_id = $this->ticketStateRepository->findByTicketId($ticket_id, false)->completed_state_id;
        
        return response()->json([
            'message' => 'this ticket forwarded successfully',
            'code' => 200,
        ], 200);
    }
    
    public function ticketList($validated)
    {
        $user_id = $validated['user_id'];
        $page = $validated['page'];
        $ticket_status = $validated['ticket_status'] ?? null;
        $department = $validated['department'] ?? null;
        $search_query = $validated['search_query'] ?? null;
        
        $UserRepository = app(\App\Repositories\UserRepository::class);
        $user_department_ids = $UserRepository->checkUserCapabilities($user_id);
        
        
        
        if($user_department_ids)
        {
            //admin
            foreach($user_department_ids as $user_department_id)
            {
                if($user_department_id == $department)
                {
                    $user_department_ids[] = (int)$department;
                    $counts = array_count_values($user_department_ids);
                    $duplicates = array_filter($counts, function($count) {
                        return $count > 1;
                    });
                    $user_department_ids = array_keys($duplicates);
                }
            }
            
            return $tickets = $this->TicketQuery->getTicketByDepartmentId($user_department_ids , $page , $search_query , $ticket_status);

        }else{
            //user
            return $this->TicketQuery->getTicketByUserId($user_id , $page , $search_query , $ticket_status);
        }

    }
    
}