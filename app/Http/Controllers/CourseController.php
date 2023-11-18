<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Ticket\Functions as TicketFunctions;
use App\Models\Azmoon\Entries as AzmoonEntries;

class CourseController extends Controller
{
    public $TicketFunctions = null;

    public function __construct()
    {
        $this->TicketFunctions = app(TicketFunctions::class);
    }

    public function link_failure(Request $request, $userID, $courseID)
    {
        $class_details_eitaaGroupLink = \DB::select("SELECT * FROM `fef_postmeta` WHERE `post_id` = ? AND `meta_key` LIKE '_class_details_eitaaGroupLink'", [$courseID]);

        if ($class_details_eitaaGroupLink) {
            $class_details_eitaaGroupLink_invite_link = $class_details_eitaaGroupLink[0]->meta_value;

            $post_id = $class_details_eitaaGroupLink[0]->post_id;
            //telegram -1001985242148
            //eitaa 9418951

            $course = \DB::select("SELECT * FROM `fef_posts` WHERE `ID` = ?", [$post_id]);

            if ($course) {
                $course = $course[0];
                $course_title = $course->post_title;

                $link_edit = "<a href=\"https://noavarpub.com/wp-admin/post.php?post=$post_id&action=edit#class_details\">ویرایش</a>";

                $user_login = \DB::select('SELECT user_login from fef_users WHERE ID = ? ',[$userID]);

                $user_phone = str_replace('user_phone_','', $user_login[0]->user_login);

                $user_link = '<a href="https://noavarpub.com/alisol_plugins/CRM1/users/view/'.$user_phone.'">['.$userID.']</a>';

                $txt = "گزارش خرابی لینک گروه\nعنوان کلاس : $course_title\nلینک خراب : $class_details_eitaaGroupLink_invite_link\nصفحه ویرایش در وردپرس: $link_edit\nکاربر گزارش دهنده : $user_link.";

                $this->TicketFunctions->sendEitaaMessage($txt, '9418951', 'html', 'false', '', 1, 23);
                $this->TicketFunctions->sendTelegramMessage($txt, '-1001985242148', 'html', 'true', '', 1, 23);

                return response()->json([
                    'result' => true,
                    'status' => true,
                    'code' => 200,
                    'msg' => '',
                    'token' => null,
                ]);
            }

            return response()->json([
                'status' => false,
                'code' => 200,
                'msg' => 'کلاس یافت نشد',
                'token' => null,
                'result' => null,
            ]);


        }

        return response()->json([
            'status' => false,
            'code' => 200,
            'msg' => 'لینک کلاس یافت نشد',
            'token' => null,
            'result' => null,
        ]);
    }

    public function delete_azmoon(Request $request, $userID, $courseID)
    {
        $azmoonEntries = AzmoonEntries::where('user_id', $userID)->where('azmoon_id', $request->azmoon_id)->first();
        if ($azmoonEntries) {
            $azmoonEntries->deleted_at = date('Y-m-d H:i:s');
            $azmoonEntries->save();

            return response()->json([
                'result' => true,
                'status' => true,
                'code' => 200,
                'msg' => '',
                'token' => null,
            ]);
        }

        return response()->json([
            'status' => false,
            'code' => 200,
            'msg' => 'آزمون یافت نشد',
            'token' => null,
            'result' => null,
        ]);
    }

}
