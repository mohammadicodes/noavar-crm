<?php
namespace App\Commands\Ticket;

class AssignTicketsToUserUpdateCommand {
    public $id;
    public $user_id;
    public $ticket_id;

    public function __construct($id, $user_id, $ticket_id) {
        $this->id = $id;
        $this->user_id = $user_id;
        $this->ticket_id = $ticket_id;
    }
}