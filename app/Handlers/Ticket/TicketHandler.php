<?php

namespace App\Handlers\Ticket;
use App\Models\Ticket\Ticket;
use App\Commands\Ticket\TicketCommand;

Class TicketHandler
{


    public static function create(TicketCommand $command) {
        $Ticket = new Ticket();
        $Ticket->fill(arrayWithoutNull((array) $command));
        return $Ticket->save();
    }
    
    public static function update(TicketCommand $command) {
		$Ticket = Ticket::find($command->id);
        $Ticket->fill(arrayWithoutNull((array) $command));
        return $Ticket->save();
	}
	
	public static function delete(TicketCommand $command) {
        return Ticket::destroy($command->id);
    }
}