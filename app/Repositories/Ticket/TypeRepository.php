<?php
namespace App\Repositories\Ticket;

use App\Queries\Ticket\TypeQuery;
use Illuminate\Support\Str;

class TypeRepository
{
    
    private $TypeQuery;

    public function __construct(TypeQuery $TypeQuery)
    {
        $this->TypeQuery = $TypeQuery;
    }
    
    public function all()
    {
        return $this->TypeQuery->all();
    }
    
    public function findById($id)
    {
        return $this->TypeQuery->findById($id);
    }
}