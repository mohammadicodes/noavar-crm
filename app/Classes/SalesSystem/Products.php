<?php

namespace SalesSystem;

use App\Models\Terms\Terms;
use App\Models\Terms\Relationships;
use App\Post;
use App\PostMeta;

class Products
{
    public function getProductsByLimitOffset($page = 1, $postPerPage = 10)
    {
        $OFFSET = $page <= 1 ? 0 : $page * $postPerPage;
        $result = [];
        $posts = \DB::cursor("SELECT * FROM `fef_posts` t 
        WHERE EXISTS(
            SELECT tt.term_taxonomy_id FROM `fef_term_relationships` tt 
            WHERE t.ID = tt.object_id AND tt.term_taxonomy_id = 1653
        ) ORDER by `ID` LIMIT ? OFFSET ?;", [$postPerPage, $OFFSET]);

        foreach ($posts as $post) {
            $PostMeta = PostMeta::where("post_id", $post->ID)
                ->whereIn('meta_key', [
                    '_price',
                    '_regular_price',
                    '_sale_price',
                    '_moallef',
                    '_nasher',
                    '_safehat',
                    '_PrintYear',
                    '_PrintPeriod',
                    '_stock',
                    '_yoast_wpseo_primary_product_cat'
                ])
                ->pluck('meta_value', 'meta_key')->toArray();

            $cat_name = '';

            if (isset($PostMeta['_yoast_wpseo_primary_product_cat'])) {
                $cat = Terms::where('term_id', $PostMeta['_yoast_wpseo_primary_product_cat'])->first();
                if (isset($cat)) {
                    $cat_name = $cat->name;
                }
            }

            $result[] = (object) array_merge([
                "id" => $post->ID,
                "title" => $post->post_title,
                "cat_name" => $cat_name,
            ], $PostMeta);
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