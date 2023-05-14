<?php
namespace App\Commands\Ticket;

class ticketStateDeleteCommand {
    public $id;

    public function __construct($id) {
        $this->id = $id;
    }
}