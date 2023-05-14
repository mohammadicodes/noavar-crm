<?php
namespace App\Commands;

class TicketDeleteCommand {
    public $id;

    public function __construct($id) {
        $this->id = $id;
    }
}