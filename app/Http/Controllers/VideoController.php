<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Application\videoDownloaded;

class VideoController extends Controller
{
    public const ANDROID = 1;
    public const WINDOWS = 2;

    public function __construct()
    {

    }

    public function androidVideoDownloaded(Request $request)
    {
        if ($request->hasAny("user_id", "class_id", "application_id", "video_name", "video_token")) {

            $this->videoDownloaded($request->user_id, $request->class_id, self::ANDROID, $request->video_name, $request->video_token);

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

    public function windowsVideoDownloaded(Request $request)
    {
        if ($request->hasAny("user_id", "class_id", "application_id", "video_name", "video_token")) {

            $this->videoDownloaded($request->user_id, $request->class_id, self::WINDOWS, $request->video_name, $request->video_token);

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

    private function videoDownloaded($user_id, $class_id, $application_id, $video_name, $video_token)
    {
        $videoDownloaded = new videoDownloaded();
        $videoDownloaded->user_id = $user_id;
        $videoDownloaded->class_id = $class_id;
        $videoDownloaded->application_id = $application_id;
        $videoDownloaded->video_name = $video_name;
        $videoDownloaded->video_token = $video_token;
        $videoDownloaded->save();

        return $videoDownloaded;
    }

}