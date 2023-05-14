<?php
namespace App\Commands\Ticket;

class ticketTagDeleteCommand {
    public $id;

    public function __construct($id) {
        $this->id = $id;
    }
}