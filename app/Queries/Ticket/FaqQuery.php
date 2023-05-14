<?php
namespace App\Queries\Ticket;

use App\Models\Ticket\Faq;

class FaqQuery
{
    public function all()
    {
        return Faq::all();
    }

    public function findById($id = 0)
    {
        return Faq::find($id);
    }
    
    public function getFaqByDepartment($departmentId) {
        return \DB::table('ti_state')
        ->join('ti_category', 'ti_category.states', 'like', \DB::raw("CONCAT('%', ti_state.id, '%')"))
        ->join('ti_faq', 'ti_faq.category_id', '=', 'ti_category.id')
        ->where('ti_state.department_id', $departmentId)
        ->select('ti_faq.*')
        ->get();;
    }
    
    public function getFaqByCategoryIdAndShowStatus($category_id){
        return Faq::where('category_id',$category_id)->where('show' ,1)->get();
    }
}