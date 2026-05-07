<?php
namespace Ticket;

use Noavarpub\Crm\lib\CrmFunctions;
use TelegramAPI;
use Utils\CronJobs;
use \Shuchkin\SimpleXLSX;

class Functions extends Database
{
	use \Ticket\Traits\TicketStatus;

	public $CronJobs = null;
	public function __construct()
	{
		parent::__construct();
		$this->CronJobs = new CronJobs();
	}

	public static function statusTicketRender($priority)
	{
		$status = static::priority_title($priority);

		$priority_array = [
			'low' => "<span class='badge bg-info'>$status</span>",
			'medium' => "<span class='badge bg-primary'>$status</span>",
			'high' => "<span class='badge bg-warning'>$status</span>",
			'critical' => "<span class='badge bg-danger'>$status</span>"
		];

		return $priority_array[$priority];
	}

	public function getElapsedTimeString($targetTimestamp)
	{
		$currentTimestamp = time();
		// $targetTimestamp = strtotime($date);
		$timeDiff = $currentTimestamp - $targetTimestamp;

		$minutes = floor($timeDiff / 60);
		$hours = floor($timeDiff / (60 * 60));
		$days = floor($timeDiff / (60 * 60 * 24));

		if ($minutes < 60) {
			return $minutes . ' دقیقه قبل';
		} elseif ($hours < 24) {
			return $hours . ' ساعت قبل';
		} else {
			return $days . ' روز قبل';
		}
	}

	public static function toSlug($text, $divider = '_')
	{
		// replace non letter or digits by divider
		$text = preg_replace('~[^\pL\d]+~u', $divider, $text);
		// trim
		$text = trim($text, $divider);
		// remove duplicate divider
		$text = preg_replace('~-+~', $divider, $text);
		// lowercase
		$text = strtolower($text);
		if (empty($text)) {
			return 'n' . $divider . 'a';
		}

		return $text;
	}

	public static function getCurrentUrl()
	{
		return "{$_SERVER['REQUEST_SCHEME']}://{$_SERVER['HTTP_HOST']}{$_SERVER['REQUEST_URI']}";
	}

	public function base_url($path = '')
	{
		if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
			$url = "https://";
		} else {
			$url = "http://";
		}
		// Append the host(domain name, ip) to the URL.
		$url .= $_SERVER['HTTP_HOST'];
		$url .= ltrim($path, '/');

		return $url;
	}

	public function convertNumbers($string, $to_lang = 'fa'): string
	{
		$numbers_array = [
			'0' => '۰',
			'1' => '۱',
			'2' => '۲',
			'3' => '۳',
			'4' => '۴',
			'5' => '۵',
			'6' => '۶',
			'7' => '۷',
			'8' => '۸',
			'9' => '۹'
		];

		if ($to_lang == 'en')
			$numbers_array = array_flip($numbers_array);

		return strtr($string, $numbers_array);
	}

	public function telegramMessage($message, $chat_id)
	{
		$tg = new TelegramAPI();
		$result = $tg->init()->sendMessage($message, $chat_id);
		if (self::isJson($result)) {
			return json_decode($result, true);
		}

		return $result;

	}

	public static function isJson($string): bool
	{
		json_decode($string);

		return json_last_error() === JSON_ERROR_NONE;
	}

	public function newWindowsFeedback($params)
	{
		$date = new \DateUtils\Date();
		$this->logMessage('params for newWindowsFeedback => ' . json_encode($params, 256 | 64 | 8 | 1));

		if (!$params['content']) {
			$this->logMessage('content not found or empty checkout params => ' . json_encode($params, 256 | 64 | 8 | 1));

			return false;
		}
		$ip_address = $this->getUserIP();
		$device = get_last_device_by_ip($ip_address, 'windows');
		if ($params['agent']) {
			$params['device_id'] = CrmFunctions::get_device_id_by_agent($params['agent']);
			$params['version'] = CrmFunctions::get_version_by_agent($params['agent']);
			$params['device_name'] = CrmFunctions::get_device_name_by_agent($params['agent']);
			$params['os'] = CrmFunctions::get_os_by_agent($params['agent']);
		}

		$this->logMessage('new params for newWindowsFeedback => ' . json_encode($params, 256 | 64 | 8 | 1));

		$feedback_params = [
			'device_id' => $params['device_id'] ?? $device['DeviceID'],
			'version' => $params['version'] ?? $device['Version'],
			'agent' => $params['agent'] ?? $device['Agent'],
			'referer' => $params['referer'] ?? $device['Referer'],
			'device_name' => $params['device_name'] ?? $device['DeviceName'],
			'os' => $params['os'] ?? $device['OS'],
			'user_id' => $params['user_id'] ?? get_current_user_id(),
			'content' => $params['content'],
		];
		$this->logMessage('feedback params => ' . json_encode($feedback_params, 256 | 64 | 8 | 1));
		$user = get_user_by('id', $feedback_params['user_id']);
		$app_feedback = $this->newAppFeedback($feedback_params);
		$tg = $this->tgWindowsFeedback($feedback_params);
		$ticket_array = array(
			'user_id' => $feedback_params['user_id'],
			'category_id' => $params['category_id'] ?? '16',
			'name' => $params['name'] ?? $user->first_name . ' ' . $user->last_name . ' ' . $user->display_name,
			'course' => $params['course'] ?? null,
			'tell' => $params['tell'] ?? get_userPhone_by_id($feedback_params['user_id']),
			'date' => $date->DateTime()->format('Y-m-d H:i:s'),
			'title' => $params['title'] ?? 'بازخورد (فیدبک) از طریق نرم افزار ویندوز',
			'content' => $params['content'],
		);
		$this->logMessage('ticket params => ' . json_encode($ticket_array, 256 | 64 | 8 | 1));
		$ticket = $this->newTicket($ticket_array);
	}

	public function getUserIP()
	{
		// Get real visitor IP behind CloudFlare network
		if (isset($_SERVER["HTTP_CF_CONNECTING_IP"])) {
			$_SERVER['REMOTE_ADDR'] = $_SERVER["HTTP_CF_CONNECTING_IP"];
			$_SERVER['HTTP_CLIENT_IP'] = $_SERVER["HTTP_CF_CONNECTING_IP"];
		}
		$client = @$_SERVER['HTTP_CLIENT_IP'];
		$forward = @$_SERVER['HTTP_X_FORWARDED_FOR'];
		$remote = $_SERVER['REMOTE_ADDR'];

		if (filter_var($client, FILTER_VALIDATE_IP)) {
			$ip = $client;
		} elseif (filter_var($forward, FILTER_VALIDATE_IP)) {
			$ip = $forward;
		} else {
			$ip = $remote;
		}

		return $ip;
	}

	public function newAppFeedback($params)
	{
		$ip_address = $this->getUserIP();

		$date = new \DateUtils\Date();

		$time = $date->DateTime()->format('U');
		$device_id = $params['device_id'];
		$version = $params['version'];
		$agent = $params['agent'];
		$ref = $params['referer'];
		$device_name = $params['device_name'];
		$os = $params['os'];
		$content = $params['content'];
		$user_id = $params['user_id'];

		$login_file = '';
		if ($user_id > 0) {
			$user = get_user_by('id', $user_id);
			$user_full_name = $user->first_name . ' ' . $user->last_name;
			$phone = str_replace('user_phone_', '', $user->user_login);
			$login_file = '<a href="https://noavarpub.com/alisol_plugins/factors2.php?input=' . $phone . '">(' . $phone . ')</a> <a href="https://noavarpub.com/wp-admin/user-edit.php?user_id=' . $user_id . '">' . $user_id . '</a> (' . $user_full_name . ')';
		}
		$feedback_array = [
			'ref' => $ref,
			'login_info' => $login_file,
			'version' => $version,
			'agent' => $agent,
			'ip' => $ip_address,
			'os' => $os,
			'device_id' => $device_id,
			'device_name' => $device_name,
			'content' => $content,
			'time' => $time,
		];

		return $this->insert('0app_feedbacks', $feedback_array);
	}

	public function tgWindowsFeedback($params)
	{
		$chat_id = windows_feedback_tg_chat_id;
		$ip_address = $this->getUserIP();
		$content = $params['content'];
		$date = new \DateUtils\Date();
		$current_time = $date->jdate("Y/m/d H:i:s", "", "", "", "en");
		$device_id = $params['device_id'];
		$version = $params['version'];
		$agent = $params['agent'];
		$ref = $params['referer'];
		$device_name = $params['device_name'];
		$os = $params['os'];
		$user_id = $params['user_id'];
		$login_file = '';
		if ($user_id > 0) {
			$user = get_user_by('id', $user_id);
			$user_full_name = $user->first_name . ' ' . $user->last_name;
			$phone = str_replace('user_phone_', '', $user->user_login);
			$login_file = '<a href="https://noavarpub.com/alisol_plugins/factors2.php?input=' . $phone . '">(' . $phone . ')</a> <a href="https://noavarpub.com/wp-admin/user-edit.php?user_id=' . $user_id . '">' . $user_id . '</a> (' . $user_full_name . ')';
		}

		if ($content == 'its_okay') {
			$hashtag = '#ok';
		} else {
			$hashtag = '#nok';
		}

		$os_hashtag = '#' . self::slugify($os);
		;

		$text = '
login_info: ' . $login_file . '
content: ' . $content . ' ' . $hashtag . '

url: ' . $ref . '
current_time: ' . $current_time . '
version: ' . $version . '
agent: ' . $agent . '
ip: ' . $ip_address . '
os: ' . $os_hashtag . '
device_id: ' . $device_id . '
device_name: ' . $device_name . '
';
		$tg = new TelegramAPI();
		$result = $tg->init()->sendMessage($text, $chat_id);
		if (self::isJson($result)) {
			return json_decode($result, true);
		}

		return $result;
	}

	public static function slugify($text, $replace_character = '_', $length = null)
	{
		$replacements = [
			'<' => '',
			'>' => '',
			'-' => ' ',
			'&' => '',
			'"' => '',
			'À' => 'A',
			'Á' => 'A',
			'Â' => 'A',
			'Ã' => 'A',
			'Ä' => 'Ae',
			'Ä' => 'A',
			'Å' => 'A',
			'Ā' => 'A',
			'Ą' => 'A',
			'Ă' => 'A',
			'Æ' => 'Ae',
			'Ç' => 'C',
			"'" => '',
			'Ć' => 'C',
			'Č' => 'C',
			'Ĉ' => 'C',
			'Ċ' => 'C',
			'Ď' => 'D',
			'Đ' => 'D',
			'Ð' => 'D',
			'È' => 'E',
			'É' => 'E',
			'Ê' => 'E',
			'Ë' => 'E',
			'Ē' => 'E',
			'Ę' => 'E',
			'Ě' => 'E',
			'Ĕ' => 'E',
			'Ė' => 'E',
			'Ĝ' => 'G',
			'Ğ' => 'G',
			'Ġ' => 'G',
			'Ģ' => 'G',
			'Ĥ' => 'H',
			'Ħ' => 'H',
			'Ì' => 'I',
			'Í' => 'I',
			'Î' => 'I',
			'Ï' => 'I',
			'Ī' => 'I',
			'Ĩ' => 'I',
			'Ĭ' => 'I',
			'Į' => 'I',
			'İ' => 'I',
			'Ĳ' => 'IJ',
			'Ĵ' => 'J',
			'Ķ' => 'K',
			'Ł' => 'L',
			'Ľ' => 'L',
			'Ĺ' => 'L',
			'Ļ' => 'L',
			'Ŀ' => 'L',
			'Ñ' => 'N',
			'Ń' => 'N',
			'Ň' => 'N',
			'Ņ' => 'N',
			'Ŋ' => 'N',
			'Ò' => 'O',
			'Ó' => 'O',
			'Ô' => 'O',
			'Õ' => 'O',
			'Ö' => 'Oe',
			'Ö' => 'Oe',
			'Ø' => 'O',
			'Ō' => 'O',
			'Ő' => 'O',
			'Ŏ' => 'O',
			'Œ' => 'OE',
			'Ŕ' => 'R',
			'Ř' => 'R',
			'Ŗ' => 'R',
			'Ś' => 'S',
			'Š' => 'S',
			'Ş' => 'S',
			'Ŝ' => 'S',
			'Ș' => 'S',
			'Ť' => 'T',
			'Ţ' => 'T',
			'Ŧ' => 'T',
			'Ț' => 'T',
			'Ù' => 'U',
			'Ú' => 'U',
			'Û' => 'U',
			'Ü' => 'Ue',
			'Ū' => 'U',
			'Ü' => 'Ue',
			'Ů' => 'U',
			'Ű' => 'U',
			'Ŭ' => 'U',
			'Ũ' => 'U',
			'Ų' => 'U',
			'Ŵ' => 'W',
			'Ý' => 'Y',
			'Ŷ' => 'Y',
			'Ÿ' => 'Y',
			'Ź' => 'Z',
			'Ž' => 'Z',
			'Ż' => 'Z',
			'Þ' => 'T',
			'à' => 'a',
			'á' => 'a',
			'â' => 'a',
			'ã' => 'a',
			'ä' => 'ae',
			'ä' => 'ae',
			'å' => 'a',
			'ā' => 'a',
			'ą' => 'a',
			'ă' => 'a',
			'æ' => 'ae',
			'ç' => 'c',
			'ć' => 'c',
			'č' => 'c',
			'ĉ' => 'c',
			'ċ' => 'c',
			'ď' => 'd',
			'đ' => 'd',
			'ð' => 'd',
			'è' => 'e',
			'é' => 'e',
			'ê' => 'e',
			'ë' => 'e',
			'ē' => 'e',
			'ę' => 'e',
			'ě' => 'e',
			'ĕ' => 'e',
			'ė' => 'e',
			'ƒ' => 'f',
			'ĝ' => 'g',
			'ğ' => 'g',
			'ġ' => 'g',
			'ģ' => 'g',
			'ĥ' => 'h',
			'ħ' => 'h',
			'ì' => 'i',
			'í' => 'i',
			'î' => 'i',
			'ï' => 'i',
			'ī' => 'i',
			'ĩ' => 'i',
			'ĭ' => 'i',
			'į' => 'i',
			'ı' => 'i',
			'ĳ' => 'ij',
			'ĵ' => 'j',
			'ķ' => 'k',
			'ĸ' => 'k',
			'ł' => 'l',
			'ľ' => 'l',
			'ĺ' => 'l',
			'ļ' => 'l',
			'ŀ' => 'l',
			'ñ' => 'n',
			'ń' => 'n',
			'ň' => 'n',
			'ņ' => 'n',
			'ŉ' => 'n',
			'ŋ' => 'n',
			'ò' => 'o',
			'ó' => 'o',
			'ô' => 'o',
			'õ' => 'o',
			'ö' => 'oe',
			'ö' => 'oe',
			'ø' => 'o',
			'ō' => 'o',
			'ő' => 'o',
			'ŏ' => 'o',
			'œ' => 'oe',
			'ŕ' => 'r',
			'ř' => 'r',
			'ŗ' => 'r',
			'š' => 's',
			'ś' => 's',
			'ù' => 'u',
			'ú' => 'u',
			'û' => 'u',
			'ü' => 'ue',
			'ū' => 'u',
			'ü' => 'ue',
			'ů' => 'u',
			'ű' => 'u',
			'ŭ' => 'u',
			'ũ' => 'u',
			'ų' => 'u',
			'ŵ' => 'w',
			'ý' => 'y',
			'ÿ' => 'y',
			'ŷ' => 'y',
			'ž' => 'z',
			'ż' => 'z',
			'ź' => 'z',
			'þ' => 't',
			'α' => 'a',
			'ß' => 'ss',
			'ẞ' => 'b',
			'ſ' => 'ss',
			'ый' => 'iy',
			'А' => 'A',
			'Б' => 'B',
			'В' => 'V',
			'Г' => 'G',
			'Д' => 'D',
			'Е' => 'E',
			'Ё' => 'YO',
			'Ж' => 'ZH',
			'З' => 'Z',
			'И' => 'I',
			'Й' => 'Y',
			'К' => 'K',
			'Л' => 'L',
			'М' => 'M',
			'Н' => 'N',
			'О' => 'O',
			'П' => 'P',
			'Р' => 'R',
			'С' => 'S',
			'Т' => 'T',
			'У' => 'U',
			'Ф' => 'F',
			'Х' => 'H',
			'Ц' => 'C',
			'Ч' => 'CH',
			'Ш' => 'SH',
			'Щ' => 'SCH',
			'Ъ' => '',
			'Ы' => 'Y',
			'Ь' => '',
			'Э' => 'E',
			'Ю' => 'YU',
			'Я' => 'YA',
			'а' => 'a',
			'б' => 'b',
			'в' => 'v',
			'г' => 'g',
			'д' => 'd',
			'е' => 'e',
			'ё' => 'yo',
			'ж' => 'zh',
			'з' => 'z',
			'и' => 'i',
			'й' => 'y',
			'к' => 'k',
			'л' => 'l',
			'м' => 'm',
			'н' => 'n',
			'о' => 'o',
			'п' => 'p',
			'р' => 'r',
			'с' => 's',
			'т' => 't',
			'у' => 'u',
			'ф' => 'f',
			'х' => 'h',
			'ц' => 'c',
			'ч' => 'ch',
			'ш' => 'sh',
			'щ' => 'sch',
			'ъ' => '',
			'ы' => 'y',
			'ь' => '',
			'э' => 'e',
			'ю' => 'yu',
			'я' => 'ya',
			'.' => '-',
			'€' => '-eur-',
			'$' => '-usd-'
		];
		// Replace non-ascii characters
		$text = strtr($text, $replacements);
		// Replace non letter or digits with "-"
		$text = preg_replace('~[^\pL\d.]+~u', $replace_character, $text);
		// Replace unwanted characters with "-"
		$text = preg_replace('~[^-\w.]+~', $replace_character, $text);
		// Trim "-"
		$text = trim($text, $replace_character);
		// Remove duplicate "-"
		$text = preg_replace('~-+~', $replace_character, $text);
		// Convert to lowercase
		$text = strtolower($text);
		// Limit length
		if (!is_null($length) && $length < strlen($text)) {
			$text = rtrim(substr($text, 0, $length), $replace_character);
		}

		return $text;

	}

	public function newTicket($args = [], $return_link = true)
	{
		$date = new \DateTime(null, new \DateTimeZone('Asia/Tehran'));

		$this->logMessage('args => ' . json_encode($args));
		$ticket_array = array(
			'user_id' => $args['user_id'],
			'category_id' => $args['category_id'],
			'name' => $args['name'],
			'course' => $args['course'],
			'tell' => $args['tell'],
			'date' => $date->format('Y-m-d H:i:s'),
			'title' => $args['title'],
		);
		$ticket_insert = $this->insertTicket($ticket_array);
		$ticket_link = "";
		if ($ticket_insert) {
			$ticket_link = "https://npub.ir/tk/?tid={$ticket_insert}"; // &cid={$ticket_array['category_id']}
			$response_array = [
				'ticket_id' => $ticket_insert,
				'from_user_id' => $ticket_array['user_id'],
				'answer' => $ticket_array['content'],
				'from_state' => $args['from_state'] ?? 1,
				'to_state' => $args['to_state'] ?? '2'
			];

			$response_insert = $this->newResponse($response_array);
			if ($response_insert) {
				$state_ticket_array = [
					'ticket_id' => $ticket_insert,
					'completed_state_id' => $response_array['from_state'],
					'next_state' => $response_array['to_state'],
					'completed_states' => $response_array['from_state'],
				];
				$state_insert = $this->newTicketState($state_ticket_array);
				if ($state_insert) {
					// if ($args['tell']) {
					// 	$sms_url = $this->sendTicketMessage($args);
					// 	$this->CronJobs->createTaskWithURL('ticket', $sms_url, 'instant');
					// }
					// $this->sendSupportMessage($ticket_link);
				}
			}
		}
		if ($return_link) {
			return $ticket_link;
		}

		return true;
	}

	public function insertTicket($data_array = [])
	{

		$date = new \DateTime(null, new \DateTimeZone('Asia/Tehran'));
		$ticket_array = array(
			'user_id' => $data_array['user_id'],
			'category_id' => $data_array['category_id'],
			'name' => $data_array['name'],
			'course' => $data_array['course'],
			'tell' => $data_array['tell'],
			'date' => $date->format('Y-m-d H:i:s'),
			'title' => $data_array['title'],
		);

		return $this->insert('ti_ticket', $ticket_array);
	}

	public function newResponse($data_array = [])
	{
		$date = new \DateTime(null, new \DateTimeZone('Asia/Tehran'));
		$response_array = [
			'ticket_id' => $data_array['ticket_id'],
			'date' => $date->format('Y-m-d H:i:s'),
			'from_user_id' => $data_array['user_id'],
			'answer' => $data_array['content'],
			'from_state' => $data_array['from_state'] ?? '1',
			'to_state' => $data_array['to_state'] ?? '2'
		];

		return $this->insert('ti_response', $response_array);
	}

	public function newTicketState($data_array = [])
	{
		$date = new \DateTime(null, new \DateTimeZone('Asia/Tehran'));
		$ticket_state_array = [
			'ticket_id' => $data_array['ticket_id'],
			'completed_state_id' => $data_array['completed_state_id'],
			'date' => $date->format('Y-m-d H:i:s'),
			'next_state' => $data_array['next_state'],
			'completed_states' => $data_array['completed_states'],
		];

		return $this->insert('ti_ticket_state', $ticket_state_array);
	}

	public function sendFcm($ticket_id, $title, $text, $user_ids) {

		$extraParams = [
			"notification" => [
				"android_channel_id" => "UserTicketsStatus"
			],
			"data" => [
				"action"=>"openInBrowser",
				"action_data"=> "https://npub.ir/tk/?tid=$ticket_id"
			]
		];

		$FCM = new \Notify\FCM();
		return $FCM->send($title, $text, $user_ids, $extraParams);
	}

	public function sendSmsForOperators($sid, $tid, $text = null, $isSendSMS = true)
	{
		$text = $text ?: "تیکت جدید ثبت گردید \n https://npub.ir/tk/?tid=$tid"; // &cid=2

		$telegramsChannelByDepartmentId = [
			'1' => '-1001779914856',//manager
			'2' => '-1001934445566',//IT
			'3' => '-1001825667558',//Sales
			'4' => '-1001939103449',//Classes
		];
		//todo: we have to get this array from database table_name : `0_eitaa_chat_ids`
		$eitaaChnnelsByDepartmentId = [
			'1' => '9314923',//manager
			'2' => '9314930',//IT
			'3' => '9314917',//Sales
			'4' => '9314938',//Classes
		];

		$department_id = $this->getStateById($sid)->department_id;

		$this->sendEitaaMessage($text, $eitaaChnnelsByDepartmentId[$department_id], '', 'false', '', 1, 23);

		$this->sendTelegramMessage($text, $telegramsChannelByDepartmentId[$department_id], '', 'false', '', 1, 23);

		$user_ids = [];
		$operators = $this->GetUsersByDepartmentId($department_id);

		foreach ($operators as $user) $user_ids[] = $user->id;

		$fcm = $this->sendFcm($tid, 'تیکت', $text, $user_ids);
		// if($_SESSION['UID'] == 109859) {
		// 	pdd($fcm);
		// }

		if($isSendSMS){
			if($department_id == 1){
				// $sms_params = [
				// 	'tell' => '09123076748',
				// 	'status' => 10,
				// 	'tid' => $tid,
				// 	'cid' => 2,
				// ];
				// $this->sendTicketMessage($sms_params, 0, 23);
			} else {
				// $jdf = new \App\Date\Jdf();
				// $currentDayOfWeek = $jdf->jdate('N', '', 'Asia/Tehran', 'en');
				// $currentHour = $jdf->jdate('H', '', 'Asia/Tehran', 'en');

				// $holidaysDate = new \App\Date\holidaysDate();
				// if (
				// 	($holidaysDate->today()) ||
				// 	((($currentDayOfWeek >= 1 && $currentDayOfWeek <= 4) || $currentDayOfWeek == 7) && ($currentHour < 9 || $currentHour > 17)) ||
				// 	($currentDayOfWeek == 5 && ($currentHour < 9 || $currentHour > 14)) ||
				// 	($currentDayOfWeek == 6)
				// ) {
				// 	foreach ($operators as $user) {
				// 		$sms_params = [
				// 			'tell' => $user->mobile,
				// 			'status' => 5,
				// 			'tid' => $tid,
				// 			'cid' => 2,
				// 		];
				// 		$this->sendTicketMessage($sms_params, 8, 22);
				// 	}
				// }
			}
		}
	}

	public function convertToHourMinute($minutes)
	{
		if ($minutes < 60) {
			return "$minutes دقیقه";
		}

		$hours = floor($minutes / 60);
		$remaining_minutes = $minutes % 60;
		return "$hours ساعت و $remaining_minutes دقیقه";
	}

	public function avrageTimeResponseTicket($response)
	{
		$date1 = new \DateTime();
		$date2 = clone $date1;

		$jdf = new \App\Date\Jdf();

		$results = [];
		$length = count($response);

		if ($length < 2)
			return 0;


		for ($i = 0; $i < $length - 1; $i++) {
			$date1->modify($response[$i]['date']);
			$date2->modify($response[$i + 1]['date']);


			$diff_minutes = 0;

			$daysOfMonth1 = $date1->format('d');
			$daysOfMonth2 = $date2->format('d');

			if ($daysOfMonth1 == $daysOfMonth2) {
				$diff_minutes = ($date2->getTimestamp() - $date1->getTimestamp()) / 60;
			} else {

				$currentDate = clone $date1;

				$intermediateDates = array();

				while ($currentDate < $date2) {
					$intermediateDates[] = $currentDate->getTimestamp();
					$currentDate->add(new \DateInterval('P1D'));
				}

				unset($intermediateDates[0]);
				$holidaysDate = new \App\Date\holidaysDate();
				foreach ($intermediateDates as $day_key => $day)
					if ($holidaysDate->timestamp($day) || date('l', $day) == "Friday")
						unset($intermediateDates[$day_key]);

				$diffDays = ($daysOfMonth2 - $daysOfMonth1) - 1 - count($intermediateDates);

				if ($diffDays > 1) {
					$diff_minutes += (13 * 60) * $diffDays;
				}


				if (!$holidaysDate->timestamp($date1->getTimestamp())) {
					if ($date1->format('H') <= 9) {
						$diff_minutes += (13 * 60);
					} elseif ($date1->format('H') < 22) {
						$diff_minutes += $this->timeDiffFromXHour($date1, 9);
					}
				}


				if (!$holidaysDate->timestamp($date2->getTimestamp())) {

					if ($date2->format('H') <= 9) {
						$date2->setTime(9, $date2->format('i'), $date2->format('s'));
					}

					$diff_minutes += $this->timeDiffFromXHour($date2, 9);
				}

			}
			$results[] = $diff_minutes;
		}

		return $results ? ceil(array_sum($results) / count($results)) : 0;
	}

	public function timeDiffFromXHour($date, $x, $format = '%i')
	{
		$dateTemp = clone $date;
		$dateTemp->setTime($x, 0, 0);

		return $date->diff($dateTemp)->format($format);
	}

	public function isNoavarpubUserAgent()
	{
		return strpos($_SERVER['HTTP_USER_AGENT'], 'noavarpub') !== false;
	}

	public function sendTicketMessage($params, $support_sms_start = null, $support_sms_end = null)
	{
		if (env('APP_ENV') == 'local')
			return null;

		$support_sms_start = $support_sms_start >= 0 ? $support_sms_start: support_sms_start;
		$support_sms_end = $support_sms_end >= 0 ? $support_sms_end: support_sms_end;

		$kavenegar = new \NoavarInc\Kavenegar\Kavenegar();
		$ticket_id = $params['tid'] ?? $params['ticket_id'] ?? '';
		$mobile = $params['tell'] ?? $params['mobile'] ?? $params['phone'] ?? null;
		$category_id = $params['cid'] ?? $params['category_id'] ?? '';
		$status = $params['status'] ?? $params['type'] ?? 1;
		$ticket_link = "https://npub.ir/tk/?tid=$ticket_id"; //&cid=$category_id
		;
		$tokens = ['token10'=>'ثبت‌گردید'];
		$this->logMessage('sendTicketMessage params : ' . json_encode($params, 256 | 64));
		$template = 'ticket';
		$token = '.';
		switch ($status) {
			default:
			case 1:
				$token = '.';
				$tokens = ['token10'=>'ثبت‌گردید'];
				break;
			case 2:
				$token = $ticket_link;
				$tokens = ["token10" => "پاسخ‌داده‌شد"];
				break;
			case 3:
				$template = 'ticketAssign2user';
				$token = $ticket_link;
				$tokens = ["token10" => "استاد"];
				break;
			case 4:
				$tokens = ['token10'=>'درحال‌بررسی‌می‌باشد'];
				break;
			case 5:
				$template = 'submited2';
				$token = 'برای‌واحد‌شما‌تیکت‌ارسال‌گردید';
				$tokens = ["token10" => ''];
				break;
			case 6:
				$template = 'ticketonholidays';
				$token = $ticket_link;
				break;
			case 7:
				$template = 'submited2';
				$token = "یک‌تیکت‌به‌شما‌ارجاع‌شد\n";
				$tokens = ["token10" => 'https://npub.ir/m/tk/'];
				break;
			case 8:
				$template = 'ticket-group-title';
				$token = $ticket_link;
				$tokens = ["token10" => isset($params['ticket_title']) ? str_replace(' ', '‌', $params['ticket_title']): ''];
				break;
			case 10:
				$template = 'submited2';
				$token = 'تیکت‌جدید';
				$tokens = ["token10" => ''];
				break;
		}
		if ($mobile) {
			$url = $kavenegar->sendByTemplate($mobile, $template, $token, $tokens, 10, true);
// 			file_put_contents(dirname(__FILE__).'/Kavenegar-url.log',$url.PHP_EOL,FILE_APPEND);
			$task = $this->CronJobs->createTaskWithURL('ticketSupport', $url, 'high', $support_sms_start, $support_sms_end);
// 			file_put_contents(dirname(__FILE__).'/Kavenegar-url.log',serialize($task).PHP_EOL,FILE_APPEND);
			return $url;
		}
		$this->logMessage('mobile not found for function sendTicketMessage');

		return null;
	}

	public function sendTelegramMessage($text, $chatID, $parseMode = '', $disableWebPagePreview = 'false', $other_parameters = '', $support_sms_start = null, $support_sms_end = null)
	{
		if (env('APP_ENV') == 'local')
			return null;

		$tgSendTextPost = new \Telegram\sendTextPost();
		$telegramGetParamsAndUrl = $tgSendTextPost->getParamsAndUrl($text, $chatID, $parseMode, $disableWebPagePreview, $other_parameters);

		$json = [
			"url" => $telegramGetParamsAndUrl['url'],
			"params" => $telegramGetParamsAndUrl['params'],
			"method" => "POST"
		];

		$this->CronJobs->createTaskWithURL('telegramSend', json_encode($json), 'high', $support_sms_start ?? support_sms_start, $support_sms_end ?? support_sms_end);

		return true;
	}
	public function sendEitaaMessage($text, $chatID, $parseMode = '', $viewCountForDelete = null, $other_parameters = '', $support_sms_start = null, $support_sms_end = null)
	{
		if (env('APP_ENV') == 'local')
			return null;

		$eitaaSendTextPost = new \Notify\Eitaa\sendTextPost();
		$eitaaGetParamsAndUrl = $eitaaSendTextPost->getParamsAndUrl($text, $chatID, $parseMode, $viewCountForDelete, $other_parameters);

		$json = [
			"url" => $eitaaGetParamsAndUrl['url'],
			"params" => $eitaaGetParamsAndUrl['params'],
			"method" => "POST"
		];

		$this->CronJobs->createTaskWithURL('eitaaSend', json_encode($json), 'high', $support_sms_start ?? support_sms_start, $support_sms_end ?? support_sms_end);

		return true;
	}

	public function sendSupportMessage($ticket_link = '', $new_ticket = true)
	{
		if (env('APP_ENV') == 'local')
			return null;
		$date = new \DateTime(null, new \DateTimeZone('Asia/Tehran'));
		$kavenegar = new \NoavarInc\Kavenegar\Kavenegar();
		$this->logMessage('get_all_holidays');
		$dateUtil = new \DateUtils\Date();
		$today_jdate = $dateUtil->jdate("Y-n-j", "", "", "", "en");
		$holidays = $this->query("SELECT date FROM 0holidays_manual WHERE 1=1")->fetchAll();
		$calendar_holidays = file_get_contents("https://noavarpub.com/alisol_plugins/taqvim/holidays.txt");
		$calendar_holidays = explode('<br>', $calendar_holidays);

		$db_holidays = array_column($holidays, 'date');
		foreach ($db_holidays as $k => $date_col) {
			$new_date = str_replace('/', '-', $date_col);
			$db_holidays[$k] = $new_date;
		}

		$calendar_close_days = array_merge($db_holidays, $calendar_holidays);
		$calendar_close_days = array_map('trim', $calendar_close_days);
		$this->logMessage('get_all_holidays => ' . json_encode($calendar_close_days));

		if (function_exists('allEmployeesHasRole')) {
			$supports = allEmployeesHasRole(support_employee_role);

		} else {
			$employees = new \Employees();
			if (!support_employee_role) {
				$supports = $employees->getAllEmployees();
			}

			$supports = $employees->getEmployeesHavingThisRole(support_employee_role);
		}

		$support_mobiles = array_column($supports, 'phone_number');
		// 		$this->logMessage( 'support mobiles => ' . json_encode( $support_mobiles, 256 ) );
		$support_mobiles = !empty($support_mobiles) ? $support_mobiles : ['09108632746'];
		$this->logMessage('support mobiles => ' . json_encode($support_mobiles, 256));


		$hour = $dateUtil->jdate('H', '', '', '', 'en');
		$this->logMessage('hour => ' . json_encode($hour, 256));
		$weekday = $dateUtil->jdate('N', '', '', '', 'en');
		$this->logMessage('weekday => ' . json_encode($weekday, 256));

		$start_ex = explode(":", support_open_time);
		$end_ex = explode(":", support_close_time);
		$start = $date->setTime($start_ex[0], $start_ex[1], 0)->format('U');
		$end = $date->setTime($end_ex[0], $end_ex[1], 0)->format('U');
		$is_closed_day = in_array(strtoupper($weekday), support_close_days);
		$is_closed_day = $is_closed_day ?? in_array($today_jdate, $calendar_close_days);
		$is_after_close_time = $hour > $end;
		$is_before_open_time = $hour < $start;

		$this->logMessage('$is_before_open_time => ' . json_encode($is_before_open_time, 256));
		$this->logMessage('$is_after_close_time => ' . json_encode($is_after_close_time, 256));
		$this->logMessage('in_array weekday => ' . json_encode(in_array(strtoupper($weekday), support_close_days), 256));
		$this->logMessage('in_array jdate => ' . json_encode(in_array($today_jdate, $calendar_close_days), 256));

		//این شرط فقط در صورتی اعمال میشود که آخر هفته باشد (پنجشنبه و جمعه) و همچنین در ساعات غیر اداری باشد (بعد از پنج عصر تا قبل از ده)
		$this->logMessage('is in condition for support_sms => ' . json_encode([$is_before_open_time, $is_after_close_time, $is_closed_day], 256));
		$this->logMessage('final condition for support_sms => ' . json_encode([support_sms && (($is_before_open_time && $is_after_close_time) || $is_closed_day)], 256));
		if (support_sms && (($is_before_open_time && $is_after_close_time) || $is_closed_day)) {

			$msg_title = $new_ticket ? 'بازخورد‌جدید:' : 'بروزرسانی جدیدتیکت';
			$token_10 = urldecode($msg_title) . "\n" . urldecode($ticket_link);
			//			$this->logMessage( 'support mobiles => ' . json_encode( $support_mobiles, 256 ) );

			$this->logMessage('$token_10 => ' . $token_10);

			foreach ($support_mobiles as $mk => $support_mobile) {
				//   kavenegarSendSMS( $support_mobile, ".", [ 'token10' => $token_10 ], 'submited', 2, true );
				$sms_url = $kavenegar->sendByTemplate($support_mobile, 'submited', '.', ['token10' => urldecode(urldecode($token_10))], 10, true);
				$this->logMessage('kavenegarUrl => ' . $sms_url);
				$this->CronJobs->createTaskWithURL('support', $sms_url, 'high', support_sms_start, support_sms_end);
			}

			return true;
		}

		return false;
	}

	public function newAndroidFeedback($params)
	{
		$date = new \DateUtils\Date();
		if (!$params['content']) {
			return false;
		}
		$ip_address = $this->getUserIP();
		$device = get_last_device_by_ip($ip_address, 'android');
		$result["deviceId"] = $params["deviceId"];
		$result["deviceName"] = $params["deviceName"];
		$result["userAndroidVersion"] = $params["userAndroidVersion"];
		$result["userDeviceModel"] = $params["userDeviceModel"];
		$result["appVersion"] = $params["appVersion"];
		$result["userComment"] = $params["userComment"];
		$user_id = $result["userId"] = get_userID_by_phone($params['phoneNumber']);
		$userDeviceId = $result["deviceId"];

		$feedback_params = [
			'device_id' => $params['deviceId'] ?? $device['DeviceID'],
			'version' => $params['appVersion'] ?? $device['Version'],
			'agent' => $params['agent'] ?? $device['Agent'],
			'referer' => $params['referer'] ?? $device['Referer'],
			'device_name' => $params['deviceName'] ?? $device['DeviceName'],
			'os' => $params['os'] ?? $device['OS'],
			'user_id' => $params['user_id'] ?? $user_id,
			'content' => $params['userComment'],
		];

		$user = get_user_by('id', $feedback_params['user_id']);
		$app_feedback = $this->newAppFeedback($feedback_params);
		$tg = $this->tgWindowsFeedback($feedback_params);
		$ticket_array = array(
			'user_id' => $feedback_params['user_id'],
			'category_id' => $params['category_id'] ?? '16',
			'name' => $params['name'] ?? $user->first_name . ' ' . $user->last_name . ' ' . $user->display_name,
			'course' => $params['course'] ?? null,
			'tell' => $params['tell'] ?? get_userPhone_by_id($feedback_params['user_id']),
			'date' => $date->DateTime()->format('Y-m-d H:i:s'),
			'title' => $params['title'] ?? 'بازخورد (فیدبک) از طریق نرم افزار ویندوز',
			'content' => $params['content'],
		);

		$ticket = $this->newTicket($ticket_array);
	}

	public function tgAndroidFeedback($params)
	{
		$chat_id = android_feedback_tg_chat_id;
		$result["deviceId"] = $params["deviceId"];
		$result["deviceName"] = $params["deviceName"];
		$result["userAndroidVersion"] = $params["userAndroidVersion"];
		$result["userDeviceModel"] = $params["userDeviceModel"];
		$result["appVersion"] = $params["appVersion"];
		$result["userComment"] = $params["userComment"];
		$result["userId"] = get_userID_by_phone($params['phoneNumber']);
		$userDeviceId = $result["deviceId"];
		$message = print_r($result, true);
		$tg = new TelegramAPI();
		$result = $tg->init()->sendMessage($message, $chat_id);
		if (self::isJson($result)) {
			return json_decode($result, true);
		}

		return $result;
	}

	public function changeUserVisitedStatus($tid, $visited = 1): bool
	{
		return $this->update('ti_ticket', ['user_visited' => $visited], "id={$tid}");
	}

	public static function priority_title($priority = null, $lang = 'fa')
	{
		$priority_array = [
			'low' => 'کم',
			'medium' => 'متوسط',
			'high' => 'زیاد',
			'critical' => 'خیلی مهم'
		];

		if ($lang == 'en') {
			$priority_array = array_flip($priority_array);
		}
		if ($priority && array_key_exists($priority, $priority_array)) {
			return $priority_array[$priority];
		}

		return $priority_array;
	}

	public static function ticket_type_title($ticket_type = null, $lang = 'fa')
	{
		$types_array = [
			'ticket' => 'تیکت',
			'feedback' => 'بازخورد',
			'request' => 'درخواست'
		];
		if ($lang == 'en') {
			$types_array = array_flip($types_array);
		}
		if ($ticket_type && array_key_exists($ticket_type, $types_array)) {
			return $types_array[$ticket_type];
		}

		return $types_array;
	}


	public function send_notification($params = [], $channel = 'one-signal')
	{
		if (env('APP_ENV') == 'local')
			return null;
		if ($channel == 'one-signal') {
			$curl = curl_init();
			$post_fields = [
				'contents' => [
					'en' => $params['message'] ?? 'یک پیغام جدید در بخش پشتیبانی',
				],
				'app_id' => one_signal_app_id,
				'name' => $params['title'] ?? 'پیغام جدید',
				'included_segments' => $params['included_segments'] ?? ['Subscribed Users'],
				'url' => $params['url'] ?? 'https://noavarpub.com/projects/ticket',
			];

			curl_setopt_array(
				$curl,
				array(
					CURLOPT_URL => 'https://npub.ir/notif/?method=create_notification',
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => '',
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 0,
					CURLOPT_FOLLOWLOCATION => true,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_CUSTOMREQUEST => 'POST',
					CURLOPT_POSTFIELDS => json_encode($post_fields, 256 | 64),
					CURLOPT_HTTPHEADER => array(
						'Authorization: Basic ' . one_signal_api_key,
						'accept: application/json',
						'content-type: application/json'
					),
				)
			);

			$response = curl_exec($curl);

			curl_close($curl);

			return json_decode($response, true);
		}
		return null;
	}

	public function En2Fa($string)
	{
		return strtr(
			$string,
			array(
				'0' => '۰',
				'1' => '۱',
				'2' => '۲',
				'3' => '۳',
				'4' => '۴',
				'5' => '۵',
				'6' => '۶',
				'7' => '۷',
				'8' => '۸',
				'9' => '۹'
			)
		);
	}
	public function Con($par)
	{
		$fp = fopen('./console.txt', 'a+');
		fwrite($fp, PHP_EOL);
		if (is_array($par)) {
			fwrite($fp, print_r($par, true));
		} else {
			fwrite($fp, $par);
		}
		fclose($fp);
	}

	public function Filter($str)
	{
		$str = htmlentities($str, ENT_QUOTES, 'UTF-8');

		return trim($str);
	}

	public function SendTicketSMS($phone, $dir, $tkId = 0, $catId = 0)
	{
		$token = ".";

		$template = "ticket";

		$ticketLink = "https://npub.ir/tk/?tid=$tkId"; //&cid=$catId

		switch ($dir) {
			case '1': // send
				$token = "ثبت‌گردید";
				break;
			case '2': // check
				$token = "پاسخ‌داده‌شد";
				$tokens = ["token2" => $ticketLink];

				break;

			case '3': // assign2user alert
				$template = 'ticketAssign2user';
				$token = $ticketLink;
				$tokens = ["token10" => "استاد"];

				break;
		}


		// 		$checkPhone = [ '09101607834' ];
		// $checkPhone = [];
// 		if ( ! in_array( $phone, $checkPhone ) ) {
// 			$result = kavenegarSendSMS( $phone, $token, $tokens, $template );
// 		}
	}

	public function getFirstRowExcel($excel_file_address)
	{
		if ($xlsx = SimpleXLSX::parse($excel_file_address))
			$rows = $xlsx->rows(0, 1);
		else
			die(SimpleXLSX::parseError());

		return $rows[0];
	}

	public function generateJsonForTicketByExcel($excel_file_address, $text)
	{
		if ($xlsx = SimpleXLSX::parse($excel_file_address))
			$rows = $xlsx->rows(0);
		else
			die(SimpleXLSX::parseError());

		$grouped = collect($rows)->mapToGroups(function (array $item, int $key) {
			if($key == 0) {
				return [trim($item[0]) => array_map('trim', $item)];
			} else {
				return [trim($item[0]) => $item];
			}
		})->toArray();

		$titles = array_flip($grouped['phone'][0]);
		unset($grouped['phone']);

		$result = [];

		foreach ($grouped as $key => $row) {
            $key = convertFaNumToEn($key);
			$row = $row[0];
			$thisText = $text;
			foreach ($titles as $title => $index) {
				$thisText = str_replace('{'.$title.'}', $row[$index], $thisText);
			}
			$result[] = (object) [
				'value' => "0$key",
				'message' => $thisText
			];
		}

		return $result;
	}

	public function detectFileExtentionToText($ext) {
		$exts = [
			'pdf' =>'پی‌دی‌اف',
			'png'=>'تصویر',
			'jpeg'=>'تصویر',
			'jpg'=>'تصویر',
			'zip'=>'زیپ',
			'rar'=>'زیپ',
			'xls'=>'اکسل',
			'xlsx'=>'اکسل'
		];

		return $exts[$ext] ?? $ext;
	}

}
