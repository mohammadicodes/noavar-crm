<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ApiValidateToken
{
    public function handle(Request $request, Closure $next)
    {
        // Check if the token exists in the request headers
        if (!$request->hasHeader('token') && !$request->hasHeader('Token')) {
            return response()->json([
                "result" => [],
                "msg" => "Error: Unauthorized",
                "code" => 401,
                "status" => false,
                "token" => null,
            ], 401);
        }

        // Extract the token from the Authorization header
        if( $request->hasHeader('token') ){
            $token = $request->header('token');
        }
        if( $request->hasHeader('Token') ){
            $token = $request->header('Token');
        }
        
        $userID_providedByRoute = $request->route('userID');
        
        // $validate_token = ( new \Noavarpub\Crm\NoavarJWT() )->validate_token( $token );
		// $userID_providedByJwtToken = $validate_token['user_id'];
        
        // // If the token is invalid, return an error response
        // if( $userID_providedByJwtToken != $userID_providedByRoute ) {
        //     return response()->json([
        //         "result" => [],
        //         "msg" => "Error: Invalid token. Provided userID by the (token) is not equal to provided userID by the (route).",
        //         "code" => 401,
        //         "status" => false,
        //         "token" => null,
        //     ], 401);
        // }
        
        $request->merge(['userToken' => $token]);

        // If the token is valid, proceed with the request
        return $next($request);
    }
    
}
