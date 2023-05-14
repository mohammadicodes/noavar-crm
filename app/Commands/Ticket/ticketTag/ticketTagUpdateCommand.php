<?php
namespace App\Commands\Ticket;

class ticketTagUpdateCommand {
    public $id;
    public $ticket_id;
    public $tag_id;

    public function __construct($id, $ticket_id, $tag_id) {
        $this->id = $id;
        $this->ticket_id = $ticket_id;
        $this->tag_id = $tag_id;
    }
}