<?php
namespace App\Handlers;

use App\Commands\UserCreateCommand;
use App\Commands\UserUpdateCommand;
use App\Commands\UserDeleteCommand;
use App\User;

class UserCommandHandler {

    public function create(UserCreateCommand $command, $roles = ['subscriber'])
    {
        $user = User::firstOrCreate(
            ['user_login' => $command->user_login],
            [
                'user_email' => $command->user_email,
                'user_pass' => bcrypt($command->user_pass),
                'user_nicename' => $command->user_nicename,
                'display_name' => $command->display_name,
            ]
        );
        $user->createUserRole($roles);
        return $user;
    }

    public function update(UserUpdateCommand $command) {
        $User = User::find($command->id);
        $User->user_login = $command->user_login;
        $User->user_pass = $command->user_pass;
        $User->user_nicename = $command->user_nicename;
        $User->display_name = $command->display_name;
        $User->user_email = $command->user_email;
        $User->save();

        return $User;
    }

    public function delete(UserDeleteCommand $command) {
        return User::destroy($command->id);
    }
}