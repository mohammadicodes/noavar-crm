<?php
namespace App\Repositories\Ticket;

use App\Queries\Ticket\FaqQuery;


class FaqRepository
{
    
    private $FaqQuery;

    public function __construct(FaqQuery $FaqQuery)
    {
        $this->FaqQuery = $FaqQuery;
    }

    public function all()
    {
        return $this->FaqQuery->all();
    }

    public function findById($id)
    {
        return $this->FaqQuery->findById($id);
    }
    
    function getFaqByDepartment($departmentId) {
        return $this->FaqQuery->getFaqByDepartment($departmentId);
    }
    
    function getFaqByCategoryIdAndShowStatus($category_id) {
        return $this->FaqQuery->getFaqByCategoryIdAndShowStatus($category_id);
    }
    
}