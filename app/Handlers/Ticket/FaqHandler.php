<?php

namespace App\Handlers\Ticket;
use App\Models\Ticket\Faq;
use App\Commands\Ticket\FaqCommand;

Class FaqHandler
{


    public static function create(FaqCommand $command) {
        $Faq = new Faq();
        $Faq->fill(arrayWithoutNull((array) $command));
        return $Faq->save();
    }
    
    public static function update(FaqCommand $command) {
		$Faq = Faq::find($command->id);
        $Faq->fill(arrayWithoutNull((array) $command));
        return $Faq->save();
	}
	
	public static function delete(FaqCommand $command) {
        return Faq::destroy($command->id);
    }
}