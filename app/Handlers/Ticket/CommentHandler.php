<?php

namespace App\Handlers\Ticket;
use App\Models\Ticket\Comment;
use App\Commands\Ticket\CommentCreateCommand;
use App\Commands\Ticket\CommentUpdateCommand;
use App\Commands\Ticket\CommentDeleteCommand;

Class CommentHandler
{
    public static function create(CommentCreateCommand $command) {
        $Category = new Comment();
        $Category->fill(arrayWithoutNull((array) $command));
        return $Category->save();
    }
    
    public static function update(CommentUpdateCommand $command) {
		$Category = Comment::find($command->id);
        $Category->fill(arrayWithoutNull((array) $command));
        return $Category->save();
	}
	
	public static function delete(CommentDeleteCommand $command) {
        return Comment::destroy($command->id);
    }
}