<?php

namespace App\Http\Controllers;

use App\Commands\UserCreateCommand;
use App\Commands\UserUpdateCommand;
use App\Commands\UserDeleteCommand;
use App\Repositories\UserRepository;
use App\Handlers\UserCommandHandler;
use Illuminate\Http\Request;

class UserController extends Controller
{
    private $UserRepository;
    private $UserCommandHandler;
    private $Intermediary;

    public function __construct(UserRepository $UserRepository, UserCommandHandler $UserCommandHandler)
    {
        $this->UserRepository = $UserRepository;
        $this->UserCommandHandler = $UserCommandHandler;
        $this->Intermediary = \App\Intermediary::getInstance();
    }

    public function test()
    {
        // $command = new UserCreateCommand('user_09120219636', '1234', 'user_09120219636', 'user_09120219636', '');
        // $user = $this->UserCommandHandler->UserCreateCommand($command, ['subscriber' => true]);
        // dd('');
        $checkUserHasAccessTo = $this->UserRepository->checkUserHasAccessTo(['administrator']);
        dd($checkUserHasAccessTo);
    }

    function logout()
    {
        $this->Intermediary->logout();
        return redirect()->away($this->Intermediary->getHomePageLink())->send();
    }

    public function checkOpt(Request $request)
    {
        $user_sent_login_keyword = "1"; // users should send this to our receiver number.

        if ($request->has('mobile')) {

            $phone = $request->mobile;

            $time_offset = strtotime("now") - (24 * 3600); // today

            if (strlen($phone) == 11) {

                $rows = \DB::select(
                    "SELECT * FROM `0sms` WHERE `time` > ? and `sender` LIKE ? AND `content` LIKE ? AND `details` is null",
                    [$time_offset, $phone, $user_sent_login_keyword]
                );

                // کاربرانی که بعلت اهانت و ... بهشون خدمات نخواهیم داد
                require_once($_SERVER["DOCUMENT_ROOT"] . "/logins/blacklistPhones.php");
                $blacklistPhones = getUsersInBlacklistPhones();

                if ($rows && in_array($phone, $blacklistPhones) === false) {

                    $set_deatils_used_query = \DB::statement(
                        "UPDATE `0sms` SET `details`='used' WHERE `time` > ? and `sender` LIKE ? AND `content` LIKE ? AND `details` is null",
                        [$time_offset, $phone, $user_sent_login_keyword]
                    );

                    if ($set_deatils_used_query) {
                        $fef_users = \DB::select("SELECT `user_pass` FROM `fef_users` WHERE `user_login` LIKE ? limit 1", ["user_phone_$phone"]);

                        if ($fef_users) {
                            $last_sent_code_to_user = $fef_users[0]->user_pass;

                            if ($last_sent_code_to_user > 0) {
                                return [
                                    "result" => [
                                        'generatedCode' => $last_sent_code_to_user
                                    ],
                                    "msg" => "",
                                    "code" => 200,
                                    "status" => true,
                                    "token" => null,
                                ];
                            }

                            return [
                                "result" => null,
                                "msg" => "کد تولید نشده",
                                "code" => 200,
                                "status" => false,
                                "token" => null,
                            ];
                        }

                        return [
                            "result" => null,
                            "msg" => "کاربر یافت نشد",
                            "code" => 200,
                            "status" => false,
                            "token" => null,
                        ];
                    }

                    return [
                        "result" => null,
                        "msg" => "خطا در برقراری با دیتابیس",
                        "code" => 200,
                        "status" => false,
                        "token" => null,
                    ];
                }

                return [
                    "result" => null,
                    "msg" => "هنوز پیامی از سمت کاربر دریافت نشده است",
                    "code" => 200,
                    "status" => false,
                    "token" => null,
                ];

            }
            return [
                "result" => null,
                "msg" => "موبایل باید 11 رقم باشد",
                "code" => 200,
                "status" => false,
                "token" => null,
            ];
        }

        return [
            "result" => null,
            "msg" => "موبایل باید ارسال شود",
            "code" => 200,
            "status" => false,
            "token" => null,
        ];
    }

    public function submit_dialog($userID, Request $request)
    {
        if($this->check_dialog($userID, $request)['result']['doesUserJoinedClassGroup']) {
            return [
                "result" => null,
                "msg" => "قبلا ثبت شده است",
                "code" => 200,
                "status" => true,
                "token" => null,
            ];
        }

        $dialog = new \App\Models\Application\Dialog();
        $dialog->user_id = $userID;
        $dialog->class_id = $request->class_id;
        $dialog->save();

        $this->sendEitaaMessage("user_id: $userID, class_id: $request->class_id", '-1001971359336', '', 'false', '', 1, 23);
        
        return [
            "result" => [
                "doesUserJoinedClassGroup"=> true
            ],
            "msg" => "",
            "code" => 200,
            "status" => true,
            "token" => null,
        ];
    }

    public function sendEitaaMessage($text, $chatID, $parseMode = '', $viewCountForDelete = null, $other_parameters = '', $support_sms_start = null, $support_sms_end = null)
	{
		$eitaaSendTextPost = new \Notify\Eitaa\sendTextPost();
		$eitaaGetParamsAndUrl = $eitaaSendTextPost->getParamsAndUrl($text, $chatID, $parseMode, $viewCountForDelete);

		$json = [
			"url" => $eitaaGetParamsAndUrl['url'],
			"params" => $eitaaGetParamsAndUrl['params'],
			"method" => "POST"
		];

        $cronJobs = new \Utils\CronJobs();

		$cronJobs->createTaskWithURL('eitaaSend', json_encode($json), 'high', 0, 23);

		return true;
	}

    public function check_dialog($userID, Request $request)
    {
        $dialog = \App\Models\Application\Dialog::where('user_id', $userID)->where('class_id', $request->class_id)->exists();

        if ($dialog) {
            return [
                "result" => [
                    "doesUserJoinedClassGroup"=> true
                ],
                "msg" => null,
                "code" => 200,
                "status" => true,
                "token" => null,
            ];
        }

        return [
            "result" => [
                "doesUserJoinedClassGroup"=> false
            ],
            "msg" => null,
            "code" => 200,
            "status" => true,
            "token" => null,
        ];
    }

    // public function create() {
//     return view('Users.create');
// }

    // public function store(Request $request) {
//     $command = new UserCreateCommand($request->name, $request->price);
//     $this->UserCommandHandler->handleUserCreateCommand($command);
//     return redirect()->route('Users.index');
// }

    // public function show($id) {
//     $User = $this->UserRepository->findById($id);
//     return view('Users.show', compact('User'));
// }

    // public function edit($id) {
//     $User = $this->UserRepository->findById($id);
//     return view('Users.edit', compact('User'));
// }

    // public function update(Request $request, $id) {
//     $command = new UserUpdateCommand($id, $request->name, $request->price);
//     $this->UserCommandHandler->handleUserUpdateCommand($command);
//     return redirect()->route('Users.index');
// }

    // public function destroy($id) {
//     $command = new UserDeleteCommand($id);
//     $this->UserCommandHandler->handleUserDeleteCommand($command);
//     return redirect()->route('Users.index');
// }
}