<?php

namespace App\Handlers\Ticket;
use App\Models\Ticket\Forward;
use App\Commands\Ticket\ForwardCreateCommand;
use App\Commands\Ticket\ForwardUpdateCommand;
use App\Commands\Ticket\ForwardDeleteCommand;

Class ForwardHandler
{
    public static function create(ForwardCreateCommand $command) {
        $Forward = new Forward();
        $Forward->fill(arrayWithoutNull((array) $command));
        return $Forward->save();
    }
    
    public static function update(ForwardUpdateCommand $command) {
		$Forward = Forward::find($command->id);
        $Forward->fill(arrayWithoutNull((array) $command));
        return $Forward->save();
	}
	
	public static function delete(ForwardDeleteCommand $command) {
        return Forward::destroy($command->id);
    }
}