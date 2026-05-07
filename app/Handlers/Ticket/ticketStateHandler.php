<?php

namespace App\Handlers\Ticket;
use App\Models\Ticket\ticketState;
use App\Commands\Ticket\ticketStateCreateCommand;
use App\Commands\Ticket\ticketStateUpdateCommand;
use App\Commands\Ticket\ticketStateDeleteCommand;

class ticketStateHandler
{

    public static function create(ticketStateCreateCommand $command) {
        $ticketState = new ticketState();
        $ticketState->fill(arrayWithoutNull((array) $command));
        return $ticketState->save();
    }
    
    public static function update(ticketStateUpdateCommand $command) {
		$ticketState = ticketState::find($command->id);
        $ticketState->fill(arrayWithoutNull((array) $command));
        return $ticketState->save();
	}
	
	public static function delete(ticketStateDeleteCommand $command) {
        return ticketState::destroy($command->id);
    }
}