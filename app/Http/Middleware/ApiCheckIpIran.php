<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use IranIPRange\IranIPRange;
use Illuminate\Http\Response;

class ApiCheckIpIran {
    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     *
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse|Response|void
     */
    public function handle( Request $request, Closure $next ) {
        $user_ip       = $request->getClientIp();
        $iran_ip_range = new IranIPRange();
        $ip_is_in_iran = $iran_ip_range->check_ip_is_in_iran( $user_ip );
        if ( ! $ip_is_in_iran ) {
            $response = [
                'result' => ['ip'=>$user_ip],
                'msg'    => "وی‌پی‌ان شما متصل است و ممکن است در استفاده از برنامه اختلال ایجاد کند. (آی‌پی شما: {$user_ip} ) اگر پس از خاموش کردن وی‌پی‌ان مشکل برطرف نشد لطفا با واحد فنی تماس بگیرید: 021-66484191",
                'status' => false,
                'token'  => $request->header( 'Token' ),
                'code'=> Response::HTTP_FORBIDDEN,
            ];

            return response()
                ->json( $response,Response::HTTP_FORBIDDEN );
        }

        return $next( $request );
    }
}
