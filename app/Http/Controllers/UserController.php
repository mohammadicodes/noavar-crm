<?php

namespace App\Http\Controllers;

use App\Commands\UserCreateCommand;
use App\Commands\UserUpdateCommand;
use App\Commands\UserDeleteCommand;
use App\Repositories\UserRepository;
use App\Handlers\UserCommandHandler;
use Illuminate\Http\Request;

class UserController extends Controller
{
    private $UserRepository;
    private $UserCommandHandler;
    private $Intermediary;

    public function __construct(UserRepository $UserRepository, UserCommandHandler $UserCommandHandler)
    {
        $this->UserRepository = $UserRepository;
        $this->UserCommandHandler = $UserCommandHandler;
        $this->Intermediary = \App\Intermediary::getInstance();
    }

    public function test()
    {
        // $command = new UserCreateCommand('user_09120219636', '1234', 'user_09120219636', 'user_09120219636', '');
        // $user = $this->UserCommandHandler->UserCreateCommand($command, ['subscriber' => true]);
        // dd('');
        $checkUserHasAccessTo = $this->UserRepository->checkUserHasAccessTo(['administrator']);
        dd($checkUserHasAccessTo);
    }
    
    function logout() {
        $this->Intermediary->logout();
        return redirect()->away($this->Intermediary->getHomePageLink())->send();
    }

// public function index() {
//     $Users = $this->UserRepository->all();
//     return view('Users.index', compact('Users'));
// }

// public function create() {
//     return view('Users.create');
// }

// public function store(Request $request) {
//     $command = new UserCreateCommand($request->name, $request->price);
//     $this->UserCommandHandler->handleUserCreateCommand($command);
//     return redirect()->route('Users.index');
// }

// public function show($id) {
//     $User = $this->UserRepository->findById($id);
//     return view('Users.show', compact('User'));
// }

// public function edit($id) {
//     $User = $this->UserRepository->findById($id);
//     return view('Users.edit', compact('User'));
// }

// public function update(Request $request, $id) {
//     $command = new UserUpdateCommand($id, $request->name, $request->price);
//     $this->UserCommandHandler->handleUserUpdateCommand($command);
//     return redirect()->route('Users.index');
// }

// public function destroy($id) {
//     $command = new UserDeleteCommand($id);
//     $this->UserCommandHandler->handleUserDeleteCommand($command);
//     return redirect()->route('Users.index');
// }
}