<?php
namespace Ticket;

use App\Repositories\Post\PostRepository;
use App\Repositories\Ticket\CategoryRepository;
use App\Repositories\Ticket\UserRepository;
use App\Repositories\Ticket\StateRepository;
use App\Repositories\Ticket\FaqRepository;
use App\Repositories\Ticket\TicketRepository;
use App\Repositories\Ticket\AttachRepository;
use App\Repositories\Ticket\ticketStateRepository;
use App\Repositories\Ticket\ResponseRepository;
use App\Repositories\Ticket\TypeRepository;
use App\Repositories\Ticket\DepartmentRepository;
use App\Repositories\Ticket\TakeOverRepository;
use App\Repositories\Ticket\MarkRepository;
use App\Repositories\Ticket\CommentRepository;

class Database
{

	public $connection;
	protected $query;
	protected $show_errors = true;
	protected $query_closed = true;
	public $query_count = 0;
	protected static $_instance = null;

	public function __construct()
	{
		if (session_status() === PHP_SESSION_NONE)
			session_start();

		require_once $_SERVER['DOCUMENT_ROOT'] . "/projects/ticket/config.php";

		$this->connection();
		if ($this->connection->connect_error) {
			$this->error('Failed to connect to MySQL - ' . $this->connection->connect_error);
		}

		$this->connection->set_charset(db_charset);
	}

	public static function instance(): ?Database
	{
		if (is_null(self::$_instance))
			self::$_instance = new self();
		return self::$_instance;
	}

	public function logMessage($message, $target = 'ticket.log'): bool
	{
		$date = new \DateTime(null, new \DateTimeZone('Asia/Tehran'));
		$time = $date->format('Y-m-d H:i:s');
		if (!is_string($message)) {
			$message = ' message type is ' . gettype($message) . ' AND serialized = ' . serialize($message);
		}

		return error_log(PHP_EOL . ' [' . $time . '] log => ' . $message, 3, $_SERVER['DOCUMENT_ROOT'] . '/projects/ticket/logs/' . $target);
	}

	public function connection()
	{
        $this->connection = new \mysqli(db_host, db_user,db_pass, db_name);
	}

	public function filter_value($val)
	{
		return trim(htmlentities($val, ENT_QUOTES, 'UTF-8'));
	}

	public function query($query)
	{
		if (!$this->query_closed) {
			$this->query->close();
		}
		if ($this->query = $this->connection->prepare($query)) {
			if (func_num_args() > 1) {
				$x = func_get_args();
				$args = array_slice($x, 1);
				$types = '';
				$args_ref = array();
				foreach ($args as $k => &$arg) {
					if (is_array($args[$k])) {
						foreach ($args[$k] as $j => &$a) {
							$types .= $this->_gettype($args[$k][$j]);
							$args_ref[] = &$a;
						}
					} else {
						$types .= $this->_gettype($args[$k]);
						$args_ref[] = &$arg;
					}
				}
				array_unshift($args_ref, $types);

				// echo json_encode($this->query);
				$q = preg_replace('!\s+!', ' ', $query);
				$q = str_replace('\n\r', ' ', $q);
				error_log(PHP_EOL . 'Log query [' . date('Y-m-d H:i:s') . '] = ' . json_encode([
					$q,
					$args_ref
				], 256), 3, $_SERVER['DOCUMENT_ROOT'] . '/projects/ticket/logs/queries.log');

				call_user_func_array(array($this->query, 'bind_param'), $args_ref);
			}

			$this->query->execute();
			if ($this->query->errno) {
				$this->error('Unable to process MySQL query (check your params) - ' . $this->query->error);
			}
			$this->query_closed = false;
			$this->query_count++;
		} else {
			$this->error('Unable to prepare MySQL statement (check your syntax) - ' . $this->connection->error);
		}

		return $this;
	}

	public function fetchAll($callback = null)
	{
		$params = array();
		$row = array();
		$meta = $this->query->result_metadata();
		while ($field = $meta->fetch_field()) {
			$params[] = &$row[$field->name];
		}
		call_user_func_array(array($this->query, 'bind_result'), $params);
		$result = array();
		while ($this->query->fetch()) {
			$r = array();
			foreach ($row as $key => $val) {
				$r[$key] = $val;
			}
			if ($callback != null && is_callable($callback)) {
				$value = call_user_func($callback, $r);
				if ($value == 'break') {
					break;
				}
			} else {
				$result[] = $r;
			}
		}
		$this->query->close();
		$this->query_closed = true;

		return $result;
	}

	public function fetchArray()
	{
		$params = array();
		$row = array();
		$meta = $this->query->result_metadata();
		while ($field = $meta->fetch_field()) {
			$params[] = &$row[$field->name];
		}
		call_user_func_array(array($this->query, 'bind_result'), $params);
		$result = array();
		while ($this->query->fetch()) {
			foreach ($row as $key => $val) {
				$result[$key] = $val;
			}
		}
		$this->query->close();
		$this->query_closed = true;

		return $result;
	}

	public function close()
	{
		return $this->connection->close();
	}

	public function numRows()
	{
		$this->query->store_result();

		return $this->query->num_rows;
	}

	public function affectedRows()
	{
		return $this->query->affected_rows;
	}

	public function lastInsertID()
	{
		return $this->connection->insert_id;
	}

	public function select($tb, $k, $v)
	{
		$res = $this->query("select * from {$tb} where {$k}=?", $v)->fetchArray();
		$numrows = $res->numRows();
		if ($numrows == 0) {
			return 0;
		} else {
			return $res;
		}
	}

	public function insert($tb, $arr)
	{
		$qm = '';
		$key = $val = [];
		foreach ($arr as $k => $v) {
			$key[] = $k;
			$val[] = $this->filter_value($v);
			$qm .= '?,';
		}

		$qm = substr($qm, 0, -1);
		$key_string = implode('`,`', $key);
		$sql = "INSERT INTO `$tb` (`$key_string`) VALUES ($qm)";
		self::logMessage('insert_query = ' . $sql . ' values ' . json_encode($val, 256 | 64));
		$this->query($sql, $val);
		if ($this->affectedRows() > 0) {
			return $this->lastInsertID();
		} else {
			$_SESSION['IID'] = 0;
		}

		return $this->affectedRows();
	}

	public function delete($tb, $k, $v)
	{
		$this->query("DELETE FROM {$tb} WHERE {$k}=?", $this->filter_value($v));

		return $this->affectedRows();
	}

	public function update($tb, $arr, $where)
	{
		// $db->update('titles',array('fn' => 'ali'),"`TID`='1'");
		$str = '';
		foreach ($arr as $k => $v) {
			$Val = $this->filter_value($v);
			$str .= "`$k` = '$Val',";
		}
		$str = substr($str, 0, -1);
		$where = $this->filter_value($where);
		$sql = "UPDATE `$tb` SET $str WHERE $where";
		$this->query($sql);

		return $this->affectedRows();
	}

	public function log($uid = null, $q = 0)
	{
		ob_start(); // Turn on output buffering
		//@system('ipconfig /all'); //Execute external program to display output
		//$mycom = ob_get_contents(); // Capture the output into a variable
		ob_clean(); // Clean (erase) the output buffer
		$findme = "Physical";
		//$pmac = strpos($mycom, $findme); // Find the position of Physical text
		//$mac = substr($mycom, ($pmac + 36), 17); // Get Physical Address
		if (!empty($_SERVER['HTTP_CLIENT_IP'])) //check ip from share internet
		{
			$ip = $_SERVER['HTTP_CLIENT_IP'];
		} elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) //to check ip is pass from proxy
		{
			$ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
		} else {
			$ip = $_SERVER['REMOTE_ADDR'];
		}
		//   if ($q == 0)
		//     $q = $this->query;
		$pos = strpos($q, 'UPDATE');
		if ($pos === false) {
			$pos = strpos($q, 'DELETE');
			if ($pos === false) {
				$type = substr($q, 0, 6);
			} else {
				$type = 'delete';
			}
		} else {
			$type = 'update';
		}

		if ($uid == null) {
			if (isset($_SESSION['UID'])) {
				$uid = $_SESSION['UID'];
			} else {
				$uid = 'Guest';
			}
		}

		$arr['Query'] = $q;
		$arr['IP'] = $ip;
		$local = getHostByName(getHostName());
		$arr['Local'] = $local;
		//$arr['MAC'] = $mac;
		$arr['User'] = $uid;
		$arr['Timestamp'] = time();
		$str = json_encode($arr);
		$data = array(
			'Type' => $type,
			'Query' => $q,
			'User' => $uid,
			'Net_IP' => $ip,
			'Local_IP' => $local,
			//'MAC' => $mac
		);
		$this->insert('log', $data);
	}

	public function error($error)
	{
		if ($this->show_errors)
			exit("DB Err" . $error);
	}

	private function _gettype($var)
	{
		$type = 'b';
		if (is_string($var))
			$type = 's';
		elseif (is_float($var))
			$type = 'd';
		elseif (is_int($var))
			$type = 'i';

		return $type;
	}

	public function GetItem($tb, $id = null)
	{
		return (isset($id)) ?
			getRecord($tb, 'id', $this->filter_value($id))->toArray() :
			getAllRecords($tb)->toArray();
	}

	public function Begin_Tr()
	{
		$this->connection->begin_transaction();
	}

	public function Rollback()
	{
		$this->connection->rollback();
	}

	public function Commit()
	{
		$this->connection->commit();
	}

	public function insertNewTicket($data)
	{
		$TicketCreateCommand = hydrate(new \App\Commands\TicketCreateCommand(), $data);
		return \App\Handlers\TicketCommandHandler::create($TicketCreateCommand);
	}

	public function RegisterUserWithPhoneNumber($mobile, $generated_otp_password = '7673')
	{
		$UserRepository = app(UserRepository::class);
		return $UserRepository->registerUserWithPhoneNumber($mobile, $generated_otp_password);
	}

	public function GetUser($user_id, $password = null)
	{
		$UserRepository = app(UserRepository::class);
		return $UserRepository->getUserModel($user_id);
	}

	public function GetUserByMobileNumber($phoneNumber)
	{
		$UserRepository = app(UserRepository::class);
		return $UserRepository->findByMobileNumber($phoneNumber);
	}

	public function GetOrRegisterUserByMobileNumber($phoneNumber)
	{
		$this->RegisterUserWithPhoneNumber($phoneNumber);
		return $this->GetUserByMobileNumber($phoneNumber);
	}

	public function GetUsers($page = 1, $perPage = 25)
	{
		$UserRepository = app(UserRepository::class);
		$page = $page == 0 ? 1 : $page;
		$fromLimit = ($page * $perPage) - $perPage;
		$total = $UserRepository->countUsers();
		$res = $UserRepository->getUsers($fromLimit, $perPage);
		$result = [];
		$result['items'] = $res;
		$result['paginate'] = ['totalCount' => $total, 'perPage' => $perPage];

		return $result;
	}

	public function GetUserTitle($user_id)
	{
		$UserRepository = app(UserRepository::class);
		$user = $UserRepository->findById($user_id);
		$user_title = '';
		if (isset($user)) {
			$user_title = $user->fn . ' ' . $user->ln;
			if (trim($user_title) == '') {
				$user_title = $user->mobile;
			}
		}

		return $user_title;
	}

	public function GetUserMobile($user_id)
	{
		$UserRepository = app(UserRepository::class);
		$user = $UserRepository->findById($user_id);
		return $user->mobile ?? '';
	}

	public function GetUsersIsForward()
	{
		$UserRepository = app(UserRepository::class);
		return collect($UserRepository->getUsersIsForward())->where('mobile', '!=', '');
	}

	public function setRateResponseTicket($rid, $rate)
	{
		$ResponseUpdateCommand = new \App\Commands\Ticket\ResponseUpdateCommand();
		$ResponseUpdateCommand->id = $rid;
		$ResponseUpdateCommand->rate = $rate;
		return \App\Handlers\Ticket\ResponseHandler::update($ResponseUpdateCommand);
	}

	public function setRateTicket($id, $rate)
	{
		$TicketUpdateCommand = new \App\Commands\TicketUpdateCommand();
		$TicketUpdateCommand->id = $id;
		$TicketUpdateCommand->rating_level = $rate;
		return \App\Handlers\Ticket\TicketHandler::update($TicketUpdateCommand);
	}

	public function addTicketForAdmin($title, $msg, $user_id, $isLateResponse = 0, $no_answare = 0)
	{
		$date = new \DateTime(null, new \DateTimeZone('Asia/Tehran'));
		$time = $date->format('Y-m-d H:i:s');

		$arr = array(
			'user_id' => $user_id,
			'category_id' => 2,
			'date' => $time,
			'title' => $title,
			'name' => $this->GetUserTitle($user_id),
			'course' => '',
			'tell' => $this->GetUserMobile($user_id),
			'ticket_priority' => 'low',
			'ticket_type' => 'ticket',
			'isLateResponse' => $isLateResponse,
			'no_answare' => $no_answare,
		);

		$this->Begin_Tr();
		$ar = $this->insert('ti_ticket', $arr);
		if ($ar) {
			$id = $this->lastInsertID();

			$state_arr = [3, 3];
			$next_state = $state_arr[1];

			$ar = $this->insert("ti_response", array("ticket_id" => $id, "date" => $time, "from_user_id" => $user_id, "answer" => $msg, "from_state" => $state_arr[0], "to_state" => $next_state));

			if ($ar) {
				$res = $this->query("select * from ti_ticket_state where ticket_id={$id}")->fetchArray();
				if (empty($res))
					$ar = $this->insert("ti_ticket_state", array("ticket_id" => $id, "completed_state_id" => $state_arr[0], "date" => $time, "next_state" => $state_arr[1], "completed_states" => $state_arr[0]));
				else {
					$res = $this->query("select completed_states from ti_ticket_state where ticket_id=?", $id)->fetchArray();
					$old_states = $res['completed_states'];
					$ar = $this->update('ti_ticket_state', array("completed_state_id" => $state_arr[0], "date" => $time, "next_state" => $state_arr[1], "completed_states" => $old_states . "," . $state_arr[0]), "ticket_id={$id}");
				}

				if ($ar) {
					$this->Commit();
					$this->sendSmsForOperators(3, $id);
					return true;
				}

			}

		}

		$this->Rollback();
		return false;
	}

	public function editAnswareTicketResponse($rid, $msg)
	{
		return $this->update('ti_response', ['answer' => $msg], "id = $rid");
	}

	public function GetUsersByDepartmentId($department_id)
	{
		$UserRepository = app(UserRepository::class);

		$department = $this->GetDepartment($department_id);

		return $UserRepository->getUsersByCapabilities($department['name']);
	}

	public function GetCategory($parent = null)
	{
		$parent = (isset($parent) && $this->filter_value($parent) == 'root') ? null : $parent;

		$ticketCategoryRepository = app(CategoryRepository::class);
		return $ticketCategoryRepository->findByParentId($parent)->toArray();
	}

	public function getStateById($sid)
	{
		$StateRepository = app(StateRepository::class);
		return $StateRepository->findById($sid);
	}

	public function GetState($id)
	{
		$ticketCategoryRepository = app(CategoryRepository::class);
		return $ticketCategoryRepository->getState($id);
	}

	public function GetStateByUserDempt()
	{
		$StateRepository = app(StateRepository::class);
		return $StateRepository->findByDepartmentId($_SESSION['Department'])->toArray();
	}

	public function GetFAQs()
	{
		$FaqRepository = app(FaqRepository::class);
		return $FaqRepository->all()->toArray();
	}

	public function GetFAQ($id)
	{
		$FaqRepository = app(FaqRepository::class);
		return $FaqRepository->getFaqByCategoryIdAndShowStatus($id)->toArray();
	}

	public function GetmyDeptFAQ()
	{
		$FaqRepository = app(FaqRepository::class);
		return $FaqRepository->getFaqByDepartment($_SESSION['Department'])->toArray();
	}

	public function GetStateTitle($id)
	{
		$StateRepository = app(StateRepository::class);
		return $StateRepository->getStateTitle($id);
	}

	public function checkUserHasDepartment($user_id, $department_id)
	{
		$UserRepository = app(UserRepository::class);
		return $UserRepository->checkUserDepartment($user_id, $department_id);
	}

	public function GetStateTitleAndDepartmentTitle($id)
	{
		$StateRepository = app(StateRepository::class);
		return $StateRepository->getStateAndDepartmentByStateId($id)->title;
	}

	public function GetMyTickets($page = 1, $perPage = 25, $ticket_status = null, $q = '')
	{
		$TicketRepository = app(TicketRepository::class);

		$page = $page == 0 ? 1 : $page;

		$offset = ($page * $perPage) - $perPage;

		if ($ticket_status == -1)
			$ticket_status = null;

		$countTickets = $TicketRepository->countTickets($_SESSION['UID'], $ticket_status, $q);

		$res['items'] = $TicketRepository->getTickets($_SESSION['UID'], $offset, $perPage, $ticket_status, $q)->toArray();
		$res['paginate'] = ['totalCount' => $countTickets, 'perPage' => $perPage];

		return $res;
	}

	public function getPost($id)
	{
		$PostRepository = app(PostRepository::class);

		return $PostRepository->findById($id);
	}

	public function getFaqTree()
	{
		$ol_list = $this->getPost(43437205)->post_content;

		$OlListParser = new \Utils\OlListParser();

		return $OlListParser->display_detail_list_function($ol_list);
	}

	public function GetMyTicketsAndMyDepartmentTicket($page = 1, $perPage = 25, $department_id = null, $ticket_status = null, $q = '')
	{
		$TicketRepository = app(TicketRepository::class);

		$page = $page == 0 ? 1 : $page;

		$offset = ($page * $perPage) - $perPage;

		$my_departments = $this->GetMyDepartment();

		if (isset($department_id))
			if (!in_array($department_id, $my_departments))
				$department_id = $my_departments;

		if ($ticket_status == -1)
			$ticket_status = null;

		$department_ids = $department_id > 0 ? $department_id : $my_departments;

		$countTickets = $TicketRepository->countGetMyTicketsAndMyDepartmentTicket($_SESSION['UID'], (array) $department_ids, $ticket_status, $q);

		$res = [];

		$res['items'] = $TicketRepository->GetMyTicketsAndMyDepartmentTicket($_SESSION['UID'], (array) $department_ids, $offset, $perPage, $ticket_status, $q)->toArray();
		$res['paginate'] = ['totalCount' => $countTickets, 'perPage' => $perPage];

		return $res;
	}

	public function countOpenTicket()
	{
		$TicketRepository = app(TicketRepository::class);
		return $TicketRepository->countOpenTicket($_SESSION['UID']);
	}

	public function countReviewingTicket()
	{
		$TicketRepository = app(TicketRepository::class);
		return $TicketRepository->countReviewingTicket($_SESSION['UID']);
	}

	public function updateTicketVisited($ticket, $isVisited = true)
	{
		$TicketUpdateCommand = hydrate(new \App\Commands\TicketUpdateCommand(), $ticket);
		return \App\Handlers\TicketCommandHandler::updateTicketVisited($TicketUpdateCommand, $isVisited);
	}

	public function GetOperatorName($user_id)
	{
		if ($this->checkAdmin())
			return $this->GetUserTitle($user_id);

		if ($this->checkAdmin($user_id))
			return $this->checkUserDepartment($user_id, ['ticket_management']) ? 'مدیریت' : "پشتیبان $user_id";
		else
			return $this->GetUserTitle($user_id);

	}

	public function setTicketMark($tid)
	{
		$MarkRepository = app(MarkRepository::class);
		$ticket = $MarkRepository->findByUserIdAndTicketId($_SESSION['UID'], $tid);
		if (isset($ticket)) {

			$MarkUpdateCommand = new \App\Commands\Ticket\MarkUpdateCommand();
			$MarkUpdateCommand->user_id = $_SESSION['UID'];
			$MarkUpdateCommand->ticket_id = $tid;

			return \App\Handlers\Ticket\MarkHandler::delete($MarkUpdateCommand);
		} else {
			$MarkCreateCommand = new \App\Commands\Ticket\MarkCreateCommand();
			$MarkCreateCommand->user_id = $_SESSION['UID'];
			$MarkCreateCommand->ticket_id = $tid;

			return \App\Handlers\Ticket\MarkHandler::create($MarkCreateCommand);
		}
	}

	public function GetAllTickets()
	{
		$TicketRepository = app(TicketRepository::class);
		return $TicketRepository->getAllTickets()->toArray();
	}

	public function GetResponseAttaches($rid)
	{
		$AttachRepository = app(AttachRepository::class);

		$data = $AttachRepository->getAttachByResponseId($rid)->toArray();

		$res = array_map(function ($v) {
			if (strstr($v['name'], "/"))
				$v['file'] = explode("/", $v['name'])[1];
			return $v;
		}, $data);

		return $res;
	}

	public function isHaveDisLike($tid)
	{
		$ResponseRepository = app(ResponseRepository::class);

		$ticketResponses = $ResponseRepository->getTicketResponses($tid);

		return $ticketResponses->where('rate', '-1')->count() > 0;
	}

	public function isHaveLike($tid)
	{
		$ResponseRepository = app(ResponseRepository::class);

		$ticketResponses = $ResponseRepository->getTicketResponses($tid);

		return $ticketResponses->where('rate', '1')->count() > 0;
	}

	public function GetMyDepartment($uid = null)
	{
		$UserRepository = app(UserRepository::class);

		$uid = isset($uid) ? $uid : $_SESSION['UID'];

		if ($this->checkUserDepartment($uid, ['ticket_administrator'])) {
			return $this->GetDepartmentsJustID();
		}

		$user = $UserRepository->findById($uid);

		$result = $user->department_id ?? 10;

		return (array) $result;
	}

	public function GetMyDepartmentWithTitle($uid = null)
	{
		$departments = $this->GetMyDepartment($uid);

		$myDepartments = collect(array_map(function ($item) {
			return [
				'id' => $item,
				'title' => trim($this->GetDepartmentTitleById($item))
			];
		}, $departments));

		return $myDepartments->sortByDesc('title');
	}

	public function getTakeOversTicket($tid)
	{
		$takeOverRepository = app(TakeOverRepository::class);
		return $takeOverRepository->findByTicketId($tid);
	}

	public function getLastTakeOverTicket($tid)
	{
		return $this->getTakeOversTicket($tid)->last() ?? null;
	}

	public function getLastUserTakeOverTicket($tid)
	{
		return $this->getLastTakeOverTicket($tid)->user ?? null;
	}

	public function changeTicketStatus($tid, $status, $sms_status = 1): void
	{
		$TicketUpdateCommand = new \App\Commands\TicketUpdateCommand();
		$TicketUpdateCommand->id = $tid;
		$TicketUpdateCommand->ticket_status = $status;

		\App\Handlers\Ticket\TicketHandler::update($TicketUpdateCommand);

		if ($status == "Reviewing") {
			$TakeOverCommand = new \App\Commands\Ticket\TakeOverCommand();
			$TakeOverCommand->ticket_id = $tid;
			$TakeOverCommand->user_id = $_SESSION['UID'];
			$TakeOverCommand->created_at = date('Y-m-d H:i:s');

			\App\Handlers\Ticket\TakeOverHandler::create($TakeOverCommand);
		}

		// if ($sms_status > 0) {
		// 	$thisTicket = $this->GetTicket($tid);

		// 	$sms_params = [
		// 		'tell' => $thisTicket['user_mobile'],
		// 		'status' => $sms_status,
		// 		'tid' => $tid,
		// 		'cid' => $thisTicket['category_id']
		// 	];

		// 	$this->sendTicketMessage($sms_params, 9, 22);
		// }
	}

	public function checkUserNormal()
	{
		$department_id = $this->GetMyDepartment();
		if (count($department_id) > 1)
			return false;

		if ($department_id[0] == 10)
			return true;

		return false;
	}

	public function checkAdmin($user_id = null)
	{
		if (!isset($user_id))
			$user_id = $_SESSION['UID'];

		$UserRepository = app(\App\Repositories\UserRepository::class);

		foreach ((array) $user_id as $id) {
			if (!$UserRepository->checkUserHasAccessTo(['ticket_administrator', 'ticket_management', 'ticket_fanni', 'ticket_pakhsh', 'ticket_classes'], false, $id))
				return false;
		}
		return true;
	}

	public function checkUserDepartment($user_id = null, $departments = ['ticket_management'])
	{
		if (!isset($user_id))
			$user_id = $_SESSION['UID'];

		$UserRepository = app(\App\Repositories\UserRepository::class);
		return $UserRepository->checkUserHasAccessTo($departments, false, $user_id);
	}

	public function GetTicketState($tid)
	{
		$ticketStateRepository = app(ticketStateRepository::class);
		return $ticketStateRepository->findByTicketId($tid)->toArray();
	}

	public function GetAllTicketStateByTicketId($tid)
	{
		$ticketStateRepository = app(ticketStateRepository::class);
		return arrayObjectsToArrays($ticketStateRepository->getAllTicketStateByTicketId($tid)->toArray());
	}

	public function GetTicket($tid)
	{
		$TicketRepository = app(TicketRepository::class);
		return $TicketRepository->getTicket($tid);
	}

	public function GetLastResponse($tid)
	{
		$ResponseRepository = app(ResponseRepository::class);
		$data = $ResponseRepository->getLastResponse($tid);

		return $data ? $data->toArray() : null;
	}

	public function GetLastResponseWithDeleteds($tid)
	{
		$ResponseRepository = app(ResponseRepository::class);
		$lastResponse = $ResponseRepository->getLastResponseWithDeleteds($tid);
		return $lastResponse[0] ?? null;
	}

	public function GetResponseTicket($rid)
	{
		$ResponseRepository = app(ResponseRepository::class);
		return $ResponseRepository->findById($rid)->toArray() ?? null;
	}

	public function GetCountResponseTicket($tid)
	{
		$ResponseRepository = app(ResponseRepository::class);
		return $ResponseRepository->getCountTicketResponsesByTicketId($tid);
	}

	public function deleteResponseTicket($rid)
	{
		$ResponseRepository = app(ResponseRepository::class);
		return $ResponseRepository->deleteResponseTicket($rid);
	}

	public function deleteTicket($tid)
	{
        $TicketUpdateCommand = new \App\Commands\TicketUpdateCommand();
        $TicketUpdateCommand->id = $tid;
		return \App\Handlers\TicketCommandHandler::ticketDelete($TicketUpdateCommand);
	}

	public function GetResponse($tid)
	{
		$ResponseRepository = app(ResponseRepository::class);
		return arrayObjectsToArrays($ResponseRepository->getTicketResponses($tid)->toArray());
	}

	public function GetStateDepartment($sid)
	{
		$StateRepository = app(StateRepository::class);
		return $StateRepository->getStateDepartment($sid);
	}

	public function GetUserState($user_id)
	{
		$StateRepository = app(StateRepository::class);
		return $StateRepository->getStateIdByUserId($user_id)->id ?? null;
	}

	public function TaskResponsible()
	{
		$UserRepository = app(UserRepository::class);
		$user = $UserRepository->checkUserDepartment($_SESSION['UID'], 10);

		if (isset($user))
			return true;

		return false;
	}

	public function GetDepartmentIdFromStateId($sid)
	{
		$StateRepository = app(StateRepository::class);
		return $StateRepository->findById($sid)->department_id ?? null;
	}

	public function changeDepartmentTicket($tid, $department_id)
	{
		$StateRepository = app(StateRepository::class);
		$state_id = $StateRepository->findByDepartmentId($department_id)->id;

		$ticketStateRepository = app(ticketStateRepository::class);
		$ticketState = $ticketStateRepository->findByTicketId($tid);

		$ticketStateUpdateCommand = new \App\Commands\Ticket\ticketStateUpdateCommand();
		$ticketStateUpdateCommand->id = $ticketState->id;
		$ticketStateUpdateCommand->ticket_id = $tid;
		$ticketStateUpdateCommand->completed_state_id = $state_id;

		$this->sendSmsForOperators($state_id, $tid, "تیکت جدید به این دپارتمان ارجاع شده است", false);

		if ($ticketState->completed_states != $ticketState->completed_state_id) {
			$ticketStateUpdateCommand->completed_states = $ticketState->completed_states . ',' . $ticketState->completed_state_id;
		}

		\App\Handlers\Ticket\ticketStateHandler::update($ticketStateUpdateCommand);

		$js = json_encode(['type' => 'changeDepartment', 'department_id' => $department_id]);
		return $this->addTicketJson($tid, $js, $state_id);
	}

	public function addTicketJson($tid, $json, $state_id = 7, $user_id = null)
	{
		$user_id = $user_id ?? $_SESSION['UID'];
		$ResponseCreateCommand = new \App\Commands\Ticket\ResponseCreateCommand();
		$ResponseCreateCommand->ticket_id = $tid;
		$ResponseCreateCommand->date = date('Y-m-d H:i:s');
		$ResponseCreateCommand->from_user_id = $user_id;
		$ResponseCreateCommand->answer = $json;
		$ResponseCreateCommand->from_state = 7;
		$ResponseCreateCommand->to_state = $state_id;
		$ResponseCreateCommand->rate = 0;
		return \App\Handlers\Ticket\ResponseHandler::create($ResponseCreateCommand);
	}

	public function changeUserToTicket($tid, $user_id)
	{
		$TicketUpdateCommand = new \App\Commands\TicketUpdateCommand();

		$TicketUpdateCommand->id = $tid;
		$TicketUpdateCommand->to_user_id = $user_id;

		$ticketStateRepository = app(ticketStateRepository::class);
		$state_id = $ticketStateRepository->findByTicketId($tid, false)->completed_state_id;

		$userTitle = $this->GetUserTitle($user_id);
		if ($userTitle) {
			$this->sendSmsForOperators($state_id, $tid, "تیکت زیر به $userTitle ارجاع شده است: \nhttps://npub.ir/tk/?tid=".$tid."", false);
		}

		$thisUser = $this->GetUser($user_id);
		$thisTicket = $this->GetTicket($tid);

		// if ($thisUser && $thisTicket) {
		// 	$sms_params = [
		// 		'tell' => $thisUser['Mobile'],
		// 		'status' => 7,
		// 		'tid' => $tid,
		// 		'cid' => $thisTicket['category_id']
		// 	];

		// 	$this->sendTicketMessage($sms_params, 7, 22);
		// }

		return \App\Handlers\Ticket\TicketHandler::update($TicketUpdateCommand);
	}

	public function get_chain($arr)
	{
		/* $arr = [id, title, parent_id]; */
		$str[] = $arr['title'];
		$parent = $arr['parent_id'];
		while ($parent != null) {
			$res = $this->GetCategorie($parent);
			$str[] = $res['title'];
			$parent = $res['parent_id'];
		}

		return implode(' > ', array_reverse($str));
	}

	public function GetCategoryChain()
	{
		$CategoryRepository = app(CategoryRepository::class);
		$arr = array();
		$res = $CategoryRepository->getCategoriesByParentIdIsNull()->toArray();

		foreach ($res as $v)
			$arr[] = array('id' => $v['id'], 'title' => $v['title']);

		$res = $CategoryRepository->getCategoriesByParentIdIsNotNull()->toArray(); foreach ($res as $v)
			$arr[] = array('id' => $v['id'], 'title' => $this->get_chain($v));

		return $arr;
	}

	public function GetTypes()
	{
		$TypeRepository = app(TypeRepository::class);
		return $TypeRepository->all()->toArray();
	}

	public function GetUserTypeTitle($user_id)
	{
		$UserRepository = app(UserRepository::class);
		$user = $UserRepository->findById($user_id);

		$TypeRepository = app(TypeRepository::class);
		return $TypeRepository->findById($user->type_id)->title;
	}

	public function getDescriptionState($sid)
	{
		$StateRepository = app(StateRepository::class);
		return $StateRepository->getDescriptionState($sid);
	}

	public function GetDepartmentTitleByUserId($user_id)
	{
		$UserRepository = app(UserRepository::class);
		$user = $UserRepository->findById($user_id);

		$DepartmentRepository = app(DepartmentRepository::class);
		return $DepartmentRepository->getTitleById($user->department_id);
	}

	public function GetDepartmentTitleById($id)
	{
		$DepartmentRepository = app(DepartmentRepository::class);
		return $DepartmentRepository->getTitleById($id);
	}

	public function GetDepartment($id)
	{
		$DepartmentRepository = app(DepartmentRepository::class);
		return $DepartmentRepository->findById($id)->toArray();
	}

	public function GetDepartments()
	{
		$DepartmentRepository = app(DepartmentRepository::class);
		return $DepartmentRepository->all()->sortByDesc('title')->toArray();
	}

	public function GetStateByDepartments()
	{
		$StateRepository = app(StateRepository::class);
		return $StateRepository->getStateByDepartments()->sortByDesc('title')->toArray();
	}

	public function GetDepartmentsJustID()
	{
		$DepartmentRepository = app(DepartmentRepository::class);
		return $DepartmentRepository->all()->sortByDesc('title')->pluck('id')->toArray();
	}

	public function GetRecord($tb, $id)
	{
		$table = $this->filter_value($tb);
		$id = $this->filter_value($id);

		return (array) getRecord($table, 'id', $id);
	}

	public function GetAllRecords($tb)
	{
		return getAllRecords($this->filter_value($tb))->toArray();
	}

	public function GetCategorie($id)
	{
		$CategoryRepository = app(CategoryRepository::class);
		return $CategoryRepository->findById($this->filter_value($id))->toArray();
	}

	public function GetCategories($id = null)
	{
		$CategoryRepository = app(CategoryRepository::class);

		if (isset($id))
			return $CategoryRepository->findById($this->filter_value($id))->toArray();
		else
			return $CategoryRepository->getCategoriesWithParent()->toArray();
	}

	public function GetParent($id)
	{
		$CategoryRepository = app(CategoryRepository::class);
		$id = $this->filter_value($id);
		return $CategoryRepository->getParentId($id);
	}

	public function GetAllCategoryParent()
	{
		$CategoryRepository = app(CategoryRepository::class);
		return $CategoryRepository->getCategoriesWithParent()->toArray();
	}

	public function GetMyCategoryParent($state_id)
	{
		$CategoryRepository = app(CategoryRepository::class);
		return $CategoryRepository->getCategoriesByState($state_id)->toArray();
	}

	public function fetchStates(string $stateStr)
	{
		$stateIds = explode(',', $stateStr);
		$stateTitles = array_map(function ($id) {
			return $this->getStateTitle($id);
		}, $stateIds);

		return implode(', ', $stateTitles);
	}

	public function GetCustomState($id)
	{
		$TicketRepository = app(TicketRepository::class);
		return $TicketRepository->getCustomState($id);
	}

	public function GetCompletedStates($tid)
	{
		$ticketStateRepository = app(ticketStateRepository::class);
		return $ticketStateRepository->getCompletedStates($tid);
	}

	public function closeTicket($tid)
	{
		$this->sendPmCloseTicket($tid);
		return $this->changeTicketStatus($tid, 'Closed', 0);
	}

	public function sendPmCloseTicket($tid, $userId = null)
	{
		$userId = $userId ?? $_SESSION['UID'];
		$lastResponseTicket = $this->GetLastResponseWithDeleteds($tid);
		if(isset($lastResponseTicket)) {
			if(isJson($lastResponseTicket->answer)) {
				$js = json_decode(html_entity_decode($lastResponseTicket->answer));
				if($js->type != 'closeTicket') {
					$this->addPmCloseTicket($tid, $userId);
				}
			} else {
				$this->addPmCloseTicket($tid, $userId);
			}
		}
	}

	public function addPmCloseTicket($tid, $userId)
	{
		$js = json_encode(['type' => 'closeTicket', 'userId' => $userId]);
		$this->addTicketJson($tid, $js);
	}

	public function addCommentTicket($tid, $msg, $user_id)
	{
		$TicketUpdateCommand = new \App\Commands\TicketUpdateCommand();
		$TicketUpdateCommand->id = $tid;
		$TicketUpdateCommand->comment = $msg;
		$TicketUpdateCommand->last_user_comment = $user_id;

		\App\Handlers\Ticket\TicketHandler::update($TicketUpdateCommand);

		$this->changeTicketStatus($tid, 'Pending Review', 0);

		$CommentCreateCommand = new \App\Commands\Ticket\CommentCreateCommand();
		$CommentCreateCommand->ticket_id = $tid;
		$CommentCreateCommand->user_id = $user_id;
		$CommentCreateCommand->content = $msg;

		return \App\Handlers\Ticket\CommentHandler::create($CommentCreateCommand);
	}

	public function getCommentsTicket($tid)
	{
		$CommentRepository = app(CommentRepository::class);

		$commentsTicketList = $CommentRepository->getCommentsTicket($tid)->toArray();

		foreach ($commentsTicketList as &$row)
			$row['user_name'] = $this->GetUserTitle($row['user_id']);

		return $commentsTicketList;
	}

	public function serAverageResponseTicket($tid, $average_response)
	{
		$TicketUpdateCommand = new \App\Commands\TicketUpdateCommand();
		$TicketUpdateCommand->id = $tid;
		$TicketUpdateCommand->average_response = $average_response;

		return \App\Handlers\Ticket\TicketHandler::update($TicketUpdateCommand);
	}

	public function oneDayAgo() {
		return \DB::select('SELECT DATE_SUB(NOW(), INTERVAL 1 DAY) as oneDayAgo')[0]->oneDayAgo;
	}

	public function close_ticket_after_user_not_response_2_days()
	{
		return \App\Handlers\TicketCommandHandler::closeTicketsOlderThanDate($this->oneDayAgo(), function($ticket){
			$this->sendPmCloseTicket($ticket->id, 0);
		});
	}

	public function forwardTicketToManagmentWhenReplayAfter24Hours($forceRun = false)
	{
	    if( $forceRun === false ){
	        return true;
	    }

		$ResponseRepository = app(ResponseRepository::class);
		$responseAfter24To48Hours = $ResponseRepository->getResponseAfter24Hours();

        // var_dump(count($responseAfter24To48Hours));exit;

		foreach ($responseAfter24To48Hours as $row) {
			$response_id = $row->id;
			$ticket_id = $row->ticket_id;
			$user_id = $row->from_user_id;

			$thisTicket = $this->GetTicket($ticket_id);
			if(isJson($row->answer) || $thisTicket['user_id'] != $user_id || $thisTicket['ticket_status'] != 'Pending Review') continue;

			$department = $this->GetStateTitle($row->to_state);

			$ForwardCreateCommand = new \App\Commands\Ticket\ForwardCreateCommand();
			$ForwardCreateCommand->ticket_id = $ticket_id;
			$ForwardCreateCommand->response_id = $response_id;
			\App\Handlers\Ticket\ForwardHandler::create($ForwardCreateCommand);

			$html = "در بازه زمانی 24 ساعت گذشته تیکت شماره <a target='_blank' href='/projects/ticket/show-ticket.php?Show_Ticket=$ticket_id&showResponse=$response_id'>$ticket_id</a> ، از سمت واحد $department ،هنوز پاسخ داده شده . لطفا بررسی نمایید<br>";
			$ticketTitle = "دیر پاسخ دادن تیکت $ticket_id";

// 			echo $ticketTitle.'<br>';

			$this->addTicketForAdmin($ticketTitle, $html, $user_id, 1, 1);
		}
	}

	function storeAssignTicketsToUsers($data)
	{
		$this->insert('ti_assign_tickets_to_user', $data);
	}

	public function searchEmployees($keyword, $isTeacher = false, $limit = 30, $isArray = true)
	{
		$UserRepository = app(UserRepository::class);
		$searchUsersByKeyword = $UserRepository->searchUsersByKeyword($keyword, $limit);

		if ($isTeacher)
			$searchUsersByKeyword->where('department_id', 8);

		return $isArray ? $searchUsersByKeyword->toArray() : $searchUsersByKeyword;
	}

	function checkAssignTicketCanAnswer($ticket_id)
	{
		$TicketRepository = app(TicketRepository::class);
		$AssignTicketsToUser = $TicketRepository->getAssignTicketsToUserByTicketId($ticket_id, $_SESSION['UID']);

		if ($AssignTicketsToUser->isEmpty())
			return false;

		return true;
	}

	public function GetMyRelatedTickets($page = 1, $isAnswer = 0, $isClosed = 0, $perPage = 25)
	{

		$ResponseRepository = app(ResponseRepository::class);

		$page = $page == 0 ? 1 : $page;

		$fromLimit = ($page * $perPage) - $perPage;

		$department_id = $this->GetMyDepartment();

		$resCount = $ResponseRepository->countResponses($department_id, $isClosed);

		$result = $ResponseRepository->getTicketsResponses($isClosed, $department_id, $fromLimit, $perPage);

		$result = arrayObjectsToArrays($result);

		$res = [];
		$res['items'] = $result;
		$res['paginate'] = ['totalCount' => $resCount, 'perPage' => $perPage];

		return $res;

	}

	public function GetRefferedTickets()
	{
		$ResponseRepository = app(ResponseRepository::class);

		$department_id = $this->GetMyDepartment();

		$result = $ResponseRepository->GetRefferedTickets($department_id);

		$result = arrayObjectsToArrays($result);

		return $result;
	}

	public function GetAssignedTickets2CurrentUser($page = 1, $isAnswer = 0, $perPage = 25)
	{
		$ResponseRepository = app(ResponseRepository::class);

		$page = $page == 0 ? 1 : $page;

		$fromLimit = ($page * $perPage) - $perPage;

		$department_id = $this->GetMyDepartment();

		$resCount = $ResponseRepository->countResponses($department_id);

		$result = $ResponseRepository->getTicketsResponses(1, $department_id, $fromLimit, $perPage);

		$result = arrayObjectsToArrays($result);

		$res = [];
		$res['items'] = $result;
		$res['paginate'] = ['totalCount' => $resCount, 'perPage' => $perPage];

		return $res;
	}

	public function searchFaq(string $q): array
	{
		$stopWords = ['و', 'در', 'به', 'از', 'که', 'با', 'کی', 'برای', 'یا', 'بود', 'هست', 'نیست', 'اما', 'باید', 'اگر', 'تا', 'چون', 'زیرا', 'هر', 'تمام', 'بعضی', 'همه', 'این', 'آن', 'باشد', 'شد', 'شود', 'میشه', 'شده', 'شدن', 'خواهد', 'دارد', 'داشته', 'داشتن', 'داشت', 'ندارد', 'نداشته', 'نداشتن', 'نداشت', 'کند', 'کرد', 'می‌کند', 'می‌کرد', 'کرده', 'کنید', 'می‌کنید', 'می‌کنم', 'می‌کنیم', 'می‌کنند', 'می‌شود', 'می‌شد', 'شده‌است', 'می‌شدند', 'است', 'هستند', 'بوده', 'خواهند', 'باشند', 'خواهید', 'خواهم', 'خواهیم', 'خواهند', 'من', 'تو', 'او', 'ما', 'شما', 'آنها', 'خود', 'خودت', 'خودش', 'خودمان', 'خودتان', 'خودشان', 'همین', 'همان', 'همه', 'بعضی', 'بعضاً', 'هیچ', 'می'];
		$q = str_replace(['،', ':', '!', '؟', '?', '/', '\\', '|'], '', trim($q));
		$regexp = explode(' ', $q);
		$regexpArray = array_filter($regexp, function ($item) use ($stopWords) {
			if (in_array($item, $stopWords))
				return false;
			return true;
		});
		$regexp = join('|', $regexpArray);

		$FaqRepository = app(\App\Repositories\NoavarOnline\FaqRepository::class);
		$faqs = $FaqRepository->regexpByQuestionAndAnswer($regexp);

		if ($faqs->count() == 0)
			return [];

		foreach ($faqs as &$faq) {
			$scoreQuestion = $this->_similarityScore($regexp, $faq->question, 2, $faq, 'question');
			$scoreAnswer = $this->_similarityScore($regexp, $faq->answer, 1, $faq, 'answer');
			$sumScore = $scoreQuestion + $scoreAnswer;
			$faq->score = $sumScore;

			if (strpos($faq->question, $q) !== false)
				$faq->score += 10;
			if (strpos($faq->answer, $q) !== false)
				$faq->score += 9;

			// 	// $faq->question .= " - <span style='color:green'>امتیاز نهایی : $faq->score</span>";
		}

		$minScore = count($regexpArray);

		return $faqs->where('score', '>=', $minScore)->sortByDesc('score')->values()->slice(0, 5)->toArray();
	}

	private function _similarityScore($query, $record, $sumScore = 1, &$faq, $field)
	{
		preg_match_all("/($query)/i", $record, $matches, PREG_SET_ORDER, 0);

		$count = 0;
		foreach ($matches as $match) {
			$word = $match[0];
			if ($word == '')
				continue;

			$count += count($match) - 1;
			// $faq->{$field} .= "<span style='color:red'>{$word}:{$count}</span> |";
		}

		return $count == 0 ? 0 : $count * $sumScore;
	}

	public function ticketChangeState($tid, $state, $answer, $category, $time, $isFirst = true)
	{
		$requests = func_get_args();
		error_log(PHP_EOL . ' [' . $time . '] log => ' . json_encode($requests, 256), 3, $_SERVER['DOCUMENT_ROOT'] . '/projects/ticket/logs/changeState.log');

		$flg = 0;
		$status = 1;
		$this->Begin_Tr();
		$new_state = $state;

		if ($category == '0') {
			$res = $this->query("select custom_category_states from ti_ticket where id=?", $tid)->fetchArray();
			$state = $res['custom_category_states'];
		} else {
			$res = $this->query("select states from ti_category where id=?", $category)->fetchArray();
			$state = $res['states'];
		}
		$state_arr = explode(",", $state);

		$res = $this->query("select next_state,completed_states from ti_ticket_state where ticket_id=?", $tid)->fetchArray();
		$completed = $res['next_state'];
		$completed_states = $res['completed_states'];

		$position = array_search($completed, $state_arr);
		array_splice($state_arr, $position + 1, 0, $new_state);
		$state = implode(",", $state_arr);
		$ar = 1;
		$this->logMessage(json_encode([
			'state' => $state,
			'position' => $position,
			'res' => $res,
			'complete' => $completed,
			'ar' => $ar
		], 256), 'changeState.log');
		if ($isFirst) {
			// $ar = $this->update('ti_ticket_state', array(
			// 	"completed_state_id" => $completed,
			// 	"date" => $time,
			// 	"next_state" => $new_state,
			// 	"completed_states" => $completed_states . "," . $completed
			// ), "ticket_id={$tid}");
			// $this->logMessage(json_encode(['new_ar' => $ar], 256), 'changeState.log');
		}

		// if ($ar != 1) {
		// $flg = 1;
		// $status = 2;
		// }

		$this->logMessage('after ticket_state update ' . json_encode([
			'flg' => $flg,
			'ar' => $ar
		], 256), 'changeState.log');
		//	$new_response_array =
//		array("ticket_id" => $tid, "from_user_id" => $_SESSION['UID'], "answer" => $answer, "from_state" => $completed, "to_state" =>$new_state);
//	$ar = $this->newResponse( array(
//		"ticket_id"    => $tid,
//		"from_user_id" => $_SESSION['UID'],
//		"content"      => $answer,
//		"from_state"   => $completed,
//		"to_state"     => $new_state
//	) );
		$to_state = !empty($new_state) ? $new_state : $state;
		$arr = array(
			"ticket_id" => $tid,
			"from_user_id" => $_SESSION['UID'],
			"answer" => $answer,
			"from_state" => $completed,
			"to_state" => $to_state
		);
		$this->logMessage('arr for insert in changeState method ' . json_encode($arr, 256 | 64), 'changeState.log');
		$ar = $this->insert("ti_response", $arr);
		$this->logMessage(json_encode(['ti_response new_ar' => $ar], 256), 'changeState.log');
		if ($ar <= 0) {
			$flg = 1;
			$status = 3;
		}
		$this->logMessage('after ti_response insert ' . json_encode([
			'flg' => $flg,
			'ar' => $ar
		], 256), 'changeState.log');
		$ar = 1;
		if ($isFirst) {
			$ticket_array = [
				'user_visited' => 0,
				"category_id" => "0",
				"custom_category_states" => $state
			];
			$this->logMessage(json_encode(['ticket_array' => $ticket_array], 256), 'changeState.log');
			$ar = $this->update("ti_ticket", $ticket_array, "id={$tid}");

			$this->logMessage(json_encode(['ticket ar' => $ar], 256), 'changeState.log');
		}


		if ($ar != 1) {
			$flg = 1;
			$status = 4;
		}
		$this->logMessage(json_encode(['flag' => $flg, 'ar' => $ar], 256), 'changeState.log');
		if ($flg == 0) {
			$status = 5;
			$this->Commit();

			return '-1';
		} else {
			$this->Rollback();

			return '0';
		}
	}

}
