<?php

namespace App\Handlers\Ticket;
use App\Models\Ticket\Type;
use App\Commands\Ticket\TypeCommand;

Class TypeHandler
{


    public static function create(TypeCommand $command) {
        $Type = new Type();
        $Type->fill(arrayWithoutNull((array) $command));
        return $Type->save();
    }
    
    public static function update(TypeCommand $command) {
		$Type = Type::find($command->id);
        $Type->fill(arrayWithoutNull((array) $command));
        return $Type->save();
	}
	
	public static function delete(TypeCommand $command) {
        return Type::destroy($command->id);
    }
}