<?php
namespace App\Repositories\Ticket;

use App\Queries\Ticket\AttachQuery;
use Illuminate\Support\Str;

class AttachRepository
{
    
    private $AttachQuery;

    public function __construct(AttachQuery $AttachQuery)
    {
        $this->AttachQuery = $AttachQuery;
    }
    
    public function all()
    {
        return $this->AttachQuery->all();
    }
    
    public function findById($id)
    {
        return $this->AttachQuery->findById($id);
    }
    
    public function getAttachByResponseId($ResponseId)
    {
        return $this->AttachQuery->getAttachByResponseId($ResponseId);
    }
}

