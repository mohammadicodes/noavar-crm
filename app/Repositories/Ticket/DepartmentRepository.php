<?php
namespace App\Repositories\Ticket;

use App\Queries\Ticket\DepartmentQuery;
use Illuminate\Support\Str;

class DepartmentRepository
{
    
    private $DepartmentQuery;

    public function __construct(DepartmentQuery $DepartmentQuery)
    {
        $this->DepartmentQuery = $DepartmentQuery;
    }
    
    public function all()
    {
        return $this->DepartmentQuery->all();
    }
    
    public function findById($id)
    {
        return $this->DepartmentQuery->findById($id);
    }
    
    public function getTitleById($id)
    {
        return $this->DepartmentQuery->getTitleById($id);
    }
    
    public function getIdbyTitle($title)
    {
        return $this->DepartmentQuery->findByTitles($title);
    }
}

