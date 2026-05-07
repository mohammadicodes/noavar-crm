<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Noavarpub\Crm\NoavarJWT;
use Illuminate\Support\Facades\DB;

class AccessTokenValidation
{
    
    private $NoavarJWT;
    
    public function __construct(NoavarJWT $NoavarJWT)
    {
        $this->NoavarJWT = $NoavarJWT;
    } 
     
    public function handle(Request $request, Closure $next)
    {
        $token = $request->header('token') ?? $request->header('Token');
        
        if (!$token) {
            return response()->json([
                "message" => "Missing authentication token",
                "code" => 401,
            ], 401);
        }
        
        $token_info = $this->NoavarJWT->decode( $token );
        $user_id = $token_info->user_id ?? null;
        $date = new \DateTime(null, new \DateTimeZone('Asia/Tehran'));
        $current_time = $date->format('Y-m-d H:i:s');
        
        if ($user_id == null) {
            return response()->json([
                "message" => "Invalid token payload",
                "code" => 401,
            ], 401);
        }
        
        $user_token_info = DB::table('fef_jwt_tokens')->where('user_id', $user_id)->where( 'token', $token )->orderBy( 'id', 'DESC' )->get();
        $expire_at = $user_token_info[0]->expire_at;
        $expired = $user_token_info[0]->expired;
        
        if ($current_time > $expire_at || $expired == 1) {
            return response()->json([
                "message" => "Token has expired",
                "code" => 401,
            ], 401);

        } else {
            $request->merge(['user_id' => $user_id]);
            
        }

        return $next($request);
    }
}