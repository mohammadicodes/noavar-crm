<?php

namespace Ticket;

abstract class Admin
{
    public $result = null;

    public function reaction($successMsg, $errorMsg): void
    {
        $self = basename(getRunFile(), '.php');
        if ((boolean) $this->result)
            redirect()->away("../$self.php?Msg=$successMsg")->send();
        else
            redirect()->away("../$self.php?Msg=$errorMsg")->send();
    }

}