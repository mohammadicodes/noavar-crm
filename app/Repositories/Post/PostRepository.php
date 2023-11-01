<?php

namespace App\Repositories\Post;

use App\Queries\Post\PostQuery;
use App\Models\Terms\Relationships;

class PostRepository
{
    private $PostQuery;

    public function __construct(PostQuery $PostQuery)
    {
        $this->PostQuery = $PostQuery;
    }

    public function all()
    {
        return $this->PostQuery->all();
    }

    public function findById($id)
    {
        return $this->PostQuery->findById($id);
    }

    public function getTypeByProductID($productID)
    {
        // $termsRelationships = Relationships::where('object_id', $productID)->select(\DB::raw("concat('[',GROUP_CONCAT(term_taxonomy_id),']') as product_cats"))->first();

        // if ($termsRelationships) {
        //     $productCatsJson = $termsRelationships->product_cats;

        //     // کلاس محصول تستی برای توسعه
        //     if ($productID == 43396754) {
        //         return ["class"];
        //     }

        //     // کلاس تستی کارشناسی رسمی برای توسعه
        //     if ($productID == 43366253) {
        //         return ["class"];
        //     }

        //     if ($productCatsJson == null && $productID != null) {
        //         $query = "
	    //     SELECT 
	    //         concat('[',GROUP_CONCAT(term_taxonomy_id),']') as `product_cats` 
        //     FROM 
        //         `fef_term_relationships` 
        //     WHERE 
        //         `object_id` = " . $productID . "
	    // ";

        //         $sql = mysqli_query($mysqli, $query);
        //         $row = mysqli_fetch_assoc($sql);
        //         $productCatsJson = $row["product_cats"];
        //     }

        //     if ($productCatsJson == null) {
        //         return ["productCatsJson arg is null in getProductTypes method"];
        //     }

        //     $productCatsArray = json_decode($productCatsJson, true);
        //     $productsMainCats = getProductsMainCats();

        //     $productTypes = [];
        //     foreach ($productsMainCats as $catShortName => $catID) {
        //         if (in_array($catID, $productCatsArray)) {
        //             $productTypes[] = $catShortName;
        //         }
        //     }

        //     if ($productTypes == []) {
        //         $productTypes = ["unknown"];
        //     }

        //     // 	var_dump($productTypes);exit;

        //     return $productTypes;
        // }

        // return $productType;
    }

    public function getProductsMainCats()
    {

        $productsMainCats = [
            "video" => 2151,
            "class" => 1293,
            "ebook" => 1301,
            "book" => 1653,
            "quiz" => 1323,
            "download" => 1654,
            "package" => 1351,
        ];

        return $productsMainCats;
    }

}