<?php
namespace App\Handlers;

use App\Commands\TicketCreateCommand;
use App\Commands\TicketUpdateCommand;
use App\Commands\TicketDeleteCommand;
use App\Commands\Ticket\ResponseCreateCommand;
use App\Models\Ticket;
use App\Models\Ticket\Response;

class TicketCommandHandler {

    public static function ticketDeleteCommand(TicketDeleteCommand $command) {
        return Ticket::find($command->id)->delete();
    }
    
    public static function ticketClose(TicketUpdateCommand $command) {
        $ticket = Ticket::find($command->id);
        $ticket->closed = 1;
        return $ticket->save();
    }
    
    public static function updateTicketVisited( TicketUpdateCommand $command, $isVisited = true ) {
		$ticket = Ticket::find($command->id);
        $ticket->user_visited = (int) $isVisited;
        return $ticket->save();
	}
	
	public static function create(TicketCreateCommand $command) {
		$command = (array) $command;
		$ticket = new Ticket();
        $ticket->fill($command);
        $ticket->save();
        return $ticket->id;
	}

    public static function closeTicketsOlderThanDate($date)
    {
        return Ticket::whereRaw("DATEDIFF('{$date}', `updated_at`) > 1")
            ->where('ticket_status', 'Replied')
            ->update(['ticket_status' => 'Closed']);
    }
}