<?php

namespace SalesSystem;

use App\Models\Kosar\MojudiNoavarParsiaOthers;
use App\Models\SalesSystem\Invoices;
use App\Models\SalesSystem\Basket;
use App\Models\SalesSystem\BookMeta;
use App\Models\Kosar\Factor as KosarFactor;

use Carbon\Carbon;

class Products {
    public $postPerPage = 10;

    public function refactorData() {
        \DB::statement("UPDATE `0mojudi_noavar_parsia_others_kowsar`
        SET `Writer` = REPLACE(`Writer`, 'ك', 'ک'),
        `GoodName` = REPLACE(`GoodName`, 'ك', 'ک'),
        `nasher` = REPLACE(`nasher`, 'ك', 'ک'),
        `BookBinding` = REPLACE(`BookBinding`, 'ك', 'ک'),
        `GroupsWhitoutCode` = REPLACE(`GroupsWhitoutCode`, 'ك', 'ک');");

        \DB::statement("UPDATE `0mojudi_noavar_parsia_others_kowsar` SET `Writer` = REPLACE(`Writer`, 'ي', 'ی'), 
        `GoodName` = REPLACE(`GoodName`, 'ي', 'ی'), 
        `nasher` = REPLACE(`nasher`, 'ي', 'ی'),
        `BookBinding` = REPLACE(`BookBinding`, 'ي', 'ی'),
        `GroupsWhitoutCode` = REPLACE(`GroupsWhitoutCode`, 'ي', 'ی');");
    }

    public function getProductById($id) {
        return MojudiNoavarParsiaOthers::where('GoodCode', $id)->first();
    }

    public function getProductsByLimitOffset($customerCode, $page = 1, $q = null, $checked_not_purchased = false) {
        $qArabic = str_replace(['ی', 'ک'], ['ي', 'ك'], $q);
        $OFFSET = $page <= 1 ? 0 : $page * $this->postPerPage;

        // $query = "SELECT * FROM `0mojudi_noavar_parsia_others_kowsar` t WHERE `sendtosite` = 'بله' AND `StackRef` = 1";
        $query = "SELECT * FROM `0mojudi_noavar_parsia_others_kowsar` t WHERE `StackRef` IN(1)";
        $bindings = [];

        if($q) {
            $query .= " AND (`PrivateCodeForSort` LIKE ? OR `Barcode` LIKE ? OR `GoodName` LIKE ? OR `BookBinding` LIKE ? OR `nasher` LIKE ? OR `PrivateCodeForSort` LIKE ? OR `Barcode` LIKE ? OR `GoodName` LIKE ? OR `BookBinding` LIKE ? OR `nasher` LIKE ?)";
            $bindings = array_fill(0, 5, "%$q%");
            $bindings[5] = "%$qArabic%";
            $bindings[6] = "%$qArabic%";
            $bindings[7] = "%$qArabic%";
            $bindings[8] = "%$qArabic%";
            $bindings[9] = "%$qArabic%";
        }

        if($checked_not_purchased) {
            $query .= " AND NOT EXISTS(
                SELECT sb.item_id FROM `salessystem__basket` sb 
                WHERE t.id = sb.item_id and sb.customer_code = ?
            )";
            $bindings[] = $customerCode;
        }

        $query .= " ORDER by `id` DESC LIMIT ? OFFSET ?";

        $bindings[] = $this->postPerPage;
        $bindings[] = $OFFSET;

        $result = \DB::select($query, $bindings);

        return $result;
    }

    public function getCountProductsByLimitOffset() {
        $posts = \DB::select("SELECT COUNT(t.ID) as c FROM `fef_posts` t 
        WHERE EXISTS(
            SELECT tt.term_taxonomy_id FROM `fef_term_relationships` tt 
            WHERE t.ID = tt.object_id AND tt.term_taxonomy_id = 1653
        );");

        return $posts[0]->c;
    }

    public function getOrdersByUserId($userId) {
        return Invoices::with('customer')->where('user_id', $userId)->orderBy('id', 'desc')->get();
    }

    public function getAllOrders() {
        return Invoices::with('customer')->orderBy('id', 'desc')->get();
    }

    public function getInvoice($id) {
        return Invoices::with('customer', 'user')->where('id', $id)->first();
    }

    public function getKosarInvoiceByOrderCode($OrderID) {
        return KosarFactor::where('OrderID', $OrderID)->first();
    }

    public function removeInvoice($id) {
        $invoice = Invoices::with('customer', 'user')->where('id', $id)->first();
        if($invoice)
            if($invoice->export_xml == 0)
                return $invoice->delete();

        return false;
    }

    public function getBasketByInvoiceId($InvoiceId, $with = ['customer', 'user', 'mojudi_noavar_parsia']) {
        if($with) {
            return Basket::with($with)->where('invoice_id', $InvoiceId)->get();
        }
        return Basket::where('invoice_id', $InvoiceId)->get();
    }

    public function getOrderStatusText($order_status) {
        $order_status_txt = [
            "Registered" => 'ثبت شده',
            "Reviewed" => 'بررسی شده',
            "Invoiced" => 'فاکتور شده',
            "Sended" => 'ارسال شده',
        ];

        return $order_status_txt[$order_status] ?? $order_status_txt['Registered'];
    }

    public function getOrderStatusLable($order_status) {
        $order_status_txt = [
            "Registered" => '<span class="badge text-bg-primary">'.$this->getOrderStatusText($order_status).'</span>',
            "Reviewed" => '<span class="badge text-bg-warning">'.$this->getOrderStatusText($order_status).'</span>',
            "Invoiced" => '<span class="badge text-bg-info">'.$this->getOrderStatusText($order_status).'</span>',
            "Sended" => '<span class="badge text-bg-success">'.$this->getOrderStatusText($order_status).'</span>',
        ];

        return $order_status_txt[$order_status] ?? $order_status_txt['Registered'];
    }

    public function isBookMeta($id, $key) {
        return BookMeta::where('item_id', $id)->where('meta_key', $key)->has();
    }

    public function getBookMeta($id, $key) {
        return BookMeta::where('item_id', $id)->where('meta_key', $key)->first();
    }

    public function getAllBookMeta($id) {
        return BookMeta::where('item_id', $id)->pluck('meta_value', 'meta_key');
    }

    public function toggleBookMeta($id, $key, $val) {
        $bookMeta = BookMeta::where('item_id', $id)->where('meta_key', $key)->first();
        if($bookMeta) {
            $bookMeta->delete();
            return false;
        }

        $bookMeta = new BookMeta();
        $bookMeta->item_id = $id;
        $bookMeta->meta_key = $key;
        $bookMeta->meta_value = $val;
        $bookMeta->save();

        return true;
    }

    public function getProductsInBookMeta($key, $limit = 50) {
        $query = "SELECT * FROM `0mojudi_noavar_parsia_others_kowsar` t WHERE `sendtosite` = 'بله' AND `StackRef` = 1 
        AND GoodCode IN(select item_id from`salessystem__book_meta` WHERE `meta_key` = ? ORDER by `id` DESC) LIMIT ?";

        $bindings = [$key, $limit];

        $result = \DB::select($query, $bindings);

        return $result;
    }

    public function getTopProductsFrequentPurchases($customerCode, $limit = 50) {
        $query = "SELECT * FROM `0mojudi_noavar_parsia_others_kowsar` t WHERE `sendtosite` = 'بله' AND `StackRef` = 1 
        AND GoodCode IN(select item_id from`salessystem__basket` WHERE `customer_code` = ? ORDER BY `count` DESC) LIMIT ?";
        $bindings = [$customerCode, $limit];

        $result = \DB::select($query, $bindings);
        if(!$result) {
            $query = "SELECT * FROM `0mojudi_noavar_parsia_others_kowsar` t WHERE `sendtosite` = 'بله' AND `StackRef` = 1 
        AND GoodCode IN(select item_id from`salessystem__basket` ORDER BY `count` DESC) LIMIT ?";
            $bindings = [$limit];

            $result = \DB::select($query, $bindings);
        }

        return $result;
    }

    public function getTopProductsNew($limit = 50) {
        $query = "SELECT * FROM `0mojudi_noavar_parsia_others_kowsar` t WHERE t.`sendtosite` = 'بله' AND t.`StackRef` = 1 
        AND t.nasher IN('پارسیا','نوآور') 
        AND t.PrivateCodeForSort NOT LIKE '%/%' 
        AND NOT EXISTS(SELECT 0 FROM `0mojudi_noavar_parsia_others_kowsar` tt WHERE tt.PrivateCodeForSort LIKE CONCAT(t.PrivateCodeForSort, '%/%'))
        ORDER BY `id` DESC LIMIT ?";
        $bindings = [$limit];

        return \DB::select($query, $bindings);
    }

    public function getTopProductsBookUpdated($limit = 50) {
        $query = "SELECT * FROM `0mojudi_noavar_parsia_others_kowsar` t WHERE t.`sendtosite` = 'بله' AND t.`StackRef` = 1 
        AND t.PrivateCodeForSort IN(SELECT MAX(PrivateCodeForSort) AS LatestCode FROM 0mojudi_noavar_parsia_others_kowsar WHERE PrivateCodeForSort LIKE '%/%' GROUP BY SUBSTRING_INDEX(PrivateCodeForSort, '/', 1))
        ORDER BY `id` DESC LIMIT ?";
        $bindings = [$limit];

        return \DB::select($query, $bindings);
    }

    public function getTopProductsNotPurchased($customerCode, $limit = 50) {
        $query = "SELECT * FROM `0mojudi_noavar_parsia_others_kowsar` t WHERE t.`sendtosite` = 'بله' AND t.`StackRef` = 1 
        AND NOT EXISTS(SELECT sb.item_id FROM `salessystem__basket` sb WHERE t.id = sb.item_id and sb.customer_code = ?)
        ORDER BY `id` DESC LIMIT ?";
        $bindings = [$customerCode, $limit];

        return \DB::select($query, $bindings);
    }

    public function getMojodiOfProductInSite($Main_Code) {
        $result = \DB::select("SELECT t.meta_value as `mojudi` FROM `fef_postmeta`  t WHERE EXISTS(
                SELECT tt.post_id FROM `fef_postmeta` tt where tt.meta_key = '_sku' and tt.meta_value = ? and tt.post_id = t.post_id limit 1 
            ) 
            and t.meta_key = '_stock' limit 1;", [$Main_Code]);

        return $result ? $result[0]->mojudi : 0;
    }

    public function getProductsByIds($ids) {
        $ids = (array)$ids;
        $query = "SELECT * FROM `0mojudi_noavar_parsia_others_kowsar` t WHERE `sendtosite` = 'بله' AND `StackRef` = 1 AND `GoodCode` IN(".join(',', $ids).")";

        return \DB::select($query);
    }

    public function getNumberOfOrdersByCustomerCode($customerCode) {
        return Invoices::where('customer_code', $customerCode)->count();
    }

    public function getTotalSumAmountOrdersByCustomerCode($customerCode) {
        return Invoices::where('customer_code', $customerCode)->sum('amount');
    }

    public function getLastOrderDateByCustomerCode($customerCode) {
        return Invoices::where('customer_code', $customerCode)->max('created_at');
    }

    public function getAverageTimeIntervalOfOrdersByCustomerCode($customerCode) {
        $orders = Invoices::where('customer_code', $customerCode)->get(['created_at']);

        $averageTimeIntervals = [];
        $count = count($orders);

        for($i = 0; $i < $count - 1; $i++) {
            $currentRecord = $orders[$i];
            $nextRecord = $orders[$i + 1];

            $timeInterval = $nextRecord->created_at->diffInMinutes($currentRecord->created_at);
            $averageTimeIntervals[] = $timeInterval;
        }

        $averageTimeIntervalInMinutes = count($averageTimeIntervals) > 0 ? array_sum($averageTimeIntervals) / count($averageTimeIntervals) : 0;

        $averageTimeIntervalFormatted = Carbon::now()->addMinutes($averageTimeIntervalInMinutes)->diffForHumans([
            'parts' => 2,
            'short' => true,
            'syntax' => Carbon::DIFF_ABSOLUTE
        ]);
        
        return $averageTimeIntervalFormatted;
    }

}