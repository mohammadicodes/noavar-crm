<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Application\VideoDownloaded;
use App\Models\Application\VideoWatchOnline;

class VideoController extends Controller
{
    public const ANDROID = 1;
    public const WINDOWS = 2;

    public function __construct(){}

    public function androidVideoDownloaded(Request $request)
    {
        if ($request->hasAny("user_id", "class_id", "video_name", "video_token")) {

            $this->_videoDownloaded($request->user_id, $request->class_id, self::ANDROID, $request->video_name, $request->video_token, $request->duration ?? 0);

            return $this->_returnSuccessJson();
        }

        return $this->_returnErrorJson('پارامتر های ارسالی اشتباه می باشد');
    }

    public function androidVideoOnline(Request $request)
    {
        if ($request->hasAny("user_id", "class_id", "video_name", "video_token")) {

            $this->_videoWatchOnline($request->user_id, $request->class_id, self::ANDROID, $request->video_name, $request->video_token, $request->duration ?? 0);

            return $this->_returnSuccessJson();
        }

        return $this->_returnErrorJson('پارامتر های ارسالی اشتباه می باشد');
    }

    public function windowsVideoOnline(Request $request)
    {
        if ($request->hasAny("user_id", "class_id", "video_name", "video_token")) {

            $this->_videoWatchOnline($request->user_id, $request->class_id, self::WINDOWS, $request->video_name, $request->video_token, $request->duration ?? 0);

            return $this->_returnSuccessJson();
        }

        return $this->_returnErrorJson('پارامتر های ارسالی اشتباه می باشد');
    }

    public function windowsVideoDownloaded(Request $request)
    {
        if ($request->hasAny("user_id", "class_id", "video_name", "video_token")) {

            $this->_videoDownloaded($request->user_id, $request->class_id, self::WINDOWS, $request->video_name, $request->video_token, $request->duration ?? 0);

            return $this->_returnSuccessJson();
        }

        return $this->_returnErrorJson('پارامتر های ارسالی اشتباه می باشد');
    }

    public function logVideoPermissionType( $type,$user_id, $class_id, $application_id, $video_name, $video_token, $duration = 0 ) {
        if($type === 'online'){
            return $this->_videoWatchOnline($user_id, $class_id, $application_id, $video_name, $video_token, $duration);
        }
        if($type === 'downloaded'){
            return $this->_videoDownloaded($user_id, $class_id, $application_id, $video_name, $video_token, $duration);
        }
        return false;
    }

    private function _videoDownloaded($user_id, $class_id, $application_id, $video_name, $video_token, $duration = 0)
    {
        $videoDownloaded = new VideoDownloaded();
        $videoDownloaded->user_id = $user_id;
        $videoDownloaded->class_id = $class_id;
        $videoDownloaded->application_id = $application_id;
        $videoDownloaded->video_name = $video_name;
        $videoDownloaded->video_token = $video_token;
        $videoDownloaded->duration = $duration;
        $videoDownloaded->save();

        return $videoDownloaded;
    }

    private function _videoWatchOnline($user_id, $class_id, $application_id, $video_name, $video_token, $duration = 0)
    {
        $VideoWatchOnline = new VideoWatchOnline();
        $VideoWatchOnline->user_id = $user_id;
        $VideoWatchOnline->class_id = $class_id;
        $VideoWatchOnline->application_id = $application_id;
        $VideoWatchOnline->video_name = $video_name;
        $VideoWatchOnline->video_token = $video_token;
        $VideoWatchOnline->duration = $duration;
        $VideoWatchOnline->save();

        return $VideoWatchOnline;
    }

    private function _returnErrorJson($msg = '')
    {
        return [
            "result" => null,
            "msg" => $msg,
            "code" => 200,
            "status" => false,
            "token" => null,
        ];
    }

    private function _returnSuccessJson($result = true, $msg = null)
    {
        return [
            "result" => $result,
            "msg" => $msg,
            "code" => 200,
            "status" => true,
            "token" => null,
        ];
    }

}
