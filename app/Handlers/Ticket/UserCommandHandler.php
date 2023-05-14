<?php
namespace App\Handlers\Ticket;

use App\Commands\Ticket\UserCreateCommand;
use App\Commands\Ticket\UserUpdateCommand;
use App\Commands\Ticket\UserDeleteCommand;
use App\Models\Ticket\User;

class UserCommandHandler {
    
    public static function create(UserCreateCommand $command) {
        $User = new User();
        $User->fill((array) $command);
        return $User->save();
    }
    
    public static function update(UserUpdateCommand $command) {
		$User = User::find($command->id);
        $User->fill((array) $command);
        return $User->save();
	}
	
	public static function delete(UserDeleteCommand $command) {
        return User::destroy($command->id);
    }
}