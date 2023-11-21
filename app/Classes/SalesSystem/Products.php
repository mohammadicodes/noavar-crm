<?php

namespace SalesSystem;

class Products
{
    public $postPerPage = 10;
    public function getProductsByLimitOffset($page = 1, $q = null)
    {
        $qArabic = str_replace(['ی', 'ک'], ['ي', 'ك'], $q);
        $OFFSET = $page <= 1 ? 0 : $page * $this->postPerPage;

        $query = "SELECT * FROM `0mojudi_noavar_parsia_kowsar` t WHERE `sendtosite` = 'بله' AND `StackRef` = 1";
        $bindings = [];

        if ($q != null) {
            $query .= " AND (`PrivateCodeForSort` LIKE ? OR `Barcode` LIKE ? OR `GoodName` LIKE ? OR `BookBinding` LIKE ? OR `nasher` LIKE ? OR `PrivateCodeForSort` LIKE ? OR `Barcode` LIKE ? OR `GoodName` LIKE ? OR `BookBinding` LIKE ? OR `nasher` LIKE ?)";
            $bindings = array_fill(0, 5, "%$q%");
            $bindings[5] = "%$qArabic%";
            $bindings[6] = "%$qArabic%";
            $bindings[7] = "%$qArabic%";
            $bindings[8] = "%$qArabic%";
            $bindings[9] = "%$qArabic%";
        }

        $query .= " ORDER by `id` DESC LIMIT ? OFFSET ?";
        $bindings[] = $this->postPerPage;
        $bindings[] = $OFFSET;

        $result = \DB::select($query, $bindings);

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