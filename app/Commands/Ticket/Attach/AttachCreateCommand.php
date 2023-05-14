<?php

namespace App\Commands\Ticket;

class AttachCreateCommand {

    public $response_id;
    public $ext;
    public $name;

    public function __construct($response_id, $ext, $name) {
        $this->response_id = $response_id;
        $this->ext = $ext;
        $this->name = $name;
    }
}