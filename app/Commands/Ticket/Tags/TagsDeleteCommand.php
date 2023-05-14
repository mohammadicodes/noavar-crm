<?php
namespace App\Commands\Ticket;

class TagsDeleteCommand {
    public $id;

    public function __construct($id) {
        $this->id = $id;
    }
}