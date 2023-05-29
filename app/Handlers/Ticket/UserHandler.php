<?php

namespace App\Handlers\Ticket;
use App\Models\Ticket\User;
use App\Commands\Ticket\UserCommand;

Class UserHandler
{


    public static function create(UserCommand $command) {
        $User = new User();
        $User->fill(arrayWithoutNull((array) $command));
        return $User->save();
    }
    
    public static function update(UserCommand $command) {
		$User = User::find($command->id);
        $User->fill(arrayWithoutNull((array) $command));
        return $User->save();
	}
	
	public static function delete(UserCommand $command) {
        return User::destroy($command->id);
    }
}