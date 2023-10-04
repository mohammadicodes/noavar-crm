<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Ticket\Functions as TicketFunctions;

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
            $class_details_eitaaGroupLink_invite_link = $class_details_eitaaGroupLink[0]->invite_link;

            $post_id = $class_details_eitaaGroupLink[0]->post_id;
            //telegram -1001985242148
            //eitaa 9418951

            //SELECT * FROM `fef_posts` WHERE `ID` = 43392766

            $course = \DB::select("SELECT * FROM `fef_posts` WHERE `ID` = ?", [$post_id]);

            if($course) {
                $course = $course[0];
                $course_title = $course->post_title;

                $link_edit = "https://noavarpub.com/wp-admin/post.php?post=$post_id&action=edit#class_details";

                $txt = "گزارش خرابی لینک گروه\n
                عنوان کلاس : $course_title\n
                لینک خراب : $class_details_eitaaGroupLink_invite_link\n
                صفحه ویرایش در وردپرس: $link_edit\n
                .";
    
                $this->TicketFunctions->sendEitaaMessage($txt, '9418951', '', 'false', '', 1, 23);
                $this->TicketFunctions->sendTelegramMessage($txt, '-1001985242148', '', 'false', '', 1, 23);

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

}