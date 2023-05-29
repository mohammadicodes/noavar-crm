<?php

namespace App\Handlers\Ticket;
use App\Models\Ticket\Attach;
use App\Commands\Ticket\AttachCommand;

Class AttachHandler
{


    public static function create(AttachCommand $command) {
        $Attach = new Attach();
        $Attach->fill(arrayWithoutNull((array) $command));
        return $Attach->save();
    }
    
    public static function update(AttachCommand $command) {
		$Attach = Attach::find($command->id);
        $Attach->fill(arrayWithoutNull((array) $command));
        return $Attach->save();
	}
	
	public static function delete(AttachCommand $command) {
        return Attach::destroy($command->id);
    }
}