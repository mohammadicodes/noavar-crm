<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Repositories\Ticket\TicketRepository;
use App\Repositories\Ticket\ResponseRepository;
use Ticket\Functions as TicketFunctions;

class TicketController extends Controller
{
    use \Ticket\Traits\TicketStatus;

    public $TicketRepository = null;
    public $ResponseRepository = null;
    public $TicketFunctions = null;

    public function __construct()
    {
        $this->TicketRepository = app(TicketRepository::class);
        $this->ResponseRepository = app(ResponseRepository::class);
        $this->TicketFunctions = app(TicketFunctions::class);
    }

    public function insert(Request $request)
    {

        if (!isset($request->title, $request->desc, $request->mobile))
            return response()->json([
                'status' => false,
                'code' => 200,
                'msg' => 'پارامتر های title, desc, mobile باید ارسال شود',
                'token' => null,
                'result' => null
            ]);

        $date = new \DateTime(null, new \DateTimeZone('Asia/Tehran'));
        $time = $date->format('Y-m-d H:i:s');
        $sid = $request->has('department_id') ? $request->department_id : 2;

        $holidaysDate = new \App\Date\holidaysDate();

        $title = $request->title;
        $answer = str_replace(PHP_EOL,'<br>',$request->desc);
        $phoneNumber = $request->mobile;

        $device_type = $request->device_type ?? 'web';

        $user = $this->TicketFunctions->GetOrRegisterUserByMobileNumber($phoneNumber);

        $arr = array(
            'user_id' => $user->id,
            'category_id' => 2,
            'date' => $time,
            'title' => $title,
            'name' => $user->fn . ' ' . $user->ln,
            'course' => '',
            'tell' => $phoneNumber,
            'ticket_priority' => 'high',
            'ticket_type' => 'ticket',
            'user_visited' => 0,
            'device_type' => $device_type
        );

        $flg = 0;
        $this->TicketFunctions->Begin_Tr();
        $ar = $this->TicketFunctions->insert('ti_ticket', $arr);

        if (!$ar)
            $flg = 1;

        if ($flg == 0) {
            $id = $this->TicketFunctions->lastInsertID();

            $department_id = $this->TicketFunctions->GetDepartmentIdFromStateId($sid);
            if (isset($department_id)) {
                $js = json_encode(['type' => 'startDepartment', 'department_id' => $department_id]);
                $this->TicketFunctions->insert("ti_response", array("ticket_id" => $id, "date" => $time, "from_user_id" => $user->id, "answer" => $js, "from_state" => $sid, "to_state" => $sid));
            }

            $state_arr = [$sid, $sid];
            $next_state = $state_arr[1];

            $ar = $this->TicketFunctions->insert("ti_response", array("ticket_id" => $id, "date" => $time, "from_user_id" => $user->id, "answer" => $answer, "from_state" => $state_arr[0], "to_state" => $next_state));
            $rid = $this->TicketFunctions->lastInsertID();
            if (!$ar)
                $flg = 1;

            $res = $this->TicketFunctions->query("select * from ti_ticket_state where ticket_id={$id}")->fetchArray();
            if (empty($res))
                $ar = $this->TicketFunctions->insert("ti_ticket_state", array("ticket_id" => $id, "completed_state_id" => $state_arr[0], "date" => $time, "next_state" => $state_arr[1], "completed_states" => $state_arr[0]));
            else {
                $res = $this->TicketFunctions->query("select completed_states from ti_ticket_state where ticket_id=?", $id)->fetchArray();
                $old_states = $res['completed_states'];
                $ar = $this->TicketFunctions->update('ti_ticket_state', array("completed_state_id" => $state_arr[0], "date" => $time, "next_state" => $state_arr[1], "completed_states" => $old_states . "," . $state_arr[0]), "ticket_id={$id}");
            }
            if (!$ar)
                $flg = 1;

        }

        $result = $flg == 0 ? $id : '0';

        if ($flg == 0) {
            $statusSms = $holidaysDate->today() || date('H') >= 17 ? 6 : 1;

            $sms_params = [
                'tell' => $arr['tell'],
                'status' => $statusSms,
                'tid' => $id,
                'cid' => 2,
            ];

            $this->TicketFunctions->sendSmsForOperators($sid, $id);

            $this->TicketFunctions->sendTicketMessage($sms_params, 0, 23);

            $this->TicketFunctions->Commit();
        } else {
            $this->TicketFunctions->Rollback();

            return response()->json([
                'status' => false,
                'code' => 200,
                'msg' => 'خطا در ثبت تیکت، مجدد امتحان کنید',
                'token' => null,
                'result' => null
            ]);
        }

        return response()->json([
            'status' => true,
            'code' => 200,
            'msg' => 'نظر شما با موفقیت ثبت شد',
            'token' => null,
            'result' => $this->_ticketFormat($id, $title, 'Pending Review', $answer)
        ]);
    }

    public function all(Request $request, $userID)
    {
        $res = $this->TicketRepository->getListTickets($userID);

        if(count($res) == 0) {
            return response()->json([
                'status' => false,
                'code' => 200,
                'msg' => 'لیست تیکت های شما خالی می‌باشد',
                'token' => null,
                'result' => null
            ]);
        }
        $result = [];

        foreach ($res as $row) {
            $lastResponse = $this->ResponseRepository->getLastResponse($row->id);
            $result[] = $this->_ticketFormat($row->id, $row->title, $row->ticket_status, $lastResponse->answer);
        }

        return response()->json([
            'status' => true,
            'code' => 200,
            'msg' => '',
            'token' => null,
            'result' => $result
        ]);
    }

    private function _ticketFormat($id, $title, $ticket_status, $answer)
    {
        return [
            'id' => $id,
            'title' => $title,
            'status' => $this->textTicketStatus($ticket_status),
            'answer' => html_entity_decode($answer),
            'link' => "https://npub.ir/tk/?tid=$id"
        ];
    }
}
