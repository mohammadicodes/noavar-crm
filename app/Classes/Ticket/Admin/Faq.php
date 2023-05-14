<?php

namespace Ticket\Admin;

use App\Commands\Ticket\FaqCreateCommand;
use App\Commands\Ticket\FaqUpdateCommand;
use App\Commands\Ticket\FaqDeleteCommand;

class Faq extends \Ticket\Admin {
    
    private $handler = '\App\Handlers\Ticket\FaqCommandHandler';
    
    public function create(array $params) {
        $FaqCreateCommand = hydrate(new FaqCreateCommand(), $params);
        
        $this->result = $this->handler::create($FaqCreateCommand);
        
        $this->reaction('G_127', 'R_108');
    }
    
    public function update(array $params) {
        $FaqUpdateCommand = hydrate(new FaqUpdateCommand(), $params);
        
        $this->result = $this->handler::update($FaqUpdateCommand);
        
        $this->reaction('G_128', 'Y_109');
    }
    
    public function delete(array $params) {
        $CategoryDeleteCommand = hydrate(new FaqDeleteCommand(), $params);
        
        $this->result = $this->handler::delete($CategoryDeleteCommand);
        
        $this->reaction('G_136', 'Y_109');
    }
    
}