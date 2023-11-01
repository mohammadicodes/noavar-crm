<?php

namespace SalesSystem;

use App\Models\Terms\Terms;
use App\Models\Terms\Relationships;
use App\Post;
use App\PostMeta;

class Products
{
    public function getProductsByLimitOffset($postPerPage = 10)
    {
        $result = [];
        $posts = Post::where('post_type', 'LIKE', 'product')->where('post_status', 'publish')
            ->orderBy("post_date", "desc");

        foreach ($posts->cursorPaginate($postPerPage) as $post) {
            $PostMeta = PostMeta::where("post_id", $post->ID)
                ->whereIn('meta_key', [
                    '_price',
                    '_regular_price',
                    '_sale_price',
                    '_moallef',
                    '_nasher',
                    '_safehat',
                    '_stock',
                    '_yoast_wpseo_primary_product_cat'
                ])
                ->get();

            pdd($PostMeta);
            $result[] = (object) [
                "id" => $post->ID,
                "title" => $post->post_title
            ];
        }

        pdd($result);
    }

}