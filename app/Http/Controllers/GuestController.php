<?php

namespace App\Http\Controllers;

use App\Commands\UserCreateCommand;
use App\Commands\UserUpdateCommand;
use App\Commands\UserDeleteCommand;
use App\Repositories\UserRepository;
use App\Handlers\UserCommandHandler;
use Illuminate\Http\Request;

class GuestController extends Controller
{

    public function __construct()
    {

    }

    public function enterUsername(Request $request)
    {
        dd($request->all());
    }

    public function enterPassword(Request $request)
    {
        dd($request->all());
    }

}