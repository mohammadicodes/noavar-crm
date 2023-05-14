<?php

namespace App\Http\Controllers;

class HomeController extends Controller
{
    private $Intermediary;

    public function __construct()
    {
        $this->Intermediary = \App\Intermediary::getInstance();
    }

    function index() {
        return redirect()->away($this->Intermediary->getHomePageLink())->send();
    }

}