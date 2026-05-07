<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Repositories\Ticket\TicketRepository;
use App\Repositories\Ticket\ResponseRepository;
use Noavarpub\Crm\lib\CrmFunctions;
use Ticket\Functions as TicketFunctions;
use Illuminate\Support\Facades\DB;
use App\Repositories\NoavarOnline\FaqRepository;
use App\Repositories\Ticket\StateRepository;
use App\Repositories\UserRepository;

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
        $this->FaqRepository = app(FaqRepository::class);
        $this->StateRepository = app(StateRepository::class);
        $this->UserRepository = app(UserRepository::class);
    }
    
    public function insert_notif(
        $userPhone
        , $notifTitle
        , $notifDescription
        , $departmentID = null
        , $no_answare = null
        , $senderUserId = null
        , $keywordsInUrlToMarkThisTicketAsSeen = null
    ){
        
        if( $departmentID == null ){
            $departmentID = 2; // واحد آی تی
        }
        
        if( $no_answare == null ){
            $no_answare = 1; // امکان پاسخ توسط کاربر نداشته باشد
        }
        
        if( $senderUserId == null ){
            $senderUserId = 57424; // آیدی کاربر ربات وبسایت
        }
        
        $request = new Request();
        $request->title = $notifTitle;
        $request->desc = $notifDescription;
        $request->mobile = $userPhone;
        $request->department_id = $departmentID;
        $request->notifDetails = [
            "senderUserId" => $senderUserId,
            "no_answare" => $no_answare,
            "keywordsInUrlToMarkThisTicketAsSeen" => $keywordsInUrlToMarkThisTicketAsSeen,
        ];
        // var_dump($request);
        
        $result = $this->insert($request);
        return $result;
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
        
        $isNotif = false;
        $no_answare = 0;
        $senderUserId = 0;
        $ticket_status = 'Pending Review';
        $comment = null;
        $last_user_comment = null;
        if( isset($request->notifDetails) ){
            $isNotif = true;
            
            if( isset($request->notifDetails["no_answare"]) ){
                $no_answare = $request->notifDetails["no_answare"];
            }
            
            if( isset($request->notifDetails["senderUserId"]) ){
                $senderUserId = $request->notifDetails["senderUserId"];
            }
            
            if( isset($request->notifDetails["keywordsInUrlToMarkThisTicketAsSeen"]) ){
                $keywordsInUrlToMarkThisTicketAsSeen = $request->notifDetails["keywordsInUrlToMarkThisTicketAsSeen"];
                
                if( $keywordsInUrlToMarkThisTicketAsSeen != "" ){
                    $comment = 'keywordsInUrlToMarkThisTicketAsSeen:'.$keywordsInUrlToMarkThisTicketAsSeen;
                    $last_user_comment = $senderUserId;
                }
                
            }
            
            $ticket_status = 'Group Send';
            
        }
        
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
            'device_type' => $device_type,
            'no_answare' => $no_answare,
            'ticket_status' => $ticket_status,
            'comment' => $comment,
            'last_user_comment' => $last_user_comment,
        );

        $flg = 0;
        $this->TicketFunctions->Begin_Tr();
        $ar = $this->TicketFunctions->insert('ti_ticket', $arr);

        if (!$ar)
            $flg = 1;

        if ($flg == 0) {
            $id = $this->TicketFunctions->lastInsertID();
            
            $from_user_id = $user->id;
            if( $isNotif === true && isset($senderUserId) ){
                $from_user_id = $senderUserId;
            }
            
            $department_id = $this->TicketFunctions->GetDepartmentIdFromStateId($sid);
            if (isset($department_id)) {
                $js = json_encode(['type' => 'startDepartment', 'department_id' => $department_id]);
                $this->TicketFunctions->insert("ti_response", array("ticket_id" => $id, "date" => $time, "from_user_id" => $from_user_id, "answer" => $js, "from_state" => $sid, "to_state" => $sid));
            }

            $state_arr = [$sid, $sid];
            $next_state = $state_arr[1];

            $ar = $this->TicketFunctions->insert("ti_response", array("ticket_id" => $id, "date" => $time, "from_user_id" => $from_user_id, "answer" => $answer, "from_state" => $state_arr[0], "to_state" => $next_state));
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
            
            if( $isNotif === false ){
                
                $statusSms = $holidaysDate->today() || date('H') >= 17 ? 6 : 1;
                $sms_params = [
                    'tell' => $arr['tell'],
                    'status' => $statusSms,
                    'tid' => $id,
                    'cid' => 2,
                ];
                $this->TicketFunctions->sendSmsForOperators($sid, $id);
                
                $this->TicketFunctions->sendTicketMessage($sms_params, 0, 23);
                
            }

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
            $skipSystemMessages = true;
            $lastResponse = $this->ResponseRepository->getLastResponse($row->id, $skipSystemMessages);
            $result[] = $this->_ticketFormat($row->id, $row->title, $row->ticket_status, strip_tags(html_entity_decode($lastResponse->answer)));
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
    
    public function search_frequently_asked_questions($search_query)
    {
        
        $response = $this->TicketRepository->searchFaq($search_query);
        return $response;
        
    }
    
    public function get_all_faq()
    {
        $response = $this->FaqRepository->getFaqTree();
        return $response;
    }
    
    public function closeTicker($ticket_id)
    {
        $response = $this->TicketRepository->changeTicketStatus($ticket_id ,$status = 'Closed');
        return $response;
    }
    
    /*public function ticketListTest(Request $request)
    {
        
        $validated = $request->validate([
            'user_id' => 'required|numeric',
            'page' =>  'required|numeric|min:1',
            'ticket_status' => 'nullable',
            'department' => 'nullable|numeric',
            'search_query' => 'nullable',
        ]);
        
        $user_id = $validated['user_id'];
        $current_page = $validated['page'] ?? 1;
        $ticket_status = $validated['ticket_status'] ?? null;
        $department_id = $validated['department'] ?? null;
        $q = $validated['search_query'] ?? '';
        $limit = 5;
        $offset = ($current_page - 1) * $limit;
        $status = $this->textTicketStatus($ticket_status);

        //$response = $this->TicketRepository->GetMyTicketsAndMyDepartmentTicketApi($user_id , [$department_id] , $offset , $limit , $ticket_status , $q );
        
        $response = $this->TicketRepository->getListOfTickets($user_id , $department_id , $offset , $limit , $ticket_status , $q);
        
        
        return $response;
        
    }*/
    
    public function insert_ticket(Request $request)
    {
        
        $course = 1;
        $priority = 1;
        $path = '';
        $user_id = (int) $request->header('X-User-ID');
        $date = new \DateTime(null, new \DateTimeZone('Asia/Tehran'));
        $time = $date->format('Y-m-d H:i:s');
        $no_answare = 0;
        $attachmentsData = [];
        
        $validated = $request->validate([
            'answer' => 'nullable|string',
            'category' => 'required|numeric',
            'desc' => 'required|string',
            'title' => 'required|string',
            'attachments.*' => 'nullable|file|mimes:jpg,png,zip,rar,pdf',
        ]);
        
        DB::beginTransaction();
        
        $insert_data_arr = array(
            'user_id' => $user_id,
            'category_id' => $validated['category'],
            'date' => $time,
            'title' => $validated['title'],
            'name' => $this->TicketRepository->GetUserTitle($user_id),
            'course' => $course,
            'tell' => $this->TicketRepository->GetUserMobile($user_id),
            'ticket_priority' => $priority ,
            'ticket_type' => 'ticket',
            'ticket_status' => 'Pending Review',
            'closed' => 0,
            'deleted' => 0,
            'faq' => 0,
            'user_visited' => 0,
            'no_answare' => $no_answare
        );
        
        $ticket_id = $this->TicketRepository->insertTicket($insert_data_arr);
        
        $department_info = $this->StateRepository->findById($validated['category']);
        
        $startDepartment_data_arr = array(
            'ticket_id' => $ticket_id,
            'date' => $time,
            'from_user_id' => $user_id,
            'answer' => json_encode(['type' => 'startDepartment', 'department_id' => $department_info['department_id']]),
            'from_state' => $validated['category'],
            'to_state' => $validated['category'],
        );
        
        $startDepartment_flag_id = $this->ResponseRepository->insertResponse($startDepartment_data_arr);
        
        $response_data_arr = array(
            'ticket_id' => $ticket_id,
            'date' => $time,
            'from_user_id' => $user_id,
            'answer' => $validated['desc'],
            'from_state' => $validated['category'],
            'to_state' => $validated['category'],
            'rate' => 0,
        );
        
        $response_id = $this->ResponseRepository->insertResponse($response_data_arr);
        
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $index => $file) {
                $filename = $file->getClientOriginalName();
                $fileExtension = strtolower($file->getClientOriginalExtension());
                $mimeType = $file->getClientMimeType();
                
                if (str_starts_with($mimeType, 'audio/')) {
                    $fileType = 'audio';
                } else {
                    $fileType = 'attach';
                }
                
                $structuredName = "{$fileType}/{$response_id}_{$index}";
                $path = $file->storeAs('uploads',"{$structuredName}.{$fileExtension}",'public');
                
                $attachmentsData[] = [
                    'ext' => $fileExtension,
                    'name' => $structuredName,
                ];
            }
        }
        
        DB::commit();
        
        return response()->json([
            'ticket_id' => $ticket_id,
            'startDepartment_flag_id' => $startDepartment_flag_id,
            'response_id' => $response_id,
            'attachmentsData' => $attachmentsData,
            'message' => 'ticket saved successfully',
            'code' => 201
        ]);

    }
    
    public function getTicket(Request $request , $ticket_id)
    {
        $validated = $request->validate([
            'user_id' => 'required|numeric',
        ]);
        
        $response = $this->TicketRepository->getTicketApi( $ticket_id , $validated['user_id'] );
        return $response;
    }
    
    public function rateTicket(Request $request , $ticket_id)
    {
        $validated = $request->validate([
            'rate' => 'required|numeric',
            'user_id' => 'required|numeric',
        ]);
        
        $response = $this->TicketRepository->setRateTicket( $validated['rate'] ,  $ticket_id , $validated['user_id']);

        return $response;
    }
    
    public function rateResponse(Request $request , $response_id)
    {
        $validated = $request->validate([
            'rate' => 'required|numeric',
            'user_id' => 'required|numeric',
        ]);
        
        $response = $this->TicketRepository->setRateResponse( $validated['rate'] , $response_id , $validated['user_id']);
        
        return $response;
    }
    
    public function updateResponse(Request $request , $response_id)
    {
        $validated = $request->validate([
            'answer' => 'required|string',
            'user_id' => 'required|numeric',
            'attachments.*' => 'nullable|file|mimes:jpg,png,zip,rar,pdf',
        ]);
        
        return $this->ResponseRepository->updateResponse($validated , $response_id);
    }
    
    public function deleteResponse(Request $request , $response_id)
    {
        $validated = $request->validate([
            'user_id' => 'required|numeric',
        ]);
        return $this->ResponseRepository->deleteResponseTicketApi($response_id , $validated['user_id']);
    }
    
    public function addResponse(Request $request , $ticket_id)
    {
        $validated = $request->validate([
            'answer' => 'required|string',
            'user_id' => 'required|numeric',
            'attachments.*' => 'nullable|file|mimes:jpg,png,zip,rar,pdf',
        ]);
        
        return $this->TicketRepository->insertResponse($validated , $ticket_id);
    }
    
    public function changeToUserVisited($ticket_id)
    {
        return $this->TicketRepository->changeToUserVisited($ticket_id);
    }
    
    public function acceptTicket(Request $request , $ticket_id)
    {
        $validated = $request->validate([
            'user_id' => 'required|numeric',
        ]);
        
        return $this->TicketRepository->takeOverTicket( $ticket_id , $validated['user_id'] );
    }

    public function markTicket(Request $request , $ticket_id)
    {
        $validated = $request->validate([
            'user_id' => 'required|numeric',
        ]);
        
        return $this->TicketRepository->markTicket($ticket_id , $validated['user_id']);
    }
    
    public function addTicketComment(Request $request , $ticket_id)
    {
        $validated = $request->validate([
            'user_id' => 'required|numeric',
            'comment' => 'required|string',
        ]);
        
        $this->TicketRepository->addTicketComment($validated , $ticket_id);
    }
    
    public function changeTicketDepartment(Request $request , $ticket_id)
    {
        $validated = $request->validate([
            'user_id' => 'required|numeric',
            'department_id' => 'required|numeric',
        ]);
        
        return $this->TicketRepository->changeTicketDepartment($validated , $ticket_id);
    }
    
    public function GetUsersIsForward(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|numeric',
        ]);
        
        return $this->TicketRepository->GetUsersIsForward($validated);
    }
    
    public function forwardTicketToUser(Request $request , $ticket_id)
    {
        $validated = $request->validate([
            'user_id' => 'required|numeric',
            'forward_user_id' => 'required|numeric',
        ]);
        
        return $this->TicketRepository->forwardTicketToUser($validated , $ticket_id);
    }
    
    public function ticketList(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|numeric',
            'page' =>  'required|numeric|min:1',
            'ticket_status' => 'nullable',
            'department' => 'nullable|numeric',
            'search_query' => 'nullable',
        ]);
        
        return $this->TicketRepository->ticketList($validated);
    }
    
    public function showTicketTest(Request $request , $ticket_id)
    {
        $validated = $request->validate([
            'user_id' => 'required|numeric',
        ]);
        
        $this->TicketRepository->showTicket($validated , $ticket_id);
    }
}