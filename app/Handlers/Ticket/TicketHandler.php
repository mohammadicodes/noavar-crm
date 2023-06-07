<?php

namespace App\Handlers\Ticket;
use App\Models\Ticket;
use App\Commands\TicketCreateCommand;
use App\Commands\TicketUpdateCommand;
use App\Commands\TicketDeleteCommand;

Class TicketHandler
{


    public static function create(TicketCreateCommand $command) {
        $Ticket = new Ticket();
        $Ticket->fill(arrayWithoutNull((array) $command));
        return $Ticket->save();
    }
    
    public static function update(TicketUpdateCommand $command) {
		$Ticket = Ticket::find($command->id);
        $Ticket->fill(arrayWithoutNull((array) $command));
        return $Ticket->save();
	}
	
	public static function delete(TicketDeleteCommand $command) {
        return Ticket::destroy($command->id);
    }
}