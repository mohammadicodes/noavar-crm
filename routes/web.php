<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/artisan', function () {
    return Artisan::call('optimize');
});

Route::resource('/user', App\Http\Controllers\UserController::class);

Route::get('/test', 'App\Http\Controllers\UserController@test');

Route::get('/artisan', function () {
    // فقط دستوراتی که خودمون مجاز می‌دونیم
    $allowed_commands = [
        'cache:clear',
        'config:clear',
        'config:cache',
        'view:clear',
        'route:clear',
        'route:cache',
        'optimize:clear',
        // 'storage:link',
        // 'make:middleware AccessTokenValidation',
        'optimize',
    ];
    return response(['result'=>compact('allowed_commands')]);
});

Route::get('/artisan/{command}', function ($command) {
    // در صورت نیاز decode کردن
    $command = urldecode($command);
    $allowed_commands = [
        'cache:clear',
        'config:clear',
        'config:cache',
        'view:clear',
        'route:clear',
        'route:cache',
        'optimize:clear',
        // 'make:middleware AccessTokenValidation',
        // 'storage:link',
        'optimize',
    ];
    
    if (!in_array($command, $allowed_commands)) {
        abort(403, 'این دستور مجاز نیست.');
    }
    
    if (app()->environment() !== 'local') {
        abort(403, 'Not allowed in production!');
    }
    try {
        $exitCode = Artisan::call($command);
        return  response(['result'=>array_filter(explode(PHP_EOL,Artisan::output()),'trim'),'exitCode'=>$exitCode]);
    } catch (\Exception $e) {
        return response($e->getMessage());
    }
});


// Route::get('/clear-cache', function() {
//     $exitCode = Artisan::call('optimize:clear');
//     dd('optimize cleared');
//     // return what you want
// });

Route::get('logout', 'App\Http\Controllers\UserController@logout')->name('logout');

Route::get('/mainWebsite', 'App\Http\Controllers\HomeController@index')->name('mainWebsite');

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

Route::get('/test', function(){

    $clientId = '492210773008-hu977kfkl5ko09cuch890454am9kqdb8.apps.googleusercontent.com';
    $clientSecret = 'your-client-secret';
    $redirectUri = 'your-redirect-uri';
    $authorizationUrl = 'authorization-url'; // URL احراز هویت سرویس OAuth2
    $tokenUrl = 'token-url'; // URL دریافت توکن سرویس OAuth2
    
    // اطلاعات احراز هویت کاربر
    $code = 'AIzaSyCHBr4fDo1BzxpldP2SQobMIRzoOJPRQlw'; // کد احراز هویت کاربر
    
    $tokenParams = [
        'code' => $code,
        'client_id' => $clientId,
        'client_secret' => $clientSecret,
        'redirect_uri' => $redirectUri,
        'grant_type' => 'authorization_code',
    ];
    
    $client = new Client();
    
    try {
        $response = $client->post($tokenUrl, [
            'form_params' => $tokenParams,
        ]);
    
        $body = json_decode($response->getBody());
        $accessToken = $body->access_token;
    
        // در اینجا می‌توانید از accessToken برای درخواست‌های بعدی خود استفاده کنید.
        echo "accessToken: " . $accessToken;
    } catch (RequestException $e) {
        echo "Error: " . $e->getMessage();
    }
    
})->name('sasada');
