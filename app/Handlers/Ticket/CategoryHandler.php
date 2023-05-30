<?php

namespace App\Handlers\Ticket;
use App\Models\Ticket\Category;
use App\Commands\Ticket\CategoryCommand;

Class CategoryHandler
{


    public static function create(CategoryCommand $command) {
        $Category = new Category();
        $Category->fill(arrayWithoutNull((array) $command));
        return $Category->save();
    }
    
    public static function update(CategoryCommand $command) {
		$Category = Category::find($command->id);
        $Category->fill(arrayWithoutNull((array) $command));
        return $Category->save();
	}
	
	public static function delete(CategoryCommand $command) {
        return Category::destroy($command->id);
    }
}