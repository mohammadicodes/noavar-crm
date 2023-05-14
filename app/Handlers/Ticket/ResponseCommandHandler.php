<?php
namespace App\Handlers\Ticket;

use App\Commands\Ticket\ResponseCreateCommand;
use App\Models\Ticket\Response;

class ResponseCommandHandler {
	
	public static function create(ResponseCreateCommand $command) {
		$response = new Response();
        $response->fill((array) $command);
        return $response->save();
	}
}