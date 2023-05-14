<?php
namespace App\Commands\Ticket;

class ResponseDeleteCommand {
    public $id;

    public function __construct($id) {
        $this->id = $id;
    }
}