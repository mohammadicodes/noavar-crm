<?php

namespace SalesSystem;

use App\Models\Terms\Terms;
use App\Models\Terms\Relationships;
use App\Post;
use App\PostMeta;

class Products
{
    public $postPerPage = 10;
    public function getProductsByLimitOffset($page = 1, $q = null)
    {
        $OFFSET = $page <= 1 ? 0 : $page * $this->postPerPage;
        if ($q != null) {
            // \DB::enableQueryLog(); // Enable query log
            $result = \DB::select("SELECT * FROM `0mojudi_noavar_parsia_kowsar` t WHERE `StackRef` = 1 AND (`PrivateCodeForSort` LIKE ? OR `Barcode` LIKE ? OR `GoodName` LIKE ? OR `BookBinding` LIKE ? OR `nasher` LIKE ?) ORDER by `id` DESC LIMIT ? OFFSET ?", ["%$q%", "%$q%", "%$q%", "%$q%", "%$q%", $this->postPerPage, $OFFSET]);
            // dd(\DB::getQueryLog()); // Show results of log
        } else {
            $result = \DB::select("SELECT * FROM `0mojudi_noavar_parsia_kowsar` t WHERE `StackRef` = 1 ORDER by `id` DESC LIMIT ? OFFSET ?;", [$this->postPerPage, $OFFSET]);
        }

        return $result;
    }

    public function getCountProductsByLimitOffset()
    {
        $posts = \DB::select("SELECT COUNT(t.ID) as c FROM `fef_posts` t 
        WHERE EXISTS(
            SELECT tt.term_taxonomy_id FROM `fef_term_relationships` tt 
            WHERE t.ID = tt.object_id AND tt.term_taxonomy_id = 1653
        );");

        return $posts[0]->c;
    }
}