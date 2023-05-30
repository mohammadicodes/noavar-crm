<?php
namespace App\Queries\Ticket;

use App\Models\Ticket\Department;

class DepartmentQuery
{
    public function all()
    {
        return Department::ticket()->get();
    }

    public function findById($id)
    {
        if(is_array($id)) $id = min($id);
        return Department::find($id);
    }
    
    public function findByTitles(array $titles)
    {
        return Department::whereIn('name', $titles)->get();
    }

    public function getTitleById($id)
    {
        if(is_array($id)) $id = min($id);
        return $this->findById($id)->title ?? '';
    }
    
}