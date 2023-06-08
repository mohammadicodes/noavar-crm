<?php
namespace App\Repositories\Ticket;

use App\Queries\Ticket\StateQuery;
use Illuminate\Support\Str;

class StateRepository
{
    
    private $StateQuery;

    public function __construct(StateQuery $StateQuery)
    {
        $this->StateQuery = $StateQuery;
    }

    public function all()
    {
        return $this->StateQuery->all();
    }

    public function findById($id)
    {
        return $this->StateQuery->findById($id);
    }
    
    public function getStateTitle( $id ) {
		$ticketState = $this->findById($id);
		return $ticketState->title ?? '';
	}
    
    public function getStateDepartment( $state_id ) {
        $ticketState = $this->findById($state_id);
		return $ticketState->department_id ?? '';
	}
	
	public function getStateIdByUserId($user_id) {
        $state = $this->StateQuery->getStateIdByUserId($user_id);
        return $state;
    }
    
    public function getStateAndDepartmentByStateId($id) {
        $state = $this->StateQuery->getStateAndDepartmentByStateId($id);
        return $state;
    }
    
    public function findByDepartmentId($DepartmentId){
        return $this->StateQuery->findByDepartmentId($DepartmentId);
    }

    public function getStateByDepartments(){
        return $this->StateQuery->getStateByDepartments();
    }

    public function getDescriptionState($sid)
    {
        return $this->StateQuery->getDescriptionState($sid);
    }
}