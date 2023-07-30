<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ApiSaveAccessLogs
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        
		$log = [];
        
        // Set startTime and memoryUsageStart before processing request
        $startTime = microtime(true);
        $memoryUsageStart = memory_get_usage();
        
        // Request Info
        $log["utcDate"] = gmdate('Y-m-d H:i:s');
        $log["utcTimestamp"] = time();
        $log["method"] = $request->getMethod();
        $log["url"] = $request->fullUrl();

        // Sender Info
        $log["ip"] = $request->ip();
        $log["agent"] = $request->header('User-Agent');
        $log["payload"] = $request->all();
        $log["headers"] = $request->headers->all();

        
        $laravelApiAccessLogsDir = $_SERVER["DOCUMENT_ROOT"] . "/storage/logs/projects/laravel-core/api/access_logs/";
        $routeAsString = @explode("?", @explode("/api/", $request->fullUrl())[1])[0];
        $routeAsString = preg_replace('/\/\d+\//', '/{number}/', $routeAsString);
        $routeAsString = preg_replace('/\/videos\/\_(.*)\//', '/videos/{videoToken}/', $routeAsString);
        $routeAsString = str_replace("/", " | ", $routeAsString);
        $today = gmdate('Y-m-d');
        $logFileDir = $laravelApiAccessLogsDir. $routeAsString."/" . $today."/";
        $logFileName = microtime(true) . "-" . rand(1000,9999) . ".json";
        
        $logFileAddress = $logFileDir . $logFileName;
        
        // Write at least request and sender info before processing request.
        forceFilePutContents($logFileAddress, json_encode($log));
        
        
        // Proceed with the request handling
        $response = $next($request);
        
        // Calculate Executed Info
        $log["timeDurationSeconds"] = round(microtime(true) - $startTime, 5);
        $log["memoryUsageBytes"] = memory_get_usage() - $memoryUsageStart;

        // Response Info
        $log["httpResponseCode"] = $response->getStatusCode();
        $log["responseBody"] = $response->getContent();
        
        // Write complete log after processing if it was NOT exit during response in another PHP file.
        forceFilePutContents($logFileAddress, json_encode($log));
        
        return $response;
    }
}