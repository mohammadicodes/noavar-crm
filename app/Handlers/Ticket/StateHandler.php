<?php

namespace App\Handlers\Ticket;
use App\Models\Ticket\State;
use App\Commands\Ticket\StateCommand;

Class StateHandler
{


    public static function create(StateCommand $command) {
        $State = new State();
        $State->fill(arrayWithoutNull((array) $command));
        return $State->save();
    }
    
    public static function update(StateCommand $command) {
		$State = State::find($command->id);
        $State->fill(arrayWithoutNull((array) $command));
        return $State->save();
	}
	
	public static function delete(StateCommand $command) {
        return State::destroy($command->id);
    }
}