<?php
namespace App\Commands\Ticket;

class TypeDeleteCommand {
    public $id;

    public function __construct($id) {
        $this->id = $id;
    }
}