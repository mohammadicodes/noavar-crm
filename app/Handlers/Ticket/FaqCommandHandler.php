<?php
namespace App\Handlers\Ticket;

use App\Commands\Ticket\FaqCreateCommand;
use App\Commands\Ticket\FaqUpdateCommand;
use App\Commands\Ticket\FaqDeleteCommand;
use App\Models\Ticket\Faq;

class FaqCommandHandler {
    
    public static function create(FaqCreateCommand $command) {
        $Faq = new Faq();
        $Faq->fill((array) $command);
        return $Faq->save();
    }
    
    public static function update(FaqUpdateCommand $command) {
		$Faq = Faq::find($command->id);
        $Faq->fill(arrayWithoutNull((array) $command), true);
        return $Faq->save();
	}
	
	public static function delete(FaqDeleteCommand $command) {
        return Faq::destroy($command->id);
    }
}