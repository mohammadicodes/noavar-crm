<?php

namespace App\Handlers\Ticket;
use App\Models\Ticket\AssignTicketsToUser;
use App\Commands\Ticket\AssignTicketsToUserCommand;

Class AssignTicketsToUserHandler
{


    public static function create(AssignTicketsToUserCommand $command) {
        $AssignTicketsToUser = new AssignTicketsToUser();
        $AssignTicketsToUser->fill(arrayWithoutNull((array) $command));
        return $AssignTicketsToUser->save();
    }
    
    public static function update(AssignTicketsToUserCommand $command) {
		$AssignTicketsToUser = AssignTicketsToUser::find($command->id);
        $AssignTicketsToUser->fill(arrayWithoutNull((array) $command));
        return $AssignTicketsToUser->save();
	}
	
	public static function delete(AssignTicketsToUserCommand $command) {
        return AssignTicketsToUser::destroy($command->id);
    }
}