<?php
namespace App\Handlers\Ticket;

use App\Commands\Ticket\CategoryCreateCommand;
use App\Commands\Ticket\CategoryUpdateCommand;
use App\Commands\Ticket\CategoryDeleteCommand;
use App\Models\Ticket\Category;

class CategoryCommandHandler {
    
    public static function create(CategoryCreateCommand $command) {
        $Category = new Category();
        $Category->fill((array) $command);
        return $Category->save();
    }
    
    public static function update(CategoryUpdateCommand $command) {
		$Category = Category::find($command->id);
        $Category->fill((array) $command);
        return $Category->save();
	}
	
	public static function delete(CategoryDeleteCommand $command) {
        return Category::destroy($command->id);
    }
}