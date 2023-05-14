<?php

namespace App\Commands\Ticket;

class TagsCreateCommand {

    public $title;
    public $description;

    public function __construct($title, $description) {
        $this->title = $title;
        $this->description = $description;
    }
}