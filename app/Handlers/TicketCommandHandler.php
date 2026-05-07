<?php
namespace App\Handlers;

use App\Commands\TicketCreateCommand;
use App\Commands\TicketUpdateCommand;
use App\Commands\TicketDeleteCommand;
use App\Commands\Ticket\ResponseCreateCommand;
use App\Models\Ticket;
use App\Models\Ticket\Response;
use Closure;

class TicketCommandHandler
{

    public static function ticketDeleteCommand(TicketDeleteCommand $command)
    {
        return Ticket::find($command->id)->delete();
    }

    public static function ticketClose(TicketUpdateCommand $command)
    {
        $ticket = Ticket::find($command->id);
        $ticket->closed = 1;
        return $ticket->save();
    }

    public static function ticketDelete(TicketUpdateCommand $command)
    {
        $ticket = Ticket::find($command->id);
        $ticket->deleted = 1;
        return $ticket->save();
    }

    public static function updateTicketVisited(TicketUpdateCommand $command, $isVisited = true)
    {
        $ticket = Ticket::find($command->id);
        $ticket->user_visited = (int) $isVisited;
        return $ticket->save();
    }

    public static function create(TicketCreateCommand $command)
    {
        $command = (array) $command;
        $ticket = new Ticket();
        $ticket->fill($command);
        $ticket->save();
        return $ticket->id;
    }

    public static function closeTicketsOlderThanDate($date, callable $callback = null)
    {
        $tickets = Ticket::where('ticket_status', 'Replied')->get();

        foreach ($tickets as $t => $ticket) {
            $res = Response::where('ticket_id', $ticket->id)->orderBy('id', 'desc')->first();

            $firstTimestamp = strtotime($date);
            $secondTimestamp = strtotime($res->date);

            if ($secondTimestamp < $firstTimestamp)
                $ticket->update(['ticket_status' => 'Closed']);

            if ($callback != null)
                $callback($ticket);
        }
        return true;
    }
}
