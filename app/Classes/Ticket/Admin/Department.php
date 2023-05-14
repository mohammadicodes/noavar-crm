<?php

namespace Ticket\Admin;

use App\Commands\Ticket\DepartmentCreateCommand;
use App\Commands\Ticket\DepartmentUpdateCommand;
use App\Commands\Ticket\DepartmentDeleteCommand;

class Department extends \Ticket\Admin {
    
    private $handler = '\App\Handlers\Ticket\DepartmentCommandHandler';
    
    public function create(array $params) {
        $DepartmentCreateCommand = hydrate(new DepartmentCreateCommand(), $params);
        
        $this->result = $this->handler::create($DepartmentCreateCommand);
        
        $this->reaction('G_127', 'R_108');
    }
    
    public function update(array $params) {
        $DepartmentUpdateCommand = hydrate(new DepartmentUpdateCommand(), $params);
        
        $this->result = $this->handler::update($DepartmentUpdateCommand);
        
        $this->reaction('G_128', 'Y_109');
    }
    
    public function delete(array $params) {
        $CategoryDeleteCommand = hydrate(new DepartmentDeleteCommand(), $params);
        
        $this->result = $this->handler::delete($CategoryDeleteCommand);
        
        $this->reaction('G_136', 'Y_109');
    }
    
}