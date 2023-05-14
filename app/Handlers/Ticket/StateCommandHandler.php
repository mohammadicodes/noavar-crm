<?php
namespace App\Handlers\Ticket;

use App\Commands\Ticket\StateCreateCommand;
use App\Commands\Ticket\StateUpdateCommand;
use App\Commands\Ticket\StateDeleteCommand;
use App\Models\Ticket\State;

class StateCommandHandler {
    
    public static function create(StateCreateCommand $command) {
        $State = new State();
        $State->fill((array) $command);
        return $State->save();
    }
    
    public static function update(StateUpdateCommand $command) {
		$State = State::find($command->id);
        $State->fill((array) $command);
        return $State->save();
	}
	
	public static function delete(StateDeleteCommand $command) {
        return State::destroy($command->id);
    }
}