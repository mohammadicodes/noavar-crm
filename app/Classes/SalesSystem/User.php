<?php

namespace SalesSystem;

use App\Repositories\UserRepository;
use App\Models\Kosar\Customers as KosarCustomers;
use App\UserMeta;
use App\User as UserWordpress;
use Illuminate\Support\Str;

class User {
    public $UserRepository;

    public function __construct(UserRepository $userRepository) {
        $this->UserRepository = $userRepository;
    }

    public function refactorData() {
        \DB::statement("UPDATE `0kosar_customers` set `CustomerName` = REPLACE(`CustomerName`, 'ك', 'ک');");
        \DB::statement("UPDATE `0kosar_customers` set `CustomerName` = REPLACE(`CustomerName`, 'ي', 'ی');");
    }

    private function _checkUserHasAccessTo($user_id, array $rolls) {
        if(!isset($user_id))
            $user_id = $_SESSION['UID'];

        foreach((array)$user_id as $id)
            if(!$this->UserRepository->checkUserHasAccessTo($rolls, false, $id))
                return false;
        return true;
    }

    public function isUserVisitor($user_id = null) {
        return $this->_checkUserHasAccessTo($user_id, ['visitor']);
    }

    public function isUserBranchesManager($user_id = null) {
        return $this->_checkUserHasAccessTo($user_id, ['all_branches_manager']);
    }

    public function isUserBrancheManager($user_id = null) {
        return $this->_checkUserHasAccessTo($user_id, ['one_branch_manager']);
    }

    public function isUserNoavarAllBranchesManager($user_id = null) {
        return $this->_checkUserHasAccessTo($user_id, ['noavar_all_branches_manager']);
    }

    public function getAllCustomers() {
        return KosarCustomers::all();
    }

    public function getMyCustomerCode() {
        $usermeta = UserMeta::where([
            ['user_id', '=', $_SESSION['UID']],
            ['meta_key', '=', '_KosarCustomerCode']
        ])->first();

        return $usermeta ? $this->hasCustomerByCode($usermeta->meta_value) ? $usermeta->meta_value : 0 : 0;
    }

    public function getCustomer($customerId) {
        return KosarCustomers::find($customerId);
    }

    public function getCustomerByCode($customerCode) {
        $customer = KosarCustomers::where('CustomerCode', $customerCode)->first();
        if(!$customer)
            return null;

        $customer->CustomerMobile = $this->getCustomerMobile($customer);
        return $customer;
    }

    public function getNotExistsCustomerByCode($customerCode) {
        $customer = KosarCustomers::where('CustomerCode', $customerCode)->first();
        if($customer)
            return null;

        $customer = \DB::table('0kosar_customers')->where('CustomerCode', $customerCode)->first();
        if(!$customer)
            return null;

        $customer->CustomerMobile = $this->getCustomerMobile($customer);
        return $customer;
    }

    public function getCustomerNameByCode($customerCode) {
        $customer = $this->getCustomerByCode($customerCode);

        if($customer)
            if($customer->CustomerName != '')
                return $customer->CustomerName;

        return null;
    }

    public function getCustomerMobile($customer) {
        $usermeta = UserMeta::where([
            ['meta_key', '=', '_KosarCustomerCode'],
            ['meta_value', '=', $customer->CustomerCode]
        ])->first();

        if($usermeta) {
            $user_id = $usermeta->user_id;
            $user = UserWordpress::where('ID', $user_id)->first();
            if($user) {
                return (string)Str::of($user->user_login)->substr(11);
            }
        }

        return '';
    }

    public function getCustomersByName($name) {
        $nameArabic = str_replace(['ی', 'ک'], ['ي', 'ك'], $name);
        $customers = KosarCustomers::where('CustomerName', 'LIKE', "%$name%")->orWhere('CustomerName', 'LIKE', "%$nameArabic%")->take(5)->get();
        foreach($customers as &$customer) {
            $customer->CustomerMobile = $this->getCustomerMobile($customer);
        }

        return $customers;
    }

    public function getCustomersByNameAndCode($q) {
        $nameArabic = str_replace(['ی', 'ک'], ['ي', 'ك'], $q);
        $customers = KosarCustomers::where('CustomerName', 'LIKE', "%$q%")->orWhere('CustomerName', 'LIKE', "%$nameArabic%")->orWhere('CustomerCode', 'LIKE', "%$q%")->take(5)->get();
        foreach($customers as &$customer) {
            $customer->CustomerMobile = $this->getCustomerMobile($customer);
        }

        return $customers;
    }

    public function hasCustomerByCode($customerCode) {
        return KosarCustomers::where('CustomerCode', $customerCode)->exists();
    }

    public function editCustomer($customerId, $customerCode, $customerName, $priceTip, $takhfif) {
        $customer = KosarCustomers::find($customerId);
        $customer->CustomerCode = $customerCode;
        $customer->CustomerName = $customerName;
        $customer->PriceTip = $priceTip;
        $customer->Takhfif = $takhfif;
        return $customer->save();
    }

    public function addCustomer($customerCode, $customerName, $priceTip, $takhfif) {
        if($this->getCustomerByCode($customerCode))
            return true;
        $customer = new KosarCustomers();
        $customer->CustomerCode = $customerCode;
        $customer->CustomerName = $customerName;
        $customer->PriceTip = $priceTip;
        $customer->Takhfif = $takhfif;
        return $customer->save();
    }
}