<?php

namespace App\Handlers\Ticket;
use App\Models\Ticket\Response;
use App\Commands\Ticket\ResponseCommand;

Class ResponseHandler
{


    public static function create(ResponseCommand $command) {
        $Response = new Response();
        $Response->fill(arrayWithoutNull((array) $command));
        return $Response->save();
    }
    
    public static function update(ResponseCommand $command) {
		$Response = Response::find($command->id);
        $Response->fill(arrayWithoutNull((array) $command));
        return $Response->save();
	}
	
	public static function delete(ResponseCommand $command) {
        return Response::destroy($command->id);
    }
}