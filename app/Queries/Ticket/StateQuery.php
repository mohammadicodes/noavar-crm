<?php
namespace App\Queries\Ticket;

use App\Models\Ticket\State;
use App\Models\Ticket\User;

class StateQuery
{
    public function all()
    {
        return State::all();
    }

    public function findById($id)
    {
        return State::find($id);
    }
    
    public function findByDepartmentId($DepartmentId)
    {
        return State::where('department_id', $DepartmentId)->first();
    }
    
    public function getStateIdByUserId($user_id) {
        $UserQuery = app(\App\Queries\Ticket\UserQuery::class);
        $user = $UserQuery->findById($user_id);
        
        return State::select('id')->whereIn('department_id', (array) $user->department_id)
                      ->orderBy('id', 'desc')
                      ->first();
    }
    
    public function getStateAndDepartmentByStateId($id) {
        return State::join('department', 'department.id', '=', 'state.department_id')
                      ->where('state.id', $id)
                      ->first();
    }

    public function getStateByDepartments()
    {
        return State::whereHas('department', function($query){
            $query->ticket();
        })->get();
    }

    public function getDescriptionState($sid)
    {
        return State::where('id', $sid)->first()->description;
    }
}