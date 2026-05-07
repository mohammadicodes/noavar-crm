<?php
namespace App\Repositories;

use App\Queries\UserQuery;
use App\Queries\Ticket\DepartmentQuery;
use App\Repositories\Ticket\DepartmentRepository;
use Illuminate\Support\Str;

class UserRepository
{

    private $UserQuery;
    private $DepartmentRepository;
    public $Intermediary;
    public $User;
    public $UserMeta;

    public function __construct(UserQuery $UserQuery , DepartmentRepository $DepartmentRepository)
    {
        $this->UserQuery = $UserQuery;
        $this->Intermediary = \App\Intermediary::getInstance();
        $this->DepartmentRepository = $DepartmentRepository;
    }

    public function all()
    {
        return $this->UserQuery->all();
    }

    public function findById($id)
    {
        return $this->UserQuery->findById($id);
    }

    public function setNewUserById($id)
    {
        $user = $this->findById($id);
        return $this->setNewUser($user);
    }

    public function setNewUser($user)
    {if($user == NULL){
        $user = $this->findById(203806);
        // var_dump($user);exit();
    }
        $this->User = $user;
        $this->UserMeta = $user->meta();

        return $this;
    }

    public function get_capabilities(\App\User $user, $unserialize = true)
    {
        $wp_capabilities = $this->UserQuery->get_capabilities($user);
        if ($wp_capabilities == '')
            return [];
        return $unserialize ? @unserialize($wp_capabilities) : $wp_capabilities;
    }

    public function checkUserHasAccessTo($abilities_input, $redirectIfHasNotAccess = true, $userID = null, $debug = false)
    {
        if (!isset($userID)) {
            if ($redirectIfHasNotAccess && !$this->Intermediary->checkLogin()) {
                return redirect()->away($this->Intermediary->getLoginLink())->send();
            } elseif (!$this->Intermediary->checkLogin())
                return false;

            $userID = $this->Intermediary->UserId;
        }

        $user = $this->findById($userID);
        
        if( isset($_GET['dev']) ){
            var_dump(gettype($user));exit;
        }
        
        $capabilities = array_map(
            function ($item) {
                return removeWordWithSuffix($item, '33');
            },
            array_keys($this->get_capabilities($user, true))
        );

        if (!check_overlap($capabilities, (array) $abilities_input))
            return false;

        return true;
    }

    public function getUserMobile()
    {
        return (string) Str::of($this->User->user_login)->substr(11);
    }

    public function getUserEmail()
    {
        return $this->User->user_email;
    }

    public function getUserFirstName()
    {
        return $this->UserMeta->where('meta_key', 'first_name')->first()->meta_value ?? '';
    }

    public function getUserLastName()
    {
        return $this->UserMeta->where('meta_key', 'last_name')->first()->meta_value ?? '';
    }

    public function getUserStatus()
    {
        return 1; //(boolean) $this->User->user_status;
    }

    public function getUserTitle(){
        return $this->getUserFirstName() . ' ' . $this->getUserLastName();
    }

    public function getFirstTypeIDInUserMeta()
    {
        return $this->UserMeta->where('meta_key', 'type_id')->first()->meta_value ?? 2;
    }

    public function getFirstDepartmanIDInUserMeta()
    {
        return $this->UserMeta->where('meta_key', 'department_id')->first()->meta_value ?? 10;
    }

    public function generateSession($callback = null)
    {
        if (env('APP_ENV') != 'local')
            if (!$this->Intermediary->checkLogin())
                return redirect()->away($this->Intermediary->getLoginLink())->send();

        $userID = env('APP_ENV') != 'local' ? $this->Intermediary->UserId : 18887;

        $user = $this->findById($userID);
        $this->setNewUser($user);

        $UserRepository = app(\App\Repositories\Ticket\UserRepository::class);
        $userModel = $UserRepository->getUserModel($userID);

        if (isset($callback))
            $callback($userModel);

        arrayToSession($userModel);
    }

    public function generateAdminSession()
    {
        $this->generateSession(function (&$model) {
            if ($model['UID'] == 87834) {
                $model['Type'] = 'admin';
                $model['Department'] = 1;
                $model['DepartmentTitle'] = 'دسترسی کامل';
            }

            if ($model['Type'] != 'admin')
                return redirect()->away($this->Intermediary->getHomePageLink())->send();
        });
    }
    
    public function checkUserHasAccessToApi($abilities_input, $redirectIfHasNotAccess , $userID , $debug = false)
    {
        $user = $this->findById($userID);
        $user_capabilities = $this->get_capabilities($user, true);
        $user_capabilities = array_keys($user_capabilities);
        $intersection = array_intersect($abilities_input, $user_capabilities);
        
        if(!empty($intersection))
        {
            return true;
        }else{
            return false;
        }
    }
    
    public function checkUserCapabilities($user_id)
    {
        $user_departements_id = [];
        $accessibleRolesArray = ['ticket_administrator','ticket_management','ticket_fanni','ticket_pakhsh','ticket_classes'];
        $user = $this->findById($user_id);
        $user_capabilities = $this->get_capabilities($user, true);
        $user_capabilities = array_keys($user_capabilities);
        $intersections = array_values(array_intersect($accessibleRolesArray, $user_capabilities));
        $user_departements_info = $this->DepartmentRepository->getIdbyTitle($intersections);
        
        if(!empty($intersections))
        {
            foreach ($user_departements_info as $user_departement_info) {
                $user_departements_id[] = $user_departement_info->id;
            }
        }else{
            $user_departements_id = null;
        }

        return $user_departements_id;
    }
    
}