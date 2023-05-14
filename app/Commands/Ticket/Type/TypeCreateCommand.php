<?php

namespace App\Commands\Ticket;

class TypeCreateCommand {

    public $title;

    public function __construct($title) {
        $this->title = $title;
    }
}