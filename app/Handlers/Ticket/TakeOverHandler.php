<?php

namespace App\Handlers\Ticket;
use App\Models\Ticket\TakeOver;
use App\Commands\Ticket\TakeOverCommand;

Class TakeOverHandler
{


    public static function create(TakeOverCommand $command) {
        $TakeOver = new TakeOver();
        $TakeOver->fill(arrayWithoutNull((array) $command));
        return $TakeOver->save();
    }
    
    public static function update(TakeOverCommand $command) {
		$TakeOver = TakeOver::find($command->id);
        $TakeOver->fill(arrayWithoutNull((array) $command));
        return $TakeOver->save();
	}
	
	public static function delete(TakeOverCommand $command) {
        return TakeOver::destroy($command->id);
    }
}