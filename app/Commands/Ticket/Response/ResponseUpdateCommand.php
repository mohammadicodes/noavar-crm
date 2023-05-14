<?php
namespace App\Commands\Ticket;

class ResponseUpdateCommand {
    public $id;
    public $ticket_id;
    public $date;
    public $from_user_id;
    public $answer;
    public $from_state;
    public $to_state;

    public function __construct($id, $ticket_id, $date, $from_user_id, $answer, $from_state, $to_state) {
        $this->id = $id;
        $this->ticket_id = $ticket_id;
        $this->date = $date;
        $this->from_user_id = $from_user_id;
        $this->answer = $answer;
        $this->from_state = $from_state;
        $this->to_state = $to_state;
    }
}