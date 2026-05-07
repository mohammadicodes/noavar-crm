<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Application\VideoDownloaded;
use App\Models\Application\VideoWatchOnline;
use Illuminate\Support\Facades\DB;

class VideoController extends Controller
{
    public const ANDROID = 1;
    public const WINDOWS = 2;
    
    public const DEVICE_TYPE = [
        1 => self::ANDROID,
        2 => self::WINDOWS
    ];

    public function __construct(){}
    
    public function androidVideoTimeloged(Request $request) {
        $user_id = $request->get('user_id', 1);
        $timesArray = $request->get('times');
        $deviceType = (int)$request->get('device_type', 1);
    
        try {
            DB::beginTransaction();
    
            $videoLogs = [];
            $videoDurations = [];
            foreach ($timesArray as $item) {
                $videoDurations[$item['videoToken']] = $item['duration'];
                $videoLogs[$item['videoToken']][] = [
                    'start' => $item['startMinuteInMillSecond'],
                    'end' => $item['endMinuteInMilliSecond'],
                ];
            }
    
            foreach ($videoLogs as $videoToken => $newIntervals) {
                $duration = $videoDurations[$videoToken];
                $existing = DB::table('video__time_save')
                    ->where('user_id', $user_id)
                    ->where('videoToken', $videoToken)
                    ->where('device_type', $deviceType)
                    ->get(['startMinuteinMillSecond as start', 'endMinuteInMilliSecond as end'])
                    ->toArray();
    
                $all = array_merge($existing, $newIntervals);
    
                $intervals = array_map(function ($row) {
                    return (array) $row;
                }, $all);
    
                usort($intervals, function($a, $b) {
                    return $a['start'] <=> $b['start'];
                });
                $merged = [];
    
                foreach ($intervals as $i) {
                    if (empty($merged)) {
                        $merged[] = [$i['start'], $i['end']];
                    } else {
                        $last = &$merged[count($merged) - 1];
                        if ($i['start'] <= $last[1]) {
                            $last[1] = max($last[1], $i['end']);
                        } else {
                            $merged[] = [$i['start'], $i['end']];
                        }
                    }
                }
    
                DB::table('video__time_save')
                    ->where('user_id', $user_id)
                    ->where('videoToken', $videoToken)
                    ->where('device_type', $deviceType)
                    ->delete();
    
                foreach ($merged as $items) {
                    $start = $items[0];
                    $end = $items[1];
                    
                    DB::table('video__time_save')->insert([
                        'device_type' => $deviceType,
                        'videoToken' => $videoToken,
                        'duration' => $duration,
                        'startMinuteinMillSecond' => $start,
                        'endMinuteInMilliSecond' => $end,
                        'user_id' => $user_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
    
                $timeSeen = array_sum(array_map(function($m) {
                    return $m[1] - $m[0];
                }, $merged));
    
                $percentage = $duration > 0 ? min(100, round(($timeSeen / $duration) * 100, 2)) : 0;
    
                DB::table('video__time_calculated')
                    ->updateOrInsert(
                        [
                            'user_id' => $user_id,
                            'videoToken' => $videoToken,
                            'device_type' => $deviceType,
                        ],
                        [
                            'video_time' => $duration,
                            'time_seen' => $timeSeen,
                            'percentage' => $percentage,
                            'updated_at' => now(),
                            'created_at' => now(), // فقط در صورت درج جدید اثر دارد
                        ]
                    );
            }
    
            DB::commit();
    
            return response()->json([
                "result" => null,
                "msg" => "داده‌ها با موفقیت ذخیره و محاسبه شدند",
                "code" => 200,
                "status" => true,
                "token" => null
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                "result" => null,
                "msg" => 'Error: ' . $e->getMessage() . ' - File :' . $e->getFile() . ' - line : ' . $e->getLine(),
                "code" => 500,
                "status" => false,
                "token" => null
            ]);
        }
    }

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
