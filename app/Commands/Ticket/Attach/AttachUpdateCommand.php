<?php
namespace App\Commands\Ticket;

class AttachUpdateCommand {
    public $id;
    public $response_id;
    public $ext;
    public $name;

    public function __construct($id, $response_id, $ext, $name) {
        $this->id = $id;
        $this->response_id = $response_id;
        $this->ext = $ext;
        $this->name = $name;
    }
}