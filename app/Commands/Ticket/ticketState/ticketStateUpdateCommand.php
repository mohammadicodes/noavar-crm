<?php
namespace App\Commands\Ticket;

class ticketStateUpdateCommand {
    public $id;
    public $ticket_id;
    public $completed_state_id;
    public $date;
    public $next_state;
    public $completed_states;

    public function __construct(){}
}