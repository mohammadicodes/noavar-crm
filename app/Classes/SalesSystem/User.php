<?php

namespace SalesSystem;

use App\Repositories\UserRepository;

class User
{
    public $UserRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->UserRepository = $userRepository;
    }

    private function _checkUserHasAccessTo($user_id, array $rolls)
    {
        if (!isset($user_id))
            $user_id = $_SESSION['UID'];

        foreach ((array) $user_id as $id)
            if (!$this->UserRepository->checkUserHasAccessTo($rolls, false, $id))
                return false;
        return true;
    }

    public function isUserVisitor($user_id = null)
    {
        return $this->_checkUserHasAccessTo($user_id, ['visitor']);
    }

    public function isUserBranchesManager($user_id = null)
    {
        return $this->_checkUserHasAccessTo($user_id, ['all_branches_manager']);
    }

    public function isUserBrancheManager($user_id = null)
    {
        return $this->_checkUserHasAccessTo($user_id, ['one_branch_manager']);
    }

    public function isUserNoavarAllBranchesManager($user_id = null)
    {
        return $this->_checkUserHasAccessTo($user_id, ['noavar_all_branches_manager']);
    }
}