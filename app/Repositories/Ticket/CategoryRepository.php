<?php
namespace App\Repositories\Ticket;

use App\Queries\Ticket\CategoryQuery;
use Illuminate\Support\Str;

class CategoryRepository
{
    
    private $CategoryQuery;
    public $Intermediary;

    public function __construct(CategoryQuery $CategoryQuery)
    {
        $this->CategoryQuery = $CategoryQuery;
    }
    
    public function findById($id)
    {
        return $this->CategoryQuery->findById($id);
    }
    
    public function findByParentId($id)
    {
        if(is_null($id))
            return $this->getCategoriesByParentIdIsNull()->where('id', '>', 0);
        else
            return $this->CategoryQuery->findByParentId($id);
    }
    
    public function getCategoriesByParentIdIsNull()
    {
        return $this->CategoryQuery->getParentIdIsNull();
    }
    
    public function getCategoriesByParentIdIsNotNull()
    {
        return $this->CategoryQuery->getParentIdIsNotNull();
    }
    
    public function getState($category_id)
    {
        $category = $this->findById($category_id);
        return $category->states;
    }
    
    public function getCategoriesByState($state_id)
    {
        return $this->CategoryQuery->getCategoriesByState($state_id);
    }
    
    public function getCategoriesWithParent()
    {
        return $this->CategoryQuery->getCategoriesWithParent();
    }
    
    public function getParentId($id)
    {
        return $this->CategoryQuery->getParentId($id);
    }
}

