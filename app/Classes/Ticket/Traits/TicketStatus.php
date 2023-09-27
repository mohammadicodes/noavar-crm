<?php

namespace Ticket\Traits;

trait TicketStatus
{
    public function textTicketStatus($status = null)
	{
		$statuses = [
			'Pending Review' => 'در انتظار بررسی',
			'Reviewing' => 'در حال بررسی',
			'Replied' => 'پاسخ داده شده',
			'Closed' => 'بسته شده',
			'Group Send' => 'اطلاع رسانی'
		];

		return $statuses[$status] ?? $statuses;
	}

	public function labelTicketStatus($status)
	{
		$statuses = [
			'Pending Review' => '<span class="badge bg-info">' . $this->textTicketStatus('Pending Review') . '</span>',
			'Reviewing' => '<span class="badge bg-warning">' . $this->textTicketStatus('Reviewing') . '</span>',
			'Replied' => '<span class="badge bg-primary">' . $this->textTicketStatus('Replied') . '</span>',
			'Closed' => '<span class="badge bg-success">' . $this->textTicketStatus('Closed') . '</span>',
			'Group Send' => '<span class="badge bg-danger">' . $this->textTicketStatus('Group Send') . '</span>',
		];

		return $statuses[$status] ?? $statuses['Pending Review'];
	}
}
