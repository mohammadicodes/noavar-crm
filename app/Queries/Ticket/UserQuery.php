<?php
namespace App\Queries\Ticket;

use App\Models\Ticket\User;
use App\PostMeta;
use App\UserMeta;
use App\Models\Ticket\Department;

class UserQuery
{
    public function all()
    {
        return User::all();
    }

    public function findById($id)
    {
        return User::find($id);
    }

    public function findByMobileNumber($mobile)
    {
        return User::where('user_login', 'Like', "user_phone_$mobile")->first();
    }

    public function searchUsersByKeyword($keyword, $limit)
    {
        $user_ids = UserMeta::where([['meta_key', 'first_name'], ['meta_value', 'LIKE', "%$keyword%"]])
            ->orWhere([['meta_key', 'last_name'], ['meta_value', 'LIKE', "%$keyword%"]])
            ->limit($limit)
            ->get()->pluck('user_id')->toArray();
        ;

        return User::where('user_login', 'like', 'user_phone_' . $keyword)
            ->orWhereIn('ID', $user_ids)
            ->limit($limit)
            ->get();
    }

    public function checkUserDepartment($id, $department_id)
    {
        $user = $this->findById($id);
        if (in_array($department_id, $user->department_id))
            return true;
        return false;
    }

    public function getUsers($start, $limit)
    {
        return User::whereExists(function ($query) {
            $query->select(\DB::raw(1))
                ->from(\DB::raw('ti_ticket'))
                ->whereRaw('fef_users.ID = ti_ticket.user_id');
        })
            ->orderBy('users.id')
            ->skip($start)
            ->take($limit)
            ->get();
    }

    public function countUsers()
    {
        return User::select('*', \DB::raw('count(*) as total'))
            ->whereExists(function ($query) {
                $query->select(\DB::raw(1))
                    ->from(\DB::raw('ti_ticket'))
                    ->whereRaw('fef_users.ID = ti_ticket.user_id');
            })
            ->first()->total;
    }

    public function getUsersWithCursor()
    {
        return User::cursor();
    }

    public function getUsersNotNormalUser()
    {
        return User::whereHas('userMeta', function ($query) {
            $query->where('meta_key', 'LIKE', env('Prefix') . 'capabilities');
            $query->where('meta_value', 'REGEXP', 'noavar|administrator|teacher|moallef|ticket_forward');
        })->get();
    }

    public function getUsersByCapabilities($cap)
    {
        return User::whereHas('userMeta', function ($query) use ($cap) {
            $query->where('meta_key', env('Prefix') . 'capabilities')->where('meta_value', 'Like', '%' . $cap . '%');
        })->get();
    }

    public function registerUserWithPhoneNumber($mobile, $generated_otp_password, $display_name = null, $fef_capabilities = ["subscriber" => true])
    {
        $user = User::where('user_login', "user_phone_$mobile")->first();
        $ID = 0;
        if ($user) {
            $ID = $user->ID;
            $metaKeyCapabilities = UserMeta::where("user_id", $ID)->where('meta_key', 'fef_capabilities')->first();
            if($metaKeyCapabilities) {
                $serialize = unserialize($metaKeyCapabilities->meta_value);
                foreach ($fef_capabilities as $fef_capabilitie) {
                    $serialize[$fef_capabilitie] = true;
                }

                $metaKeyCapabilities->meta_value = serialize($serialize);
                $metaKeyCapabilities->save();
            }

            return $ID;
        }

        $user_registered = date("Y-m-d H:i:s");
        $latest_order_id_with_this_phone = PostMeta::where([['meta_key', '_billing_'], ['meta_value', $mobile]])->first()->post_id ?? null;

        $_billing_first_name = '';
        $_billing_last_name = '';
        $_billing_email = '';
        if ($latest_order_id_with_this_phone) {
            $PostMeta = PostMeta::where('post_id', $latest_order_id_with_this_phone)->whereIn('meta_key', ['_billing_first_name', '_billing_last_name', '_billing_email'])->get();
            if ($PostMeta) {
                $PostMeta = $PostMeta->groupBy('meta_key');
                $_billing_first_name = $PostMeta['_billing_first_name'][0]->meta_value;
                $_billing_last_name = $PostMeta['_billing_last_name'][0]->meta_value;
                $_billing_email = $PostMeta['_billing_email'][0]->meta_value;
            }
        }

        $newUser = new \App\User();
        $newUser->user_login = "user_phone_$mobile";
        $newUser->user_pass = $generated_otp_password;
        $newUser->user_nicename = $mobile;
        $newUser->user_email = $_billing_email;
        $newUser->user_url = '';
        $newUser->user_registered = $user_registered;
        $newUser->user_activation_key = '';
        $newUser->user_status = 0;
        $newUser->display_name = $display_name ?? $mobile;
        $newUser->save();

        $ID = $newUser->ID;

        $userMetaData = [
            ['meta_key' => 'fef_user_level', 'meta_value' => '0'],
            ['meta_key' => 'fef_capabilities', 'meta_value' => serialize($fef_capabilities)],
            ['meta_key' => 'nickname', 'meta_value' => $mobile],
            ['meta_key' => 'first_name', 'meta_value' => $_billing_first_name],
            ['meta_key' => 'billing_first_name', 'meta_value' => $_billing_first_name],
            ['meta_key' => 'last_name', 'meta_value' => $_billing_last_name],
            ['meta_key' => 'billing_last_name', 'meta_value' => $_billing_last_name]
        ];

        foreach ($userMetaData as $meta)
            UserMeta::create(array_merge($meta, ['user_id' => $ID]));

        return $ID;
    }

}