<?php

namespace Ticket\Admin;

use App\Commands\Ticket\StateCreateCommand;
use App\Commands\Ticket\StateUpdateCommand;
use App\Commands\Ticket\StateDeleteCommand;

class State extends \Ticket\Admin {
    
    private $handler = '\App\Handlers\Ticket\StateCommandHandler';
    
    public function create(array $params) {
        $StateCreateCommand = hydrate(new StateCreateCommand(), $params);
        
        $this->result = $this->handler::create($StateCreateCommand);
        
        $this->reaction('G_127', 'R_108');
    }
    
    public function update(array $params) {
        $StateUpdateCommand = hydrate(new StateUpdateCommand(), $params);
        
        $this->result = $this->handler::update($StateUpdateCommand);
        
        $this->reaction('G_128', 'Y_109');
    }
    
    public function delete(array $params) {
        $CategoryDeleteCommand = hydrate(new StateDeleteCommand(), $params);
        
        $this->result = $this->handler::delete($CategoryDeleteCommand);
        
        $this->reaction('G_136', 'Y_109');
    }
    
}