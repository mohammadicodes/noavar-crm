<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Application\FcmLog;

class FcmController extends Controller
{

    public function __construct()
    {

    }

    public function fcmLog(Request $request)
    {
        if ($request->hasAny("user_id", "message_id", "title", "content", "android_channel_id")) {

            $FcmLog = new FcmLog();
            $FcmLog->user_id = $request->user_id;   
            $FcmLog->android_channel_id = $request->android_channel_id;   
            $FcmLog->message_id = $request->message_id;   
            $FcmLog->title = $request->title;   
            $FcmLog->content = $request->content;   
            $FcmLog->save();
            
            return [
                "result" => true,
                "msg" => null,
                "code" => 200,
                "status" => true,
                "token" => null,
            ];
        }

        return [
            "result" => null,
            "msg" => "پارامتر های ارسالی اشتباه می باشد",
            "code" => 200,
            "status" => false,
            "token" => null,
        ];
    }

}