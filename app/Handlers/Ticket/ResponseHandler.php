<?php

namespace App\Handlers\Ticket;
use App\Models\Ticket\Response;
use App\Commands\Ticket\ResponseCreateCommand;
use App\Commands\Ticket\ResponseUpdateCommand;
use App\Commands\Ticket\ResponseDeleteCommand;

Class ResponseHandler
{


    public static function create(ResponseCreateCommand $command) {
        $Response = new Response();
        $Response->fill(arrayWithoutNull((array) $command));
        return $Response->save();
    }
    
    public static function update(ResponseUpdateCommand $command) {
		$Response = Response::find($command->id);
        $Response->fill(arrayWithoutNull((array) $command));
        return $Response->save();
	}
	
	public static function delete(ResponseDeleteCommand $command) {
        return Response::destroy($command->id);
    }
}