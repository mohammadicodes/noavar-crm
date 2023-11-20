<?php
namespace App\Repositories\Ticket;

use App\Queries\Ticket\UserQuery;
use App\Queries\Ticket\DepartmentQuery;
use Illuminate\Support\Str;


class UserRepository
{

    private $UserQuery;

    public function __construct(UserQuery $UserQuery)
    {
        $this->UserQuery = $UserQuery;
    }

    public function all()
    {
        return $this->UserQuery->all();
    }

    public function findById($id)
    {
        return $this->UserQuery->findById($id);
    }

    public function findByMobileNumber($mobile)
    {
        return $this->UserQuery->findByMobileNumber($mobile);
    }

    public function getUserModel($id)
    {
        $user = $this->findById($id);

        $result = [];
        $result['User_ID'] = $user->id;
        $result['FN'] = $user->fn;
        $result['LN'] = $user->ln;
        $result['UID'] = $user->id;
        $result['Email'] = $user->email;
        $result['Mobile'] = $user->mobile;
        $result['Active'] = $user->active;
        $result['Project'] = 'Ticket';
        $result['Type'] = $user->type_id;
        $result['Department'] = $user->department_id;

        $DepartmentQuery = new DepartmentQuery();
        $result['DepartmentTitle'] = $DepartmentQuery->getTitleById($user->department_id);
        return $result;
    }

    public function searchUsersByKeyword($keyword, $limit = 30)
    {
        return $this->UserQuery->searchUsersByKeyword($keyword, $limit);
    }

    public function checkUserDepartment($id, $department_id)
    {
        return $this->UserQuery->checkUserDepartment($id, $department_id);
    }

    public function getUsers($start, $limit)
    {
        return $this->UserQuery->getUsers($start, $limit);
    }

    public function countUsers()
    {
        return $this->UserQuery->countUsers();
    }

    public function getUsersIsForward()
    {
        return $this->UserQuery->getUsersNotNormalUser();
    }

    public function getUsersByCapabilities($cap)
    {
        return $this->UserQuery->getUsersByCapabilities($cap);
    }

    public function registerUserWithPhoneNumber($mobile, $generated_otp_password = '7673', $display_name = null, $fef_capabilities = ["subscriber" => true])
    {
        return $this->UserQuery->registerUserWithPhoneNumber($mobile, $generated_otp_password, $display_name, $fef_capabilities);
    }
    
}