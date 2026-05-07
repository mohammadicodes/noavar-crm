<?php
if (!function_exists('custom_helpers_defined')) {

    function custom_helpers_defined()
    {
        // don't remove this function please.
    }

    function check_overlap($arr1, $arr2)
    {
        return count(array_intersect($arr1, $arr2)) > 0;
    }


    function get_route($routeName)
    {
        $url = url(route($routeName));
        $path = parse_url($url, PHP_URL_PATH);
        $name = basename($path);
        return env('APP_URL') . '/' . $name;
    }

    function arrayToSession($arr)
    {
        foreach ($arr as $key => $val)
            $_SESSION[$key] = $val;
    }

    function pdd()
    {
        $args = func_get_args();
        foreach ($args as $arg)
            dump($arg);

        $trace = debug_backtrace()[0];
        $file = $trace['file'];
        $line = $trace['line'];

        dd("$file:$line");
    }

    function gotoPdd($dir = 'pdd.txt')
    {
        ob_start();

        $args = func_get_args();
        foreach ($args as $arg)
            var_dump($arg);

        $trace = debug_backtrace()[0];
        $file = $trace['file'];
        $line = $trace['line'];

        echo ("$file:$line");

        $result = ob_get_clean();

        file_put_contents($dir, $result);
        exit;
    }

    function getRunFile()
    {
        $trace = debug_backtrace();
        return basename(end($trace)['file']);
    }

    function hydrate($object, $attributes)
    {
        if ($attributes instanceof Illuminate\Database\Eloquent\Model)
            $attributes = $attributes->toArray();

        if (is_array($attributes))
            foreach ($attributes as $key => $value)
                if (property_exists($object, $key))
                    $object->{$key} = $value;

        return $object;
    }

    function arrayWithoutNull($array)
    {
        return array_filter((array) $array, function ($value) {
            return $value !== null;
        });
    }

    function convertFaNumToEn($number)
    {
        $persianDigits = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $englishDigits = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        return str_replace($persianDigits, $englishDigits, $number);
    }

    function convertEaNumToFa($number)
    {
        $persianDigits = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $englishDigits = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        return str_replace($englishDigits, $persianDigits, $number);
    }

    function getAllRecords($table)
    {
        return \DB::table($table)->get();
    }

    function getRecords($table, $field, $value)
    {
        return \DB::table($table)->where($field, $value)->get();
    }

    function getRecord($table, $field, $value)
    {
        return \DB::table($table)->where($field, $value)->first();
    }

    function arrayObjectsToArrays($array)
    {
        return array_map(function ($object) {
            return (array) $object;
        }, $array);
    }

    function removeWordWithSuffix($word, $suffix)
    {
        if (substr($word, -strlen($suffix)) === $suffix)
            return substr($word, 0, -strlen($suffix));

        return $word;
    }

    function forceFilePutContents($filepath, $message)
    {
        $filepath = str_replace('|','-',$filepath);
        try {
            $isInFolder = preg_match("/^(.*)\/([^\/]+)$/", $filepath, $filepathMatches);
            if ($isInFolder) {
                $folderName = $filepathMatches[1];
                $fileName = $filepathMatches[2];
                if (!is_dir($folderName)) {
                    mkdir($folderName, 0777, true);
                }
            }
            file_put_contents($filepath, $message);
        } catch (\Exception $e) {
            echo "ERR: error writing '$message' to '$filepath', " . $e->getMessage();
        }
    }

    function isJson($string)
    {
        json_decode($string);
        return (json_last_error() == JSON_ERROR_NONE) && !is_numeric($string);
    }

    function checkDestructiveUploadedFiles($files)
    {
        foreach ($files as $file) {
            $uploadedFile = $file['tmp_name'][0] ?? $file['tmp_name'];

            $fileExtension = pathinfo($uploadedFile, PATHINFO_EXTENSION);
            if ($fileExtension === 'php')
                die('فایل PHP مجاز نیست.');

            $fileContent = file_get_contents($uploadedFile);
            $isMalicious = preg_match('/<\?php|eval|exec|system|shell_exec|passthru/i', $fileContent);
            if ($isMalicious)
                die('فایل مخرب است.');
        }
    }

    function keepGetParams($withOut = null)
    {
        $getParams = '?';
        if ($withOut !== null)
            if (isset($_GET[$withOut]))
                unset($_GET[$withOut]);

        foreach ($_GET as $key => $value)
            $getParams .= "$key=$value&";

        $currentUrl = $_SERVER['PHP_SELF'] . $getParams;

        return $currentUrl;
    }

    function calcuteVisibleItemCount()
    {
        $visibleItemCount = 11;
        $visibleItemCount = ($visibleItemCount % 2 != 0) ? $visibleItemCount + 1 : $visibleItemCount;

        $HalfVisibleItemCount = $visibleItemCount / 2;

        return ['visibleItemCount' => $visibleItemCount, 'halfVisibleItemCount' => $HalfVisibleItemCount];
    }

    function calcuteStartEndOfPaginateItem($currentPage, $HalfVisibleItemCount, $totalPage)
    {

        if ($currentPage - $HalfVisibleItemCount > 0)
            $startCountPaginate = $currentPage - $HalfVisibleItemCount;
        else
            $startCountPaginate = 1;

        // 14102 + 6 > 14104

        if ($currentPage + $HalfVisibleItemCount < $totalPage)
            $endCountPaginate = $currentPage + $HalfVisibleItemCount;
        else
            $endCountPaginate = $totalPage;

        return ['startCountPaginate' => $startCountPaginate, 'endCountPaginate' => $endCountPaginate];
    }

    if (!function_exists('__')) {
        // override this: laravel/framework/src/Illuminate/Foundation/helpers.php
        // to prevent conflict with WordPress
        function __($key = null, $replace = [], $locale = null)
        {
            if (is_array($replace) === false)
                return $key;
//                return wp__($key, $replace);

            if (is_null($key))
                return $key;

            return trans($key, $replace, $locale);
        }
    }
    
    
    function mergeIntervals($intervals) {
        if (empty($intervals)) return [];

        usort($intervals, function ($a, $b) {
            return $a[0] <=> $b[0];
        });

        $merged = [$intervals[0]];
        foreach ($intervals as $i => $current) {
            $last = &$merged[count($merged) - 1];
            if ($current[0] <= $last[1]) {
                $last[1] = max($last[1], $current[1]);
            } else {
                $merged[] = $current;
            }
        }

        return $merged;
    }
}
