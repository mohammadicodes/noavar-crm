<?php

namespace App\Handlers\Ticket;
use App\Models\Ticket\Tags;
use App\Commands\Ticket\TagsCommand;

Class TagsHandler
{


    public static function create(TagsCommand $command) {
        $Tags = new Tags();
        $Tags->fill(arrayWithoutNull((array) $command));
        return $Tags->save();
    }
    
    public static function update(TagsCommand $command) {
		$Tags = Tags::find($command->id);
        $Tags->fill(arrayWithoutNull((array) $command));
        return $Tags->save();
	}
	
	public static function delete(TagsCommand $command) {
        return Tags::destroy($command->id);
    }
}