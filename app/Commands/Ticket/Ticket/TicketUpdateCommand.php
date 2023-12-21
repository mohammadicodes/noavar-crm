<?php
namespace App\Commands;

class TicketUpdateCommand {
    public $id;
    public $user_id;
    public $to_user_id;
    public $category_id;
    public $name;
    public $course;
    public $tell;
    public $date;
    public $title;
    public $deleted;
    public $closed;
    public $faq;
    public $custom_category_states;
    public $user_visited;
    public $create_user_agent;
    public $last_user_agent;
    public $last_edit_time;
    public $operator_editing;
    public $ticket_type;
    public $ticket_priority;
    public $ticket_status;
    public $device_type = 'web';
    public $comment;
    public $last_user_comment;
    public $rating_level;
    public $average_response;
    public $no_answare = 0;
}