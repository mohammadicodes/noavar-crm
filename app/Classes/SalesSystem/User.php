<?php

namespace SalesSystem;

use App\Repositories\UserRepository;
use App\Models\Kosar\Customers as KosarCustomers;
use App\UserMeta;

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

    public function getAllCustomers()
    {
        //_KosarCustomerCode
        return KosarCustomers::all();
    }

    public function getMyCustomerCode()
    {
        $usermeta = UserMeta::where([
            ['user_id', '=', $_SESSION['UID']],
            ['meta_key', '=', '_KosarCustomerCode']
        ])->first();

        return $usermeta ? $usermeta->meta_value : 0;
    }

    public function getCustomer($customerId)
    {
        return KosarCustomers::find($customerId);
    }

    public function getCustomerByCode($customerCode)
    {
        return KosarCustomers::where('CustomerCode', $customerCode)->first();
    }

    public function getCustomerNameByCode($customerCode)
    {
        $customer = $this->getCustomerByCode($customerCode);

        if ($customer)
            return $customer->CustomerName;

        return null;
    }

    public function editCustomer($customerId, $customerCode, $customerName, $priceTip, $takhfif)
    {
        $customer = KosarCustomers::find($customerId);
        $customer->CustomerCode = $customerCode;
        $customer->CustomerName = $customerName;
        $customer->PriceTip = $priceTip;
        $customer->Takhfif = $takhfif;
        return $customer->save();
    }

    public function addCustomer($customerCode, $customerName, $priceTip, $takhfif)
    {
        if ($this->getCustomerByCode($customerCode))
            return true;
        $customer = new KosarCustomers();
        $customer->CustomerCode = $customerCode;
        $customer->CustomerName = $customerName;
        $customer->PriceTip = $priceTip;
        $customer->Takhfif = $takhfif;
        return $customer->save();
    }
}