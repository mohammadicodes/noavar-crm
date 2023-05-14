<?php

namespace Ticket\Admin;

use App\Commands\UserCreateCommand;
use App\Commands\UserUpdateCommand;
use App\Commands\UserDeleteCommand;

class User extends \Ticket\Admin {
    
    private $handler = '\App\Handlers\UserCommandHandler';
    
    public function create(array $params) {
        $UserCreateCommand = hydrate(new UserCreateCommand(), $params);
        
        $this->result = $this->handler::create($UserCreateCommand);
        
        $this->reaction('G_127', 'R_108');
    }
    
    public function update(array $params) {
        $UserUpdateCommand = hydrate(new UserUpdateCommand(), $params);
        
        $this->result = $this->handler::update($UserUpdateCommand);
        
        $this->reaction('G_128', 'Y_109');
    }
    
    public function delete(array $params) {
        $CategoryDeleteCommand = hydrate(new UserDeleteCommand(), $params);
        
        $this->result = $this->handler::delete($CategoryDeleteCommand);
        
        $this->reaction('G_136', 'Y_109');
    }
    
}