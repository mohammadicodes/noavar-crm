<?php

namespace App\Handlers\Post;
use App\Models\Post\Post;
use App\Commands\Post\PostCommand;

Class PostHandler
{


    public static function create(PostCommand $command) {
        $Post = new Post();
        $Post->fill(arrayWithoutNull((array) $command));
        return $Post->save();
    }
    
    public static function update(PostCommand $command) {
		$Post = Post::find($command->id);
        $Post->fill(arrayWithoutNull((array) $command));
        return $Post->save();
	}
	
	public static function delete(PostCommand $command) {
        return Post::destroy($command->id);
    }
}