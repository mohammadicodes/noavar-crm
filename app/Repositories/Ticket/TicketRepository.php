<?php
namespace App\Repositories\Ticket;

use App\Queries\Ticket\TicketQuery;
use App\Repositories\Ticket\MarkRepository;
use Illuminate\Support\Str;

class TicketRepository
{
    
    private $TicketQuery;
    private $MarkRepository;
    public $Intermediary;

    public function __construct(TicketQuery $TicketQuery, MarkRepository $MarkRepository)
    {
        $this->TicketQuery = $TicketQuery;
        $this->MarkRepository = $MarkRepository;
    }

    public function all()
    {
        return $this->TicketQuery->all();
    }

    public function findById($id)
    {
        return $this->TicketQuery->findById($id);
    }
    
    public function makeNull(){
        return $this->TicketQuery->makeNull();
    }
    
    public function getTicket( $tid ) {
	    if($tid != 0) { // Todo: fix notice
	        $Ticket = $this->findById($tid);
            if(!isset($Ticket)) return null;
            
	        $result = collect($Ticket)->toArray();

    		$UserRepository = app(\App\Repositories\UserRepository::class);
    		$user   = $UserRepository->setNewUserById($Ticket->user_id);
    		$result['name'] = $user->getUserFirstName() . ' ' . $user->getUserLastName();
    		$result['user_mobile'] = $user->getUserMobile();
    		$result['mark'] = $this->MarkRepository->findByUserIdAndTicketId($_SESSION['UID'], $tid);
	    } else {
	        $result = $this->makeNull()->toArray();
	    }
		
		return $result;
	}
	
	public function closeTicket( $tid ) {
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
    
    public function getCustomState( $tid ) {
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
    
    public function getAllTickets(){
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

    public function countGetMyTicketsAndMyDepartmentTicket($user_id, $department_ids, $ticket_status, $q) {
        return $this->TicketQuery->countGetMyTicketsAndMyDepartmentTicket($user_id, $department_ids, $ticket_status, $q);
    }

    public function GetMyTicketsAndMyDepartmentTicket($userId, $department_ids, $offset, $perPage, $ticket_status, $q) {
        return $this->TicketQuery->GetMyTicketsAndMyDepartmentTicket($userId, $department_ids, $offset, $perPage, $ticket_status, $q);
    }

    public function countOpenTicket($user_id) {
        return $this->TicketQuery->countOpenTicket($user_id);
    }

    public function countReviewingTicket($user_id) {
        return $this->TicketQuery->countReviewingTicket($user_id);
    }

    public function getListTickets($user_id) {
        return $this->TicketQuery->getListTickets($user_id);
    }
    
}