<?php

namespace App\Handlers\Ticket;
use App\Models\Ticket\ticketState;
use App\Commands\Ticket\ticketStateCommand;

Class ticketStateHandler
{


    public static function create(ticketStateCommand $command) {
        $ticketState = new ticketState();
        $ticketState->fill(arrayWithoutNull((array) $command));
        return $ticketState->save();
    }
    
    public static function update(ticketStateCommand $command) {
		$ticketState = ticketState::find($command->id);
        $ticketState->fill(arrayWithoutNull((array) $command));
        return $ticketState->save();
	}
	
	public static function delete(ticketStateCommand $command) {
        return ticketState::destroy($command->id);
    }
}