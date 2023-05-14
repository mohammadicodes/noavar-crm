<?php
namespace App\Commands\Ticket;

class AttachDeleteCommand {
    public $id;

    public function __construct($id) {
        $this->id = $id;
    }
}