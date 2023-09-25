<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Noavarpub\Crm\lib\CrmFunctions;
use Noavarpub\Crm\NoavarJWT;
use NoavarInc\Employees;

class GuestController extends Controller
{

    public function __construct()
    {

    }

    public function enterUsername(Request $request)
    {
        if (!$request->has("mobile"))
            return false;

        // کاربرانی که بعلت اهانت و ... بهشون خدمات نخواهیم داد
        $blacklistPhones = [
            "09021323363",
            "09172732621",
        ];


        $Employees = new Employees;

        $otp_request_seconds_limit = 119; // in seconds => 01 min and 59 seconds



        $mobile = $request->mobile;

        if (!(strlen($mobile) === 11 && $mobile > 0 && substr($mobile, 0, 2) === "09")) {
            $msg = "خطا: شماره موبایل بایستی با اعداد انگلیسی و بصورت 11 رقمی باشد. مثال: 09123456789";
            $code = 400;
            $token = "";
            return [
                "code" => $code,
                "msg" => $msg,
                "token" => $token,
            ];
        }


//         // if($mobile == '09121454472'){
// //     file_put_contents('114287.log',serialize(apache_request_headers()));
// // }
//         $res = json_decode(querySelect("SELECT ID,user_nicename FROM `fef_users` WHERE user_login like 'user_phone_$mobile' limit 1"), true);

//         $generated_otp_password = rand(1001, 9999);

//         // if($res['result'][0]['ID'] == '106136'){
// // $generated_otp_password = '1111';
// // }

//         $myJWT = new NoavarJWT();

//         if (count($res['result']) == 0) {
//             $ID = registerUserWithPhoneNumber($mobile, $generated_otp_password);
//         } else {
//             $ID = $res['result'][0]['ID'];
//         }

//         $device_check = check_user_devices(['user_id' => $ID]);
//         $get_devices = json_decode($device_check, true);

//         $userDevicesDisplayingNames = getUserDevicesDisplayingNames($get_devices);

//         $isUserInEmployees = $Employees->checkIsUserInEmployeesByPhone($mobile);

//         if ( /*$mobile != '09123456789' &&*/($get_devices['status'] && !empty($get_devices['result']))) {

//             // $agent = validHeaderParams('User-Agent',false,true) ? validHeaderParams('User-Agent') : '';
//             if (validHeaderParams('device_agent', false, true))
//                 $agent = validHeaderParams('device_agent');
//             elseif (validHeaderParams('device-agent', false, true))
//                 $agent = validHeaderParams('device-agent');
//             else
//                 $agent = validHeaderParams('User-Agent', false, true) ? validHeaderParams('User-Agent') : '';

//             $device_id = CrmFunctions::get_device_id_by_agent($agent);
//             $os = CrmFunctions::get_os_by_agent($agent);




//             $device_count = count($get_devices['result']);
//             // 	if($mobile == '09121454472'){
// //         file_put_contents('114287.log',json_encode([$get_devices,$device_id,$agent],256|64),FILE_APPEND);
// //     }

//             $windows_device_ids = [];
//             foreach ($get_devices['result'] as $device) {
//                 if (strtolower($device['os']) == 'windows') {
//                     $windows_device_ids[] = explode(',', $device['deviceId'], 2)[1];
//                 }
//                 if ($device_id == $device['deviceId'] || $agent == $device['agent']) {
//                     $device_count = 1;
//                 }
//             }

//             $ip = $_SERVER['REMOTE_ADDR'];
//             if ($os == 'windows') {
//                 //added by ali qorbani. this part is added because of user get error on changing their username in windows os application
//                 $real_device_id = explode(',', $device_id, 2)[1];
//                 if (in_array($real_device_id, $windows_device_ids)) {
//                     $device_count = 1;
//                 }
//             }

//             if (is_allowed_ip()) {
//                 $device_count = 0;
//             }

//             $maxDeviceCount = 2;


//             // common with this:
//             // https://noavarpub.com/alisol_plugins/FAQ/MD/?mdFileRelativeAddress=v/head2.php
//             $allowedUserIDsToLoginWithThreeDevices = [
//                 // کسانی که نیاز به سه تا دستگاه دارن:
//                 107613,
//                 107055,
//                 46150,

//                 // کسانی که لنوو و... هستن و بخاطر تغییر ایجنت در نسخه جدید ویندوز به مشکل 2 دستگاه میخورن:
//                 20883,
//                 74391,
//                 105789,
//                 73369,
//                 85551,
//                 107055,
//                 106282,
//                 102753,
//                 105390,
//                 106536,
//                 27199,
//                 42407,
//                 50755,
//                 51314,
//                 52803,
//                 57543,
//                 61309,
//                 62309,
//                 64449,
//                 67275,
//                 67537,
//                 71701,
//                 73166,
//                 74356,
//                 74462,
//                 77501,
//                 78703,
//                 79311,
//                 81062,
//                 82802,
//                 106571,
//                 106807,
//                 66356,
//                 60586,
//                 50208,
//                 34093,
//                 85451,
//                 101193,
//                 28927,
//                 100125,
//                 37332,
//                 73491,
//                 99494,
//                 95704,
//                 48615,
//                 93788,
//                 97271,
//                 100541,
//                 34792,
//                 23181,
//                 93093,
//                 55648,
//                 38402,
//                 71100,
//                 22626,
//                 94583,
//                 106220,
//                 103195,
//                 88171,
//                 86692,
//                 18887,

//             ];
//             if (in_array($ID, $allowedUserIDsToLoginWithThreeDevices)) {
//                 $maxDeviceCount = 3;
//             }

//             file_put_contents(__DIR__ . '/validate_otp1.txt', json_encode(["maxDeviceCount" => $maxDeviceCount]));

//             if ($device_count >= $maxDeviceCount) {
//                 $msg = "";
//                 $msg .= "حداکثر دسترسی شما به نرم افزار نوآور " . $maxDeviceCount . " دستگاه است. \n";
//                 $msg .= "$device_count \n";
//                 $msg .= "شما تاکنون با " . $maxDeviceCount . " دستگاه مختلف زیر وارد نرم‌افزار نوآور شده‌اید: \n";
//                 $msg .= implode("\n ", $userDevicesDisplayingNames);
//                 $code = 403;
//                 $token = null; //$myJWT->generate_token( $ID, '', [ 'login_token' ] );
//                 $response = CrmFunctions::make_response_api(null, false, $msg, $code, $token);
//                 response_p()->httpCode($code)->json($response, 256 | 64);
//                 // 		echo json_encode($response);
// // 		exit();
//             }
//         }

//         $allowToCreateAndSendNewCode = false;
//         $tempFileOTPSentToThisPhone = $_SERVER["DOCUMENT_ROOT"] . "/storage/logs/api/loginTemps/" . (date("Y-m-d")) . "/" . $mobile . ".txt";
//         if (file_exists($tempFileOTPSentToThisPhone) === false || (time() - filemtime($tempFileOTPSentToThisPhone)) > $otp_request_seconds_limit) {
//             $allowToCreateAndSendNewCode = true;

//             if (file_exists($tempFileOTPSentToThisPhone) === false) {
//                 forceFilePutContents($tempFileOTPSentToThisPhone, $generated_otp_password, FILE_APPEND);
//                 forceFilePutContents($tempFileOTPSentToThisPhone . '.log', 'input ' . serialize(input()->all()) . PHP_EOL . 'header ' . apache_request_headers() . PHP_EOL, FILE_APPEND);
//             }
//         }

//         if ($allowToCreateAndSendNewCode) {
//             $resUpdate = json_decode(queryInsert('update fef_users set user_pass="' . $generated_otp_password . '" where ID like ' . $ID), true);
//             if (!$resUpdate['status']) {
//                 echo makeMsgCode(null, false, "متاسفانه ویرایش با موفقیت انجام نشد لطفا مجددا تلاش کنید");
//                 exit;
//             }

//             if (in_array($mobile, $blacklistPhones) === false) {

//                 $ip = $_SERVER['REMOTE_ADDR'];
//                 $text = $mobile . ',' . $generated_otp_password . ',' . $ip;
//                 $token = "271654428:AAGupvFTzEJrBF6qxhGwpmHWGToGvXMBSlA";
//                 $noavar_codes_tg_chatID = "-1001394370159";
//                 $parseMode = "";
//                 $disableWebPagePreview = "";
//                 $other_parameters = "&disable_notification=true&silent=true";
//                 telegramSendText($text, $token, $noavar_codes_tg_chatID, $parseMode, $disableWebPagePreview, $other_parameters);

//                 $tg_msg = json_encode(['headers' => apache_request_headers(), 'body' => input()->all()]);


//                 $token = "271654428:AAGupvFTzEJrBF6qxhGwpmHWGToGvXMBSlA";
//                 $noavar_codes_tg_chatID = "-1001394370159";
//                 $parseMode = "html";
//                 $disableWebPagePreview = "";
//                 $other_parameters = "&disable_notification=true&silent=true";
//                 telegramSendText('request for login
//         <code>' . $tg_msg . '</code>', $token, '-1001609745930', $parseMode, $disableWebPagePreview, $other_parameters);

//             }
//         }



//         if ((is_allowed_ip() && !$isUserInEmployees) || isset($_POST['silent'])) {
//             // do nothing.

//             $data = [
//                 "generatedCode" => $generated_otp_password
//             ];

//         } else {

//             if ($allowToCreateAndSendNewCode && $mobile != '09123456789' && $mobile != '09056640532' && in_array($mobile, $blacklistPhones) === false) {
//                 $kavenegar = new \noavar\kavenegar\kavenegar();
//                 $url = $kavenegar->init()->sendByTemplate($mobile, 'ehraazhoviat', $generated_otp_password, null, 5, true);

//                 $name = "kavenegarApiOTP" . $mobile;
//                 $priority = "instant";
//                 createTaskWithURL($name, $url, $priority);

//                 //	file_get_contents("https://api.kavenegar.com/v1/79706C61774549384576427A396D56534E5A6776704D5A333751655879705432/verify/lookup.json?receptor=".$mobile."&template=ehraazhoviat&token=".$generated_otp_password);

//                 // // accelarte doing our instant job:
//                 // $ctx = stream_context_create(array('http'=>array('timeout' => 5,)));
//                 // @file_get_contents("https://".$_SERVER['HTTP_HOST']."/alisol_plugins/cronjobs/core/loop-tasks-by-time-instant.php", false, $ctx);
//             }

//             $data = null;
//         }

//         $status = true;
//         $msg = "کد با موفقیت ارسال شد";
//         $code = 200;
//         // $agent = validHeaderParams('User-Agent',false,true) ? validHeaderParams('User-Agent') : '';
//         if (validHeaderParams('device_agent', false, true))
//             $agent = validHeaderParams('device_agent');
//         elseif (validHeaderParams('device-agent', false, true))
//             $agent = validHeaderParams('device-agent');
//         else
//             $agent = validHeaderParams('User-Agent', false, true) ? validHeaderParams('User-Agent') : '';

//         $device_id = CrmFunctions::get_device_id_by_agent($agent);

//         $token = $myJWT->set_expire_time(60 * 2)->generate_token($ID, '', ['login_token', 'device_id' => $device_id]);
//         $response = CrmFunctions::make_response_api($data, $status, $msg, $code, $token);
//         //echo makeMsgCode($data, $status, $msg, $code, $token);

//         echo json_encode($response);



//         // file_put_contents("logs/login".time().".txt", json_encode($response));





//         if (!function_exists('forceFilePutContents')) {
//             function forceFilePutContents($filepath, $message)
//             {
//                 try {
//                     $isInFolder = preg_match("/^(.*)\/([^\/]+)$/", $filepath, $filepathMatches);
//                     if ($isInFolder) {
//                         $folderName = $filepathMatches[1];
//                         $fileName = $filepathMatches[2];
//                         if (!is_dir($folderName)) {
//                             mkdir($folderName, 0777, true);
//                         }
//                     }
//                     file_put_contents($filepath, $message);
//                 } catch (Exception $e) {
//                     echo "ERR: error writing '$message' to '$filepath', " . $e->getMessage();
//                 }
//             }
//         }

    }

    public function enterPassword(Request $request)
    {
        var_dump($request->all());
    }

}