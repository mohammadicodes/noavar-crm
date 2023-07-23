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
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        // Extract the token from the Authorization header
        if( $request->hasHeader('token') ){
            $token = $request->header('token');
        }
        if( $request->hasHeader('Token') ){
            $token = $request->header('Token');
        }

        // If the token is invalid, return an error response
        if (!$this->isValidToken($token)) {
            return response()->json(['error' => 'Invalid token'], 401);
        }
        
        $request->merge(['userToken' => $token]);

        // If the token is valid, proceed with the request
        return $next($request);
    }
    
    private function isValidToken($token)
    {
        
        
        // TODO: Implement your token validation logic here
        
        

        // Return true if the token is valid, false otherwise
        return true;
    }
    
}
