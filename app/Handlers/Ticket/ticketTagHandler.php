<?php

namespace App\Handlers\Ticket;
use App\Models\Ticket\ticketTag;
use App\Commands\Ticket\ticketTagCommand;

Class ticketTagHandler
{


    public static function create(ticketTagCommand $command) {
        $ticketTag = new ticketTag();
        $ticketTag->fill(arrayWithoutNull((array) $command));
        return $ticketTag->save();
    }
    
    public static function update(ticketTagCommand $command) {
		$ticketTag = ticketTag::find($command->id);
        $ticketTag->fill(arrayWithoutNull((array) $command));
        return $ticketTag->save();
	}
	
	public static function delete(ticketTagCommand $command) {
        return ticketTag::destroy($command->id);
    }
}