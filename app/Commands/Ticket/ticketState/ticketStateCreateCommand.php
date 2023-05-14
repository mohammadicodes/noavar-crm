<?php

namespace App\Commands\Ticket;

class ticketStateCreateCommand {

    public $ticket_id;
    public $completed_state_id;
    public $date;
    public $next_state;
    public $completed_states;

    public function __construct($ticket_id, $completed_state_id, $date, $next_state, $completed_states) {
        $this->ticket_id = $ticket_id;
        $this->completed_state_id = $completed_state_id;
        $this->date = $date;
        $this->next_state = $next_state;
        $this->completed_states = $completed_states;
    }
}