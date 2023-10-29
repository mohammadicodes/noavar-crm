<?php
namespace Combines;

use \App\Post;

class ClassesRedirect
{
    public function __construct()
    {

    }

    public function all()
    {
        $classes_redirect = \DB::select("SELECT * FROM `0classes_redirect`;");

        foreach ($classes_redirect as &$row) {
            $redirect_this_class = Post::where("ID", $row->redirect_this_class)->first();
            $row->redirect_this_class_title = '';
            if ($redirect_this_class) {
                $row->redirect_this_class_title = $redirect_this_class->post_title;
            }

            $to_this_class = Post::where("ID", $row->to_this_class)->first();
            $row->to_this_class_title = '';
            if ($to_this_class) {
                $row->to_this_class_title = $to_this_class->post_title;
            }

        }

        return $classes_redirect;
    }

    public function addNewClassCombine($redirect_this_class, $to_this_class, $dates)
    {
        return \DB::statement("INSERT INTO `0classes_redirect`(`redirect_this_class`, `to_this_class`, `combine_jdate`) VALUES(?,?,?)", [$redirect_this_class, $to_this_class, $dates]);
    }

    public function reGenerateDatesClass($id, $dates)
    {
        return \DB::statement("UPDATE `0classes_redirect` SET `combine_jdate` = ? WHERE `id` = ?", [$dates, $id]);
    }
    
    public function removeClass($id){
        return \DB::statement("DELETE FROM `0classes_redirect` WHERE `id` = ?", [$id]);
    }

}