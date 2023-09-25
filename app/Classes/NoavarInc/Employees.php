<?php
namespace NoavarInc;

class Employees {
    
    public $DB;
    public $AllEmployees;
    
    public function __construct(){
        $this->DB = new \Ticket\Database();
        
        $AllEmployees = $this->getAllEmployees();
    }
    
    public function __get($property) {
        if (property_exists($this, $property)) {
            return $this->$property;
        }
        
        return null;
    }
    
    public function __set($property, $value) {
            $this->$property = $value;
        return $this;
    }
    
    public function getAllEmployees(){
        
        if( is_array($this->AllEmployees) ){
            return $this->AllEmployees;
        }
        
        $query = "
            SELECT 
                um.user_id,
                um.meta_value as `capabilities`,
                u.user_nicename,
                SUBSTRING(u.user_login,-11,11) AS phone_number,
                um2.meta_value as `first_name`,
                um3.meta_value as `last_name`,
                um4.meta_value as `wpseo_title`
            
            FROM 
                `fef_usermeta` um
            
            left join fef_users u
                on u.id = um.user_id
            
            left join fef_usermeta um2
                on um2.user_id = um.user_id
                and um2.meta_key = 'first_name'
            
            left join fef_usermeta um3
                on um3.user_id = um.user_id
                and um3.meta_key = 'last_name'
            
            left join fef_usermeta um4
                on um4.user_id = um.user_id
                and um4.meta_key = 'wpseo_title'
            
            where
                um.`meta_key` LIKE 'fef_capabilities' 
                AND 
                (
                    (
                        um.`meta_value` NOT LIKE '%subscriber%' 
                        AND 
                        um.`meta_value` NOT LIKE '%customer%'
                    )
                    or
                    (
                    	um.`meta_value` LIKE '%noavar%' 
                    )
                )
            
            GROUP by um.user_id;
        ";
        
        $rows = $this->DB->query($query)->fetchAll();
        
        return $rows;
        
    }
    
    public function clearAllLimitForUser($user_id){
        $query = "delete from `admins_limits` where user_id='$user_id' ";
        $delete = $this->DB->query($query);
        return $delete;
    }
    
    public function checkIsUserInEmployeesByPhone($phone) {
        $AllEmployees = $this->getAllEmployees();
        $AllEmployeesString = print_r($AllEmployees, true);
        
        if( stristr($AllEmployeesString, $phone) !== false ) {
            return true;
            // $isUserInEmployees = true;
        // } else {
            // $isUserInEmployees = false;
        }
        return false;
        // return $isUserInEmployees;
    }
    
    public function getEmployeesHavingThisRole($role){
        
        $employees = $this->getAllEmployees();
        
        foreach ($employees as $key => $emplyee) {
            $capabilities = $emplyee["capabilities"];
            $capabilities = str_replace('33','',$capabilities);
            // echo $capabilities;exit;
            
            if( stristr($capabilities, '"'. $role .'"') === false ){
                unset($employees[$key]);
            }
            
        }
        
        return $employees;
    }

}