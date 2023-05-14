<?php

namespace Ticket\Admin;

use App\Commands\Ticket\CategoryCreateCommand;
use App\Commands\Ticket\CategoryUpdateCommand;
use App\Commands\Ticket\CategoryDeleteCommand;

class Category extends \Ticket\Admin {
    
    private $handler = '\App\Handlers\Ticket\CategoryCommandHandler';
    
    public function insert(array $params) {
        $CategoryCreateCommand = hydrate(new CategoryCreateCommand(), $params);
        
        $this->result = $this->handler::create($CategoryCreateCommand);
        
        $this->reaction('G_127', 'R_108');
    }
    
    public function update(array $params) {
        $CategoryUpdateCommand = hydrate(new CategoryUpdateCommand(), $params);
        
        $this->result = $this->handler::update($CategoryUpdateCommand);
        
        $this->reaction('G_128', 'Y_109');
    }
    
    public function delete(array $params) {
        $CategoryDeleteCommand = hydrate(new CategoryDeleteCommand(), $params);
        
        $this->result = $this->handler::delete($CategoryDeleteCommand);
        
        $this->reaction('G_137', 'Y_109');
    }
    
}