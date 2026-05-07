<?php
namespace App\Queries\Ticket;

use App\Models\Ticket;
use App\Repositories\Ticket\DepartmentRepository;
//use App\Repositories\Ticket\FaqRepository;

class TicketQuery
{
    private $DepartmentRepository;
    
    public function __construct(DepartmentRepository $DepartmentRepository)
    {
        $this->DepartmentRepository = $DepartmentRepository;
    }
    
    public function all()
    {
        return Ticket::all();
    }

    public function findById($id)
    {
        return \DB::table('ti_ticket')
            ->select(
                'ti_department.title as category',
                'ti_category.id as cid',
                'ti_department.id as department_id',
                'ti_state.title as state',
                'ti_ticket.*'
            )
            ->leftJoin('ti_category', 'ti_ticket.category_id', '=', 'ti_category.id')
            ->leftJoin('ti_ticket_state', 'ti_ticket_state.ticket_id', '=', 'ti_ticket.id')
            ->leftJoin('ti_state', 'ti_ticket_state.completed_state_id', '=', 'ti_state.id')
            ->leftJoin('ti_department', 'ti_department.id', '=', 'ti_state.department_id')
            ->where('ti_ticket.id', $id)
            ->first();
    }

    public function makeNull()
    {
        return new Ticket();
    }
    
    private function _getTicketStatusValues()
    {
        return cache()->remember('ticket_enum_order', (60*60*24)*14, function () {
            $enumField = 'ticket_status';
            $tableName = 'ti_ticket';
    
            $enumValues = \DB::table('information_schema.COLUMNS')
                ->select('COLUMN_TYPE')
                ->where('TABLE_SCHEMA', config('database.connections.mysql.database'))
                ->where('TABLE_NAME', $tableName)
                ->where('COLUMN_NAME', $enumField)
                ->pluck('COLUMN_TYPE');
    
            $enumValues = str_replace(['["set(', 'enum(', '"', ')', ']', '['], '', $enumValues);
            $enumValues = explode(',', $enumValues);
    
            $index = array_search("'Reviewing'", $enumValues, false);
            if ($index !== false) {
                unset($enumValues[$index]);
                array_unshift($enumValues, "'Reviewing'");
            }
    
            return join(',', array_map('trim', $enumValues));
        });
    }

    public function countTickets($userId, $ticket_status = null, $q = '')
    {
        $user_ids = [];
        if ($q != '') {
            $user_ids = \DB::table('fef_users')->select("id")->where('user_login', 'LIKE', 'user_phone_' . $q . '')->pluck('id');
        }
        $tickets = \DB::table('ti_ticket')
            ->select(\DB::raw('count(ti_ticket.id) as total'))
            ->join('ti_category', 'ti_ticket.category_id', '=', 'ti_category.id')
            ->join('ti_ticket_state', 'ti_ticket_state.ticket_id', '=', 'ti_ticket.id')
            ->join('ti_state', 'ti_ticket_state.completed_state_id', '=', 'ti_state.id')
            ->join('ti_department', 'ti_department.id', '=', 'ti_state.department_id')
            ->where('ti_ticket.user_id', '=', $userId)
            ->where('ti_ticket.deleted', '=', '0')
            ->where(function ($query) use ($q, $user_ids) {
                if ($q != '') {
                    $query->where('ti_ticket.id', 'LIKE', '%' . $q . '%');
                    $query->orWhere('ti_ticket.title', 'LIKE', '%' . $q . '%');

                    $query->orWhere('ti_ticket.user_id', $q);
                    $query->orWhere('ti_ticket.to_user_id', $q);

                    $query->orWhereIn('ti_ticket.user_id', $user_ids);
                    $query->orWhereIn('ti_ticket.to_user_id', $user_ids);
                }
            });

        if (isset($ticket_status)) {
            $tickets->where('ti_ticket.ticket_status', $ticket_status);
        }

        return $tickets->first()->total;
    }

    public function getTickets($userId, $offset, $limit, $ticket_status = null, $q = '')
    {
        $user_ids = [];
        if ($q != '') {
            $user_ids = \DB::table('fef_users')->select("id")->where('user_login', 'LIKE', 'user_phone_' . $q . '')->pluck('id');
        }

        $_getTicketStatusValues = $this->_getTicketStatusValues();

        $tickets = \DB::table('ti_ticket')
            ->select(
                'ti_ticket.title',
                'ti_ticket.user_visited',
                'ti_ticket.closed',
                'ti_department.title as category',
                'ti_category.id as cid',
                'ti_department.id as department_id',
                'ti_ticket.course',
                'ti_ticket_state.completed_state_id',
                'ti_state.title as state',
                'ti_ticket.id',
                'ti_ticket.date',
                'ti_ticket.ticket_priority',
                'ti_ticket.ticket_type',
                'ti_ticket_state.date as sdate',
                'ti_ticket.ticket_status',
                'ti_ticket.isLateResponse',
            )
            ->join('ti_category', 'ti_ticket.category_id', '=', 'ti_category.id')
            ->join('ti_ticket_state', 'ti_ticket_state.ticket_id', '=', 'ti_ticket.id')
            ->join('ti_state', 'ti_ticket_state.completed_state_id', '=', 'ti_state.id')
            ->join('ti_department', 'ti_department.id', '=', 'ti_state.department_id')
            ->where('ti_ticket.user_id', $userId)
            ->where('ti_ticket.deleted', '0')
            ->where(function ($query) use ($q, $user_ids) {
                if ($q != '') {
                    $query->where('ti_ticket.id', 'LIKE', '%' . $q . '%');
                    $query->orWhere('ti_ticket.title', 'LIKE', '%' . $q . '%');

                    $query->orWhere('ti_ticket.user_id', $q);
                    $query->orWhere('ti_ticket.to_user_id', $q);

                    $query->orWhereIn('ti_ticket.user_id', $user_ids);
                    $query->orWhereIn('ti_ticket.to_user_id', $user_ids);
                }
            });


        if (isset($ticket_status)) {
            $tickets->where('ti_ticket.ticket_status', $ticket_status);
        }

        return $tickets->orderByRaw("FIELD(ticket_status, $_getTicketStatusValues)")
            ->orderBy('sdate', 'desc')
            ->offset($offset)
            ->limit($limit)
            ->get();
    }

    public function getAssignTicketsToUserByTicketId($ticket_id)
    {
        return Ticket::find($ticket_id)->assignTicketsToUser;
    }

    public function getUserIdsWhereUserLogin($q)
    {
        if ($q != '') {
            return \DB::table('fef_users')
                ->select('id')
                ->where('user_login', 'LIKE', 'user_phone_' . $q . '')
                ->pluck('id');
        }
        return [];
    }

    private function _searchByTicketQuery(&$query, $q, $user_ids)
    {
        if ($q != '') {
            $query->where('ti_ticket.id', 'LIKE', '' . $q . '')
                ->orWhere('ti_ticket.title', 'LIKE', '%' . $q . '%')
                ->orWhere('ti_ticket.user_id', $q)
                ->orWhere('ti_ticket.to_user_id', $q)
                ->orWhereIn('ti_ticket.user_id', $user_ids)
                ->orWhereIn('ti_ticket.to_user_id', $user_ids);
        }
    }

    private function _getMyTicketQuery($user_id, $q, $user_ids, $ticket_status = null)
    {
        $tickets = \DB::table('ti_ticket')
            ->select('ti_ticket.id', 'ti_ticket_mark.ticket_id', 'ti_ticket.ticket_status', 'ti_ticket_state.date as sdate', 'ti_ticket.updated_at')
            ->join('ti_ticket_state', 'ti_ticket_state.ticket_id', '=', 'ti_ticket.id')
            ->leftjoin('ti_ticket_mark', function ($join) use ($user_id) {
                $join->on('ti_ticket.id', '=', 'ti_ticket_mark.ticket_id')
                    ->on('ti_ticket_mark.user_id', '=', \DB::raw($user_id));
            })
            ->where(function ($query) use ($user_id) {
                $query->where('ti_ticket.user_id', $user_id)
                    ->orWhere('ti_ticket.to_user_id', $user_id);
            })
            ->where(function ($query) use ($q, $user_ids) {
                $this->_searchByTicketQuery($query, $q, $user_ids);
            })
            ->where('ti_ticket.deleted', '0');


        if (isset($ticket_status)) {
            $tickets->where('ti_ticket.ticket_status', $ticket_status);
        }

        return $tickets;
    }

    private function _getMyDepartmentTicketQuery($department_ids, $q, $user_ids, $mark_user_id, $ticket_status = null)
    {
        $tickets = \DB::table('ti_ticket')
            ->select('ti_ticket.id', 'ti_ticket_mark.ticket_id', 'ti_ticket.ticket_status', 'ti_ticket_state.date as sdate', 'ti_ticket.updated_at')
            ->join('ti_ticket_state', 'ti_ticket_state.ticket_id', '=', 'ti_ticket.id')
            ->join('ti_state', 'ti_ticket_state.completed_state_id', '=', 'ti_state.id')
            ->leftjoin('ti_ticket_mark', function ($join) use ($mark_user_id) {
                $join->on('ti_ticket.id', '=', 'ti_ticket_mark.ticket_id')
                    ->on('ti_ticket_mark.user_id', '=', \DB::raw($mark_user_id));
            })
            ->whereIn('ti_state.department_id', $department_ids)
            ->where(function ($query) use ($q, $user_ids) {
                $this->_searchByTicketQuery($query, $q, $user_ids);
            })
            ->where('ti_ticket.deleted', '0');


        if (isset($ticket_status)) {
            $tickets->where('ti_ticket.ticket_status', $ticket_status);
        }

        return $tickets;
    }

    private function _getContentTicketQuery($department_ids, $q, $mark_user_id, $ticket_status = null)
    {
        $tickets = \DB::table('ti_ticket')
            ->select('ti_ticket.id', 'ti_ticket_mark.ticket_id', 'ti_ticket.ticket_status', 'ti_ticket_state.date as sdate', 'ti_ticket.updated_at')
            ->join('ti_ticket_state', 'ti_ticket_state.ticket_id', '=', 'ti_ticket.id')
            ->join('ti_state', 'ti_ticket_state.completed_state_id', '=', 'ti_state.id')
            ->join('ti_response', 'ti_ticket.id', '=', 'ti_response.ticket_id')
            ->leftjoin('ti_ticket_mark', function ($join) use ($mark_user_id) {
                $join->on('ti_ticket.id', '=', 'ti_ticket_mark.ticket_id')
                    ->on('ti_ticket_mark.user_id', '=', \DB::raw($mark_user_id));
            })
            ->whereIn('ti_state.department_id', $department_ids)
            ->where('answer', 'LIKE', "%$q%")
            ->where('ti_ticket.deleted', '0');

        if (isset($ticket_status)) {
            $tickets->where('ti_ticket.ticket_status', $ticket_status);
        }

        return $tickets;
    }

    public function countGetMyTicketsAndMyDepartmentTicket($user_id, $department_ids, $ticket_status = null, $q = '')
    {
        $user_ids = $this->getUserIdsWhereUserLogin($q);
        $myTicketQuery = $this->_getMyTicketQuery($user_id, $q, $user_ids, $ticket_status)
            ->pluck('id')
            ->all();
        $myDepartmentTicketQuery = $this->_getMyDepartmentTicketQuery($department_ids, $q, $user_ids, $user_id, $ticket_status)
            ->pluck('id')
            ->all();
        $contentsTicket = $this->_getContentTicketQuery($department_ids, $q, $user_id, $ticket_status)
            ->pluck('id')
            ->all();

        return collect($myDepartmentTicketQuery)
            ->merge($myTicketQuery)
            ->merge($contentsTicket)
            ->unique()
            ->count();
    }

    public function GetMyTicketsAndMyDepartmentTicketApi($user_id, $department_ids, $offset, $limit, $ticket_status = null, $q = '')
    {
        $user_ids = $this->getUserIdsWhereUserLogin($q);
        $myTicketQuery = $this->_getMyTicketQuery($user_id, $q, $user_ids, $ticket_status);
        $myDepartmentTicketQuery = $this->_getMyDepartmentTicketQuery($department_ids, $q, $user_ids, $user_id, $ticket_status);
        $contentsTicket = $this->_getContentTicketQuery($department_ids, $q, $user_id, $ticket_status);

        $_getTicketStatusValues = $this->_getTicketStatusValues();

        $MyTicketsAndMyDepartmentTicket = $myDepartmentTicketQuery
            ->union($myTicketQuery)
            ->union($contentsTicket)
            ->offset($offset)
            ->limit($limit)
            ->orderBy('ticket_id', 'desc')
            ->orderByRaw("FIELD(ticket_status, $_getTicketStatusValues)")
            ->orderBy('updated_at', 'desc')
            // ->toSql();
            ->pluck('id')
            ->toArray();

        

        $tickets = \DB::table('ti_ticket')
            ->select([
                'ti_ticket.id',
                'ti_ticket.user_id',
                'ti_ticket.to_user_id',
                'ti_ticket.title',
                'ti_ticket.user_visited',
                'ti_ticket.closed',
                'ti_department.title as category',
                'ti_category.id as cid',
                'ti_ticket.course',
                'ti_ticket_state.completed_state_id',
                'ti_state.title as state',
                'ti_ticket_mark.ticket_id',
                'ti_ticket.date',
                'ti_ticket.ticket_priority',
                'ti_ticket.ticket_type',
                'ti_ticket_state.date as sdate',
                'ti_ticket.ticket_status',
                'ti_ticket.rating_level',
                'ti_ticket.average_response',
                'ti_ticket.comment',
                'ti_ticket.updated_at',
                'ti_ticket.isLateResponse',
                'ti_ticket.device_type',
                'ti_ticket.no_answare'
            ])
            ->leftJoin('ti_category', 'ti_ticket.category_id', '=', 'ti_category.id')
            ->leftJoin('ti_ticket_state', 'ti_ticket_state.ticket_id', '=', 'ti_ticket.id')
            ->leftJoin('ti_state', 'ti_ticket_state.completed_state_id', '=', 'ti_state.id')
            ->leftJoin('ti_department', 'ti_department.id', '=', 'ti_state.department_id')
            ->leftJoin('ti_ticket_mark', function ($join) use ($user_id) {
                $join->on('ti_ticket.id', '=', 'ti_ticket_mark.ticket_id')
                    ->where('ti_ticket_mark.user_id', '=', $user_id);
            })
            ->whereIn('ti_ticket.id', $MyTicketsAndMyDepartmentTicket)
            ->orderBy('ti_ticket.id', 'desc')
            ->orderByRaw("FIELD(ticket_status, $_getTicketStatusValues)")
            ->orderBy('ti_ticket.updated_at', 'desc')
            ->get();
        
        $ticketInfo = $tickets->all();
        $filtered_total_tickets = $this->countGetMyTicketsAndMyDepartmentTicket($user_id, $department_ids, $ticket_status, $q );
        $totalAllTickets = \DB::table('ti_ticket')->count();
        
        foreach($ticketInfo as $ticketItem)
        {
            
            $dateString = $ticketItem->date;
            $date = date_parse($dateString);
            $year = $date['year'];
            $month = $date['month'];
            $day = $date['day']; 
            $hour   = $date['hour'];
            $minute = $date['minute'];
            $second = $date['second'];
            
            $jalali_date = $this->gregorian_to_jalali($year, $month, $day, $mod= "-");
            $ticketItem->date = $hour.":".$minute.":".$second." ".$jalali_date;
            
            $sdateString = $ticketItem->sdate;
            $sdate = date_parse($sdateString);
            $syear = $sdate['year'];
            $smonth = $sdate['month'];
            $sday = $sdate['day'];
            $shour   = $sdate['hour'];
            $sminute = $sdate['minute'];
            $ssecond = $sdate['second'];
            
            $jalali_sdate = $this->gregorian_to_jalali($syear, $smonth, $sday, $mod = "-");
            $ticketItem->sdate = $shour.":".$sminute.":".$ssecond." ".$jalali_sdate;
            
            $updated_at_string = $ticketItem->updated_at;
            $updated_at_date = date_parse($updated_at_string);
            $updated_at_year = $updated_at_date['year'];
            $updated_at_month = $updated_at_date['month'];
            $updated_at_day = $updated_at_date['day'];
            $updated_at_hour = $updated_at_date['hour'];
            $updated_at_minute = $updated_at_date['minute'];
            $updated_at_second = $updated_at_date['second'];
            
            $jalali_updated_at = $this->gregorian_to_jalali( $updated_at_year, $updated_at_month , $updated_at_day , $mod = "-" );
            $ticketItem->updated_at = $updated_at_hour.":".$updated_at_minute.":".$updated_at_second." ".$jalali_updated_at;

        }
        
        $response = [
            "ticket_info" => $ticketInfo,
            "filtered_total_tickets" => $filtered_total_tickets
        ];
        
        return response()->json($response, 200, [], JSON_PRETTY_PRINT);

        
        /*
        $comments = \DB::table('ti_ticket')
            ->join('ti_ticket_comments', 'ti_ticket.id', '=', 'ti_ticket_comments.ticket_id')
            ->select([
                'ti_ticket_comments.id as comment_id',
                'ti_ticket_comments.content as ticket_content'
            ])
            ->where('ti_ticket.user_id', $user_id)
            ->get();
        
        
        $ticketInfo = array_map(function($ticketItem) use ($ticketContent) {
            if (!is_array($ticketItem)) {
                $ticketItem = (array)$ticketItem;
            }
            return array_merge($ticketItem, $ticketContent);
        }, $ticketInfo);
        
        
        foreach ($ticketInfo as $ticketItem) {
            if (!is_array($ticketItem)) {
                $ticketItem = (array)$ticketItem;
            }
            $ticketContent = $comments->first()->ticket_content ?? null;
            $ticketItem->ticket_content = $ticketContent;
        }
        
        unset($ticketItem);
        
        foreach ($ticketInfo as $ticketItem) {
            array_push($ticketItem, $ticketContent);
        
        
        $ticketInfo = array_map(function($item) use ($ticketContent) {
            return array_merge($item, $ticketContent);
        }, $ticketInfo);*/
    
    }
    
    public function GetMyTicketsAndMyDepartmentTicket($user_id, $department_ids, $offset, $limit, $ticket_status = null, $q = '')
    {
        $user_ids = $this->getUserIdsWhereUserLogin($q);
        $myTicketQuery = $this->_getMyTicketQuery($user_id, $q, $user_ids, $ticket_status);
        $myDepartmentTicketQuery = $this->_getMyDepartmentTicketQuery($department_ids, $q, $user_ids, $user_id, $ticket_status);
        $contentsTicket = $this->_getContentTicketQuery($department_ids, $q, $user_id, $ticket_status);

        $_getTicketStatusValues = $this->_getTicketStatusValues();

        $MyTicketsAndMyDepartmentTicket = $myDepartmentTicketQuery
            ->union($myTicketQuery)
            ->union($contentsTicket)
            ->offset($offset)
            ->limit($limit)
            ->orderBy('ticket_id', 'desc')
            ->orderByRaw("FIELD(ticket_status, $_getTicketStatusValues)")
            ->orderBy('updated_at', 'desc')
            // ->toSql();
            ->pluck('id')
            ->toArray();

        $result = \DB::table('ti_ticket')
            ->select(
                'ti_ticket.user_id',
                'ti_ticket.to_user_id',
                'ti_ticket.title',
                'ti_ticket.user_visited',
                'ti_ticket.closed',
                'ti_department.title as category',
                'ti_category.id as cid',
                'ti_ticket.course',
                'ti_ticket_state.completed_state_id',
                'ti_state.title as state',
                'ti_ticket.id',
                'ti_ticket_mark.ticket_id',
                'ti_ticket.date',
                'ti_ticket.ticket_priority',
                'ti_ticket.ticket_type',
                'ti_ticket_state.date as sdate',
                'ti_ticket.ticket_status',
                'ti_ticket.rating_level',
                'ti_ticket.average_response',
                'ti_ticket.comment',
                'ti_ticket.updated_at',
                'ti_ticket.isLateResponse',
                'ti_ticket.device_type',
                'ti_ticket.no_answare',
            )
            ->leftJoin('ti_category', 'ti_ticket.category_id', '=', 'ti_category.id')
            ->leftJoin('ti_ticket_state', 'ti_ticket_state.ticket_id', '=', 'ti_ticket.id')
            ->leftJoin('ti_state', 'ti_ticket_state.completed_state_id', '=', 'ti_state.id')
            ->leftJoin('ti_department', 'ti_department.id', '=', 'ti_state.department_id')
            ->leftjoin('ti_ticket_mark', function ($join) use ($user_id) {
                $join->on('ti_ticket.id', '=', 'ti_ticket_mark.ticket_id')
                    ->on('ti_ticket_mark.user_id', '=', \DB::raw($user_id));
            })
            ->whereIn('ti_ticket.id', $MyTicketsAndMyDepartmentTicket)
            ->orderBy('ticket_id', 'desc')
            ->orderByRaw("FIELD(ticket_status, $_getTicketStatusValues)")
            ->orderBy('updated_at', 'desc')
            ->get();
    
    return $result;
    

    }

    public function countOpenTicket($user_id)
    {
        return Ticket::where('user_id', $user_id)->where('ticket_status', 'Replied')->count();
    }

    public function countReviewingTicket($user_id)
    {
        return Ticket::where('user_id', $user_id)->where('ticket_status', 'Reviewing')->count();
    }

    public function getListTickets($user_id)
    {
        return Ticket::where('user_id', $user_id)->get();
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
	
	public function gregorian_to_jalali($gy, $gm, $gd, $mod= '/')
	{
        list($gy, $gm, $gd) = explode('_', $this->tr_num($gy . '_' . $gm . '_' . $gd));
        $g_d_m = array(0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334);
        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
        $days = 355666 + (365 * $gy) + ((int) (($gy2 + 3) / 4)) - ((int) (($gy2 + 99) / 100)) + ((int) (($gy2 + 399) / 400)) + $gd + $g_d_m[$gm - 1];
        $jy = -1595 + (33 * ((int) ($days / 12053)));
        $days %= 12053;
        $jy += 4 * ((int) ($days / 1461));
        $days %= 1461;
        if ($days > 365) {
            $jy += (int) (($days - 1) / 365);
            $days = ($days - 1) % 365;
        }
        if ($days < 186) {
            $jm = 1 + (int) ($days / 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + (int) (($days - 186) / 30);
            $jd = 1 + (($days - 186) % 30);
        }
        
        return ($mod == '') ? array($jy, $jm, $jd) : $jy . $mod . $jm . $mod . $jd;
    } 
    
    public function tr_num($str, $mod = 'en', $mf = '٫')
    {
      $num_a = array('0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '.');
      $key_a = array('۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', $mf);
      return ($mod == 'fa') ? str_replace($num_a, $key_a, $str) : str_replace($key_a, $num_a, $str);
    }
    
    public function insert($insert_data_arr)
    {
        $ticket = new Ticket();
        $ticket->fill($insert_data_arr);
        
        $ticket->user_visited = $insert_data_arr['user_visited'];
        $ticket->ticket_status = $insert_data_arr['ticket_status'];
        $ticket->device_type = 'web';
        $ticket->rating_level = 0;
        $ticket->no_answare = $insert_data_arr['no_answare'];
        
        $ticket->save();
        
        $ticket_id = $ticket->id;
        
        return $ticket_id;
        
        /*return response()->json([
            'message' => 'Ticket inserted successfully',
            201
        ]);*/
    }
    
    public function getListOfTickets($user_id , $department_id = '', $offset , $limit , $ticket_status = '' , $search_query = '')
    {
        
        if(!empty($ticket_status))
        {
            $totalTickets = Ticket::where('ticket_status', $ticket_status)->where('user_id', $user_id)->get()->count();
            $tickets = Ticket::where('ticket_status', $ticket_status)
                            ->where('user_id', $user_id)
                            ->offset($offset)
                            ->limit($limit)
                            ->orderBy('updated_at', 'desc')
                            ->get();
            
        }else if(!empty($search_query)){
            
            $totalTickets = Ticket::where('title', 'like', '%' . $search_query . '%')
                            ->where('user_id', $user_id)
                            ->orWhere('id', 'like', '%' . $search_query . '%')
                            ->orWhere('name', 'like', '%' . $search_query . '%')
                            ->count();
            $tickets = Ticket::where('title', 'like', '%' . $search_query . '%')
                            ->where('user_id', $user_id)
                            ->orWhere('id', 'like', '%' . $search_query . '%')
                            ->orWhere('name', 'like', '%' . $search_query . '%')
                            ->offset($offset)
                            ->limit($limit)
                            ->orderBy('updated_at', 'desc')
                            ->get();
                            
        }else if(!empty($department_id)){
            
        }else{
            $totalTickets = Ticket::where('user_id', $user_id)->get()->count();
            $tickets = Ticket::where('user_id', $user_id)->offset($offset)->limit($limit)->orderBy('updated_at', 'desc')->get();
        }

        $response = [
            "ticket_info" => $tickets,
            "filtered_total_tickets" => $totalTickets,
        ];

        return response()->json($response, 200, [], JSON_PRETTY_PRINT);
    }
    
    public function getTicketByDepartmentId($department_ids , $current_page , $search_query , $ticket_status)
    {
        $limit = 10;
        $offset = ($current_page - 1) * $limit;

        $tickets_info = Ticket::whereIn('category_id', $department_ids)
            ->when($ticket_status, function($query) use ($ticket_status) {
                $query->where('ticket_status', $ticket_status);
            })
            ->when($search_query, function($query) use ($search_query) {
                $query->where(function($q) use ($search_query) {
                    $q->where('title', 'like', "%{$search_query}%")
                      ->orWhere('user_id', 'like', "%{$search_query}%")
                      ->orWhere('id', 'like', "%{$search_query}%")
                      ->orWhere('name', 'like', "%{$search_query}%");
                });
            })
            ->offset($offset)
            ->limit($limit)
            ->orderBy('updated_at', 'desc')
            ->get(); 
                    
        $totalTickets = Ticket::whereIn('category_id', $department_ids)
            ->when($ticket_status, function($query) use ($ticket_status) {
                $query->where('ticket_status', $ticket_status);
            })
            ->when($search_query, function($query) use ($search_query) {
                $query->where(function($q) use ($search_query) {
                    $q->where('title', 'like', "%{$search_query}%")
                      ->orWhere('user_id', 'like', "%{$search_query}%")
                      ->orWhere('id', 'like', "%{$search_query}%")
                      ->orWhere('name', 'like', "%{$search_query}%");
                });
            })
            ->offset($offset)
            ->limit($limit)
            ->orderBy('updated_at', 'desc')
            ->get()
            ->count();
            
        foreach($tickets_info as $ticket_info)
        {
            $ticket_info['category_title'] = trim($this->DepartmentRepository->getTitleById($ticket_info['category_id'])); 
        }
            
        return [
            "tickets_info" => $tickets_info,
            "filtered_total_tickets" => $totalTickets,
            "search_query" => $search_query,
            "ticket_status" => $ticket_status,
        ];

    }
    
    public function getTicketByUserId($user_id , $current_page , $search_query , $ticket_status)
    {
        $limit = 5;
        $offset = ($current_page - 1) * $limit;
        $tickets = Ticket::where('user_id', $user_id)->offset($offset)
            ->when($ticket_status, function($query) use ($ticket_status) {
                $query->where('ticket_status', $ticket_status);
            })
            ->when($search_query, function($query) use ($search_query) {
                $query->where(function($q) use ($search_query) {
                    $q->where('title', 'like', "%{$search_query}%")
                      ->orWhere('user_id', 'like', "%{$search_query}%")
                      ->orWhere('id', 'like', "%{$search_query}%")
                      ->orWhere('name', 'like', "%{$search_query}%");
                });
            })
            ->offset($offset)
            ->limit($limit)
            ->orderBy('updated_at', 'desc')
            ->get();
            
        $totalTickets = Ticket::where('user_id', $user_id)
            ->when($ticket_status, function($query) use ($ticket_status) {
                $query->where('ticket_status', $ticket_status);
            })
            ->when($search_query, function($query) use ($search_query) {
                $query->where(function($q) use ($search_query) {
                    $q->where('title', 'like', "%{$search_query}%")
                      ->orWhere('user_id', 'like', "%{$search_query}%")
                      ->orWhere('id', 'like', "%{$search_query}%")
                      ->orWhere('name', 'like', "%{$search_query}%");
                });
            })
            ->get()
            ->count();
        
        foreach($tickets as $ticket)
        {
            $ticket['category_title'] = trim($this->DepartmentRepository->getTitleById($ticket['category_id'])); 
        }
        
        $response = [
            "tickets_info" => $tickets,
            "filtered_total_tickets" => $totalTickets,
        ];

        return response()->json($response, 200, [], JSON_PRETTY_PRINT);
    }

}