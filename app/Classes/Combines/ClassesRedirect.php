<?php
namespace Combines;

use \App\Post;

class ClassesRedirect 
{
	public function __construct()
	{

	}

    public function all(){
        $classes_redirect = \DB::select("SELECT * FROM `0classes_redirect`;");

        foreach ($classes_redirect as &$row) {
            $redirect_this_class = Post::where("ID", $row->redirect_this_class)->first();
            if($redirect_this_class){
                $row->redirect_this_class_title = $redirect_this_class->post_title;
            }

            $to_this_class = Post::where("ID", $row->to_this_class)->first();
            if($to_this_class){
                $row->to_this_class_title = $to_this_class->post_title;
            }
            
        }

        return $classes_redirect;
    }
}