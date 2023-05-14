<?php
namespace App\Queries\Ticket;

use App\Models\Ticket\Category;

class CategoryQuery
{
    public function all()
    {
        return Category::all();
    }

    public function findById($id = 0)
    {
        return Category::find($id);
    }
    
    public function findByParentId($id)
    {
        return Category::where('parent_id', $id)->get();
    }
    
    public function getParentIdIsNull()
    {
        return Category::whereNull('parent_id')->get();
    }
    
    public function getParentIdIsNotNull()
    {
        return Category::whereNotNull('parent_id')->get();
    }
    
    public function getCategoriesByState($state_id)
    {
        return Category::select('category.id', 'category.parent_id', 'category.title', 'category.states', 'category.desc', 'parent.title as parent')
                ->leftJoin('category as parent', 'parent.id', '=', 'category.parent_id')
                ->where('category.states', 'like', "%$state_id%")
                ->get();
    }
    
    public function getCategoriesWithParent()
    {
        return Category::select([
                'category.id',
                'category.parent_id',
                'category.title',
                'category.states',
                'category.desc',
                'parent.title as parent'
            ])
            ->leftJoin('category as parent', 'parent.id', '=', 'category.parent_id')
            ->get();
    }
    
    public function getParentId($id)
    {
        $category = Category::select('parent_id')->where('id', $id)->first();
        return $category->parent_id;
    }
}