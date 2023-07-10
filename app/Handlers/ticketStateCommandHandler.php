<?php
namespace App\Handlers;

use App\Commands\Ticket\ticketStateCreateCommand;
use App\Commands\Ticket\ticketStateUpdateCommand;
use App\Commands\Ticket\ticketStateDeleteCommand;
use App\Models\Ticket\ticketState;

class ticketStateCommandHandler
{

    public static function completedStates(ticketStateUpdateCommand $command)
    {
        if ($command->next_state != 0) {
            $ticketState = ticketState::find($command->id);
            $ticketState->completed_state_id = $command->next_state;
            $ticketState->next_state = "0";
            $ticketState->completed_states = $command->completed_states . ',' . $command->next_state;
            return $ticketState->save();
        }
        return false;
    }
    
}