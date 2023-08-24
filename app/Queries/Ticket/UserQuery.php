<?php
namespace App\Queries\Ticket;

use App\Models\Ticket\User;
use App\UserMeta;
use App\Models\Ticket\Department;

class UserQuery
{
    public function all()
    {
        return User::all();
    }

    public function findById($id)
    {
        return User::find($id);
    }
    
    public function findByMobileNumber($mobile)
    {
        return User::where('user_login', 'Like', "user_phone_$mobile")->first();
    }
    
    public function searchUsersByKeyword($keyword, $limit) {
        $user_ids = UserMeta::where('first_name', 'like', '%' . $keyword . '%')
                ->orWhere('last_name', 'like', '%' . $keyword . '%')
                ->limit($limit)
                ->get()->pluck('user_id')->toArray();
                
        return User::where('user_login', 'like', '%' . $keyword . '%')
        ->orWhereIn('ID', $user_ids)
        ->limit($limit)
        ->get();
    }
    
    public function checkUserDepartment($id, $department_id) {
	    $user = $this->findById($id);
	    if(in_array($department_id, $user->department_id)) return true;
	    return false;
	}
	
	public function getUsers($start, $limit) {
        return User::whereExists(function ($query) {
                $query->select(\DB::raw(1))
                      ->from(\DB::raw('ti_ticket'))
                      ->whereRaw('fef_users.ID = ti_ticket.user_id');
            })
            ->orderBy('users.id')
            ->skip($start)
            ->take($limit)
            ->get();
    }
    
    public function countUsers() {
        return User::select('*', \DB::raw('count(*) as total'))
        ->whereExists(function ($query) {
                $query->select(\DB::raw(1))
                      ->from(\DB::raw('ti_ticket'))
                      ->whereRaw('fef_users.ID = ti_ticket.user_id');
            })
        ->first()->total;
    }

    public function getUsersWithCursor()
    {
        return User::cursor();
    }

    public function getUsersNotNormalUser()
    {
        return User::whereHas('userMeta', function ($query) {
            $query->where('meta_key', 'LIKE', env('Prefix').'capabilities');
            $query->where('meta_value', 'REGEXP', 'noavar|administrator|teacher|moallef|ticket_forward');
        })->get();
    }

    public function getUsersByCapabilities($cap)
    {
        return User::whereHas('userMeta', function ($query) use($cap) {
            $query->where('meta_key', env('Prefix') . 'capabilities')->where('meta_value', 'Like', '%' . $cap . '%');
        })->get();
    }

}