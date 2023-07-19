<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ForceJsonResponse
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
		
		
		if ( stristr($request->fullUrl(), 'justGetRequestInfo') !== false) {
            $currentFullURL = $request->fullUrl();
        
            $currentFullURL = str_replace("?justGetRequestInfo=", "", $currentFullURL);
            $currentFullURL = str_replace("&justGetRequestInfo=", "", $currentFullURL);
        
            $headers = $request->header();
            unset($headers["Host"]);
            unset($headers["Accept"]);
            unset($headers["Content-Length"]);
            unset($headers["Content-Type"]);
            unset($headers["host"]);
            unset($headers["accept"]);
            unset($headers["content-length"]);
            unset($headers["content-type"]);
            
            $queries = $request->all();
            unset($queries["justGetRequestInfo"]);
        
            $array = [
                "Request-URL" => $currentFullURL,
                "Request-Method" => $request->method(),
                "Request-Queries" => $queries,
                "Request-Headers" => $headers,
            ];
        
            return response()->json($array);
        }
		
		
		
		
        $response = $next($request);

        $response->headers->set('Content-Type', 'application/json');

        return $response;
    }
}