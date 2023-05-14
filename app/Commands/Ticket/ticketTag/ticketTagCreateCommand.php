<?php

namespace App\Commands\Ticket;

class ticketTagCreateCommand {

    public $ticket_id;
    public $tag_id;

    public function __construct($ticket_id, $tag_id) {
        $this->ticket_id = $ticket_id;
        $this->tag_id = $tag_id;
    }
}