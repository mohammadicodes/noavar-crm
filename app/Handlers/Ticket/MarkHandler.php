<?php

namespace App\Handlers\Ticket;

use App\Commands\Ticket\MarkCreateCommand;
use App\Commands\Ticket\MarkUpdateCommand;
use App\Commands\Ticket\MarkDeleteCommand;
use App\Models\Ticket\Mark;

class MarkHandler
{
    public static function create(MarkCreateCommand $command)
    {
        $Mark = new Mark();
        $Mark->fill(arrayWithoutNull((array) $command));
        return $Mark->save();
    }

    public static function delete(MarkUpdateCommand $command)
    {
        return Mark::where('user_id', $command->user_id)->where('ticket_id', $command->ticket_id)->delete();
    }
}