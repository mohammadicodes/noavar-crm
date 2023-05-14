<?php
namespace App\Queries;

use App\User;

class UserQuery
{
    public function all()
    {
        return User::all();
    }

    public function findById($id = 0)
    {
        return User::find($id);
    }

    public function get_capabilities(User $user)
    {
        return $user->meta()->where('meta_key', env('Prefix').'capabilities')->first()->meta_value ?? null;
    }
}