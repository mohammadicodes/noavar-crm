<?php

namespace App\Commands\Ticket;

class ResponseCreateCommand {

    public $ticket_id;
    public $date;
    public $from_user_id;
    public $answer;
    public $from_state;
    public $to_state;
    public $rate = 0;
}