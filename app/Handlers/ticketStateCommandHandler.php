<?php
namespace App\Handlers;

use App\Commands\Ticket\ticketStateCreateCommand;
use App\Commands\Ticket\ticketStateUpdateCommand;
use App\Commands\Ticket\ticketStateDeleteCommand;
use App\Models\Ticket\ticketState;

class ticketStateCommandHandler {
    
    public static function completedStates(ticketStateUpdateCommand $command) {
        if($command->next_state != 0) {
            $ticketState = ticketState::find($command->id);
            $ticketState->completed_state_id = $command->next_state;
            $ticketState->next_state = "0";
            $ticketState->completed_states = $command->completed_states . ',' . $command->next_state;
            return $ticketState->save();
        }
        return false;
    }
    
    public static function closeTicketsOlderThanDate($date) {
        return ticketState::join('ti_ticket', 'ti_ticket.id', '=', 'ti_ticket_state.ticket_id')
            ->where('ti_ticket_state.next_state', '=', 6)
            ->whereRaw("DATEDIFF('{$date}', ti_ticket_state.date) > 1")
            ->update(['ti_ticket.closed' => 1]);
    }
}