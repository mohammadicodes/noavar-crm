<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use IranIPRange\IranIPRange;
/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

// Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//     return $request->user();
// });

// Middlewares:
// - Save Each Access Log As One Json File
Route::group( [
    'middleware' => [
        'api.save.access.logs',
    ]
], function () {

    // Middlewares:
    // - Force Json Response
    // - Return Request Info If Url "justGetRequestInfo" Parameter Is Set
    Route::group( [
        'middleware' => [
            'api.json.response',
            'api.request.info.requests',
            'api.check.ip.iran',
            'api.validate.token'
        ]
    ], function () {

        // نسخه 1
        Route::group( [ 'prefix' => '/v1' ], function () {

            // کاربران (users)
            Route::group( [ 'prefix' => '/users' ], function () {

                // یک کاربر میهمان (بدون توکن) (guest)
                Route::group( [ 'prefix' => '/guest' ], function () {

                    // احراز هویت و گرفتن مجوزهای کاربر میهمان (auth)
                    Route::group( [ 'prefix' => '/auth' ], function () {

                        // اقدامات ورود به حساب برای احراز هویت کاربر میهمان (signin)
                        Route::group( [ 'prefix' => '/signin' ], function () {
                            // ارسال یوزرنیم(شماره موبایل) جهت شروع عملیات ورود توسط کاربر میهمان
                            // https://npub.ir/FAQ/?329
                            // users/guest/auth/signin/enterUsername
                            Route::post( '/enterUsername', function ( Request $request ) {
                                require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/users/guest/auth/signin/enterUsername/new_get.php" );
                            } );

                            // دریافت کد او تی پی در صورت ارسال عدد یک به سرشماره
                            // https://npub.ir/FAQ/?496
                            // users/guest/auth/signin/checkOpt
                            Route::post( '/checkOpt', [ \App\Http\Controllers\UserController::class, 'checkOpt' ] )->name( 'api-guest-checkOpt' );

                            // ارسال پسورد(کد پیامک شده) برای گرفتن توکن احراز هویت توسط کاربر میهمان
                            // https://npub.ir/FAQ/?330
                            // users/guest/auth/signin/enterPassword
                            Route::post( '/enterPassword', function ( Request $request ) {
                                require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/users/guest/auth/signin/enterPassword/get.php" );
                            } );
                        } );

                        // مجوزهای کاربر میهمان (permissions)
                        Route::group( [ 'prefix' => '/permissions' ], function () {

                            // گرفتن لیست مجوزهای صاحب یک آی پی بعنوان یک کاربر میهمان
                            // https://npub.ir/FAQ/?335
                            // users/guest/auth/permissions/all
                            Route::post( '/all', function ( Request $request ) {
                                $params            = [ 'to_json' => true ];
                                $params['user_id'] = null;
                                $params['ip']      = input( 'ip', request_p()->getIp() );

                                ( new Noavarpub\Crm\Users() )->user_permissions( $params );
                            } )->name( 'api-current-user-orders' );

                        } );


                    } );

                } );


                // Middlewares:
                // - Api Token Validator:
                //    + Validate token with database
                //    + Compare $userID provided by URL with $userID extracted from the token
                Route::group( [ 'middleware' => [ 'api.validate.token' ] ], function () {

                    // یک کاربر احراز هویت شده (با توکن) (userID)
                    Route::group( [ 'prefix' => '/{userID}' ], function () {

                        // تیکت (ticket)
                        Route::group( [ 'prefix' => '/tickets' ], function () {

                            // دریافت لیست تمام تیکت‌های یک کاربر
                            // https://npub.ir/FAQ/?419
                            // users/{userID}/tickets/all
                            Route::post( '/all', [ \App\Http\Controllers\TicketController::class, 'all' ] )->name( 'api-tickets-all' );
                            
                            //(this is api for listing all tickets according to user's role and ID)
                            

                            // دریافت لیست تیکت‌های خوانده نشده یک کاربر
                            // https://npub.ir/FAQ/?601
                            // users/{userID}/tickets/unreads
                            Route::post( '/unreads', function ( Request $request ) {
                                require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/users/userID/tickets/unreads/get.php" );
                            } );

                            // نشانه‌گذاری تمام تیکت‌ها بعنوان خوانده‌شده برای یک کاربر
                            // https://npub.ir/FAQ/?602
                            // users/{userID}/tickets/markAllAsRead
                            Route::post( '/markAllAsRead', function ( Request $request ) {
                                require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/users/userID/tickets/markAllAsRead/get.php" );
                            } );

                            // ثبت تیکت جدید توسط یک کاربر
                            // https://npub.ir/FAQ/?404
                            // users/{userID}/tickets/insert
                            Route::post( '/insert', [ \App\Http\Controllers\TicketController::class, 'insert' ] )->name( 'api-ticket-insert' );




                        } );

                        // احراز هویت و گرفتن مجوزهای کاربر لاگین شده (auth)
                        Route::group( [ 'prefix' => '/auth' ], function () {

                            // اقدامات خروج از حساب کاربر لاگین شده (signout)
                            Route::group( [ 'prefix' => '/signout' ], function () {

                                // ارسال درخواست خروج و انقضای توکن احراز هویت توسط کاربر
                                // https://npub.ir/FAQ/?337
                                // users/{userID}/auth/signout/perform
                                Route::get( '/perform', function () {
                                    return ( new Noavarpub\Crm\Customers() )->logout_by_token( [] );
                                } )->name( 'api-logout' );

                            } );

                            // مجوزهای کاربر لاگین شده (permissions)
                            Route::group( [ 'prefix' => '/permissions' ], function () {

                                // گرفتن همه مجوزها بر اساس آی پی و یوزرآیدی کاربر لاگین شده
                                // https://npub.ir/FAQ/?336
                                // users/{userID}/auth/permissions/all
                                Route::post( '/all', function ( Request $request, $userID ) {
                                    $params            = [ 'to_json' => true ];
                                    $params['user_id'] = $userID;
                                    $params['ip']      = input( 'ip', request_p()->getIp() );

                                    ( new Noavarpub\Crm\Users() )->user_permissions( $params );
                                } )->name( 'api-current-crm-user-permissions' );

                            } );

                            // موارد مربوط دیالوگ تایید
                            Route::group( [ 'prefix' => '/dialog' ], function () {

                                // ثبت لاگ کاربر در صورت تایید دیالوگ اندروید برای دریافت اطلاع رسانی
                                // https://npub.ir/FAQ/?497
                                // users/{userID}/auth/dialog/submit
                                Route::post( '/submit', [ \App\Http\Controllers\UserController::class, 'submit_dialog' ] );

                                // چک کردن لاگ کاربر در صورت تایید دیالوگ اندروید برای دریافت اطلاع رسانی
                                // https://npub.ir/FAQ/?498
                                // users/{userID}/auth/dialog/check
                                Route::post( '/check', [ \App\Http\Controllers\UserController::class, 'check_dialog' ] );

                            } );


                        } );

                        // پروفایل یک کاربر (profile)
                        Route::group( [ 'prefix' => '/profile' ], function () {

                            // مشخصات پروفایل یک کاربر (details):
                            Route::group( [ 'prefix' => '/details' ], function () {

                                // گرفتن مشخصات پروفایل یک کاربر
                                // https://npub.ir/FAQ/?302
                                // users/{userID}/profile/details/get
                                Route::get( '/get', function ( Request $request, $userID ) {
                                    require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/users/details/get.php" );
                                } );

                                // آپدیت کردن مشخصات پروفایل یک کاربر
                                // https://npub.ir/FAQ/?338
                                // users/{userID}/profile/details/set
                                Route::post( '/set', [ Noavarpub\Crm\Users::class, 'update_user_detail' ] )->name( 'api-update-user-detail' );

                            } );

                        } );

                        // کتاب های الکترونیکی یک کاربر (ebooks)
                        Route::group( [ 'prefix' => '/ebooks' ], function () {

                            // تمام کتاب های الکترونیکی یک کاربر (all)
                            Route::group( [ 'prefix' => '/all' ], function () {

                                // گرفتن "مشخصات کلی" تمام کتاب های الکترونیکی کاربر
                                // https://npub.ir/FAQ/?291
                                // users/{userID}/ebooks/all/general
                                Route::post( '/general', function ( Request $request, $userID ) {
                                    
                                    if( !isset($_GET['dev']) && !isset($_GET['open_ebooks']) ){
                                        return null;
                                    }
                                    
                                    require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/ebooks/getAllEbooks/ForSpecificUser/get.php" );
                                } );

                            } );

                            // یکی از کتاب های الکترونیکی یک کاربر (ebookID):
                            Route::group( [ 'prefix' => '/{ebookID}' ], function () {

                                // گرفتن "مشخصات کلی" یکی از کتاب الکترونیکی یک کاربر
                                // https://npub.ir/FAQ/?292
                                // users/{userID}/ebooks/{ebookID}/general
                                Route::post( '/general', function ( Request $request, $userID, $ebookID ) {
                                    require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/ebooks/getEbookDetails/ForSpecificUser/general/get.php" );
                                } );

                                // گرفتن "فهرست" یکی از کتاب الکترونیکی یک کاربر
                                // https://npub.ir/FAQ/?293
                                // users/{userID}/ebooks/{ebookID}/toc
                                Route::post( '/toc', function ( Request $request, $userID, $ebookID ) {
                                    require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/ebooks/getEbookDetails/ForSpecificUser/toc/get.php" );
                                } );

                                // گرفتن "نتایج جستجو" در یکی از کتاب الکترونیکی یک کاربر
                                // https://npub.ir/FAQ/?295
                                // users/{userID}/ebooks/{ebookID}/search
                                Route::post( '/search', function ( Request $request, $userID, $ebookID ) {
                                    require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/ebooks/getEbookDetails/ForSpecificUser/search/get.php" );
                                } );

                                Route::group( [ 'prefix' => '/file' ], function () {

                                    // گرفتن "فایل" یکی از کتاب های الکترونیکی یک کاربر
                                    // https://npub.ir/FAQ/?445
                                    // users/{userID}/ebooks/{ebookID}/file
                                    Route::post( '/getDownloadInfo', function ( Request $request, $userID, $ebookID ) {
                                        
                                        if( !isset($_GET['dev']) && !isset($_GET['open_ebooks']) ){
                                            return null;
                                        }
                                        
                                        require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/ebooks/getEbookDetails/ForSpecificUser/file/get.php" );
                                    } );

                                } );

                                // صفحات یکی از کتاب های الکترونیکی یک کاربر
                                Route::group( [ 'prefix' => '/pages' ], function () {

                                    // یکی از صفحات یکی از کتاب های الکترونیکی یک کاربر
                                    Route::group( [ 'prefix' => '/{pageID}' ], function () {

                                        // گرفتن "محتوای یکی از صفحات" یکی از کتاب الکترونیکی یک کاربر
                                        // https://npub.ir/FAQ/?294
                                        // users/{userID}/ebooks/{ebookID}/pages/{pageID}/imageContent
                                        Route::post( '/imageContent', function ( Request $request, $userID, $ebookID, $pageID ) {
                                            require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/ebooks/getEbookDetails/ForSpecificUser/page/get.php" );
                                        } );

                                    } );

                                } );

                                // شخص سازی های کاربر در یک کتاب الکترونیکی یک کاربر
                                Route::group( [ 'prefix' => '/userCustomizations' ], function () {

                                    // گرفتن "شخصی سازی های کاربر" یکی از کتاب الکترونیکی کاربر
                                    // https://npub.ir/FAQ/?296
                                    // users/{userID}/ebooks/{ebookID}/userCustomizations/get
                                    Route::post( '/get', function ( Request $request, $userID, $ebookID ) {
                                        require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/ebooks/getEbookDetails/ForSpecificUser/usermetas/get.php" );
                                    } );

                                    // ست کردن "شخصی سازی کاربر" برای یکی از کتاب الکترونیکی کاربر
                                    // https://npub.ir/FAQ/?298
                                    // users/{userID}/ebooks/{ebookID}/userCustomizations/set
                                    Route::post( '/set', function ( Request $request, $userID, $ebookID ) {
                                        require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/ebooks/setEbookDetails/ForSpecificUser/usermetas/get.php" );
                                    } );

                                    // ست کردن (گروهی) "شخصی سازی کاربر" برای یکی از کتاب الکترونیکی کاربر
                                    // https://npub.ir/FAQ/?449
                                    // users/{userID}/ebooks/{ebookID}/userCustomizations/bulkSet
                                    Route::post( '/bulkSet', function ( Request $request, $userID, $ebookID ) {
                                        require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/ebooks/setEbookDetails/ForSpecificUser/usermetas/bulk/get.php" );
                                    } );

                                } );
                            } );

                        } );

                        // دوره/کورس های یک کاربر (کلاس آنلاین و دوره ویدیویی) (courses)
                        Route::group( [ 'prefix' => '/courses' ], function () {

                            // تمام دوره های یک کاربر (all)
                            Route::group( [ 'prefix' => '/all' ], function () {

                                // گرفتن "مشخصات کلی" تمام دوره های کاربر
                                // https://npub.ir/FAQ/?205
                                // users/{userID}/courses/all/general
                                Route::post( '/general', function ( Request $request, $userID ) {
                                    require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/classes/get_user_all_courses/get.php" );
                                } );

                            } );

                            // یکی از دوره های یک کاربر (courseID)
                            Route::group( [ 'prefix' => '/{courseID}' ], function () {

                                Route::group( [ 'prefix' => '/link' ], function () {
                                    // گزارش خرابی لینک ایتا
                                    // https://npub.ir/FAQ/?499
                                    // users/{userID}/courses/{courseID}/link/failure
                                    Route::post( '/failure', [ \App\Http\Controllers\CourseController::class, 'link_failure' ] );
                                } );

                                // گرفتن (مشخصات کلی) یکی از دوره های یک کاربر
                                // TODO: Should be implemented if it's necessary.
                                // users/{userID}/courses/{courseID}/general
                                Route::post( '/general', function ( Request $request, $userID, $courseID ) {
                                    // ...
                                } );

                                // گرفتن (ریز مشخصات کامل) یکی از دوره های یک کاربر
                                // https://npub.ir/FAQ/?275
                                // users/{userID}/courses/{courseID}/details
                                Route::get( '/details', function ( Request $request, $userID, $courseID ) {
                                    require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/classes/class_details/get.php" );
                                } );

                                // ویدیوهای یکی از دوره های کاربر (videos)
                                Route::group( [ 'prefix' => '/videos' ], function () {

                                    // تمام ویدیوهای یکی از دوره های کاربر (all)
                                    Route::group( [ 'prefix' => '/all' ], function () {

                                        // گرفتن "مشخصات و لینک" تمام ویدیوهای یکی از دوره های یک کاربر
                                        // https://npub.ir/FAQ/?206
                                        // users/{userID}/courses/{courseID}/videos/all/details
                                        Route::post( '/details', function ( Request $request, $userID, $courseID ) {
                                            require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/classes/get_user_course_videos/get.php" );
                                        } );

                                    } );

                                } );
                            } );

                        } );

                        // ویدیوهای یک کاربر (videos):
                        Route::group( [ 'prefix' => '/videos' ], function () {

                            // یکی از ویدیوهای یک کاربر ( {videoToken} )
                            Route::group( [ 'prefix' => '/{videoToken}' ], function () {

                                // درخواست بررسی مجوز مشاهده فایل برای یکی از ویدیوهای یک کاربر
                                // https://npub.ir/FAQ/?207
                                // users/{userID}/videos/{videoToken}/requestFilePermission
                                Route::post( '/requestFilePermissionOld', function ( Request $request, $userID, $videoToken ) {
                                    require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/videos/request-file-permission/get.php" );
                                } );
                                Route::post( '/requestFilePermission', function ( Request $request, $userID, $videoToken ) {
                                    if ( $request->has( 'os' ) && $request->has( 'type' ) ) {
                                        $application_id = null;
                                        if ( $request->os == 'android' ) {
                                            $application_id = \App\Http\Controllers\VideoController::ANDROID;
                                        }
                                        if ( $request->os == 'windows' ) {
                                            $application_id = \App\Http\Controllers\VideoController::WINDOWS;
                                        }
                                        $log_video = ( new \App\Http\Controllers\VideoController() )->logVideoPermissionType( $request->type, $userID, $request->class_id ?? 0, $application_id, $request->fileNameInput, $videoToken, $request->duration ?? 0 );

                                    }
                                    require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/videos/request-file-permission/get.php" );
                                } );

                            } );

                        } );

                        // کوئیزهای یک کاربر (quizzes):
                        Route::group( [ 'prefix' => '/quizzes' ], function () {

                            // تمام کوئیز های یک کاربر (all)
                            Route::group( [ 'prefix' => '/all' ], function () {

                                // گرفتن "مشخصات کلی" تمام کوئیز های یک کاربر
                                // https://npub.ir/FAQ/?332
                                // users/{userID}/quizzes/all/general
                                Route::post( '/general', function ( Request $request, $userID ) {
                                    require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/quiz.php" );
                                } );

                            } );


                            // یکی از کوئیزهای یک کاربر ( {quizID} )
                            Route::group( [ 'prefix' => '/{quizID}' ], function () {

                                // گرفتن لینک یکی از کوئیز های یک کاربر
                                // https://npub.ir/FAQ/?333
                                // users/{userID}/quizzes/{quizID}/link
                                Route::post( '/link', function ( Request $request, $userID, $quizID ) {
                                    $userToken = $request->input( 'userToken' );
                                    $quizHash  = $request->input( 'hash' );

                                    return [
                                        "result" => [
                                            "link" => 'https://noavarpub.com/v/quiz_prepare.php?hash=' . $quizHash . '&token=' . $userToken . '',
                                        ],
                                        "msg"    => "",
                                        "code"   => 200,
                                        "status" => true,
                                        "token"  => $userToken,
                                    ];
                                } );

                                // حذف آزمون
                                // https://npub.ir/FAQ/?500
                                // users/{userID}/quizzes/{quizID}/delete
                                Route::post( '/delete', [ \App\Http\Controllers\CourseController::class, 'delete_azmoon' ] );
                            } );
                        } );

                        // فایل های دانلودی یک کاربر (downloads)
                        Route::group( [ 'prefix' => '/downloads' ], function () {

                            // تمام فایل های دانلودی یک کاربر (all)
                            Route::group( [ 'prefix' => '/all' ], function () {

                                // گرفتن "مشخصات کلی" تمام فایل های دانلودی کاربر
                                // TODO: add faq link
                                // users/{userID}/downloads/all/general
                                Route::post( '/general', function ( Request $request, $userID ) {
                                    require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/downloads/getAllDownloads/ForSpecificUser/get.php" );
                                } );

                            } );

                        });
                    } );
                    
                    Route::group( [ 'prefix' => '/profile' ], function () {

                        // مشخصات پروفایل یک کاربر (details):
                        Route::get( '/details', function (Request $request ) {
                            // گرفتن مشخصات پروفایل یک کاربر
                            // https://npub.ir/FAQ/?302
                            // users/profile/details/get
                            
                            require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/users/details/get.php" );

                        } );

                    } );
                } );
            } );

            // اپلیکیشن های اندروید و ویندوز (apps)
            Route::group( [ 'prefix' => '/apps' ], function () {

                // لاگ ها (logs)
                Route::group( [ 'prefix' => '/logs' ], function () {

                    // لاگ های عادی (normal)
                    Route::group( [ 'prefix' => '/normal' ], function () {

                        // اپلیکیشن اندروید (android)
                        Route::group( [ 'prefix' => '/android' ], function () {

                            // ارسال لاگ عادی جدید در اپلیکیشن اندروید
                            // https://npub.ir/FAQ/?313
                            // apps/logs/normal/android/submitNew
                            Route::any( '/submitNew', function ( Request $request ) {
                                require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/logger.php" );
                            } );

                            // ارسال لاگ دانلود ویدیو در اپلیکیشن اندروید
                            // https://npub.ir/FAQ/?501
                            // apps/logs/normal/android/downloaded/video
                            Route::post( '/downloaded/video', [ \App\Http\Controllers\VideoController::class, 'androidVideoDownloaded' ] );

                            // ارسال لاگ تماشای آنلاین ویدیو در اپلیکیشن اندروید
                            // https://npub.ir/FAQ/?501
                            // apps/logs/normal/android/online/video
                            Route::post( '/online/video', [ \App\Http\Controllers\VideoController::class, 'androidVideoOnline' ] );

                            // ارسال لاگ نوتیفیکشن در اپلیکیشن اندروید
                            // apps/logs/normal/android/fcm/log
                            Route::post( '/fcm/log', [ \App\Http\Controllers\FcmController::class, 'fcmLog' ] );
                            
                            // ارسال لاگ ویدیو در اپلیکیشن اندروید
                            // apps/logs/normal/android/time/video
                            Route::post( '/time/video', [ \App\Http\Controllers\VideoController::class, 'androidVideoTimeloged' ] );

                        } );

                        // اپلیکیشن ویندوز (windows)
                        Route::group( [ 'prefix' => '/windows' ], function () {

                            // ارسال لاگ عادی جدید در اپلیکیشن ویندوز
                            // https://npub.ir/FAQ/?314
                            // apps/logs/normal/windows/submitNew
                            Route::any( '/submitNew', function ( Request $request ) {
                                require_once( $_SERVER["DOCUMENT_ROOT"] . "/v/logger.php" );
                            } );

                            // ارسال لاگ دانلود ویدیو در اپلیکیشن ویندوز
                            // https://npub.ir/FAQ/?501
                            // apps/logs/normal/windows/downloaded/video
                            Route::post( '/downloaded/video', [ \App\Http\Controllers\VideoController::class, 'windowsVideoDownloaded' ] );

                            // ارسال لاگ تماشای آنلاین ویدیو در اپلیکیشن ویندوز
                            // https://npub.ir/FAQ/?501
                            // apps/logs/normal/windows/online/video
                            Route::post( '/online/video', [ \App\Http\Controllers\VideoController::class, 'windowsVideoOnline' ] );

                        } );

                    } );


                    // ارور لاگ ها (error)
                    Route::group( [ 'prefix' => '/error' ], function () {

                        // خطاهای جاوا اسکریپتی وب ویو (javascript)
                        Route::group( [ 'prefix' => '/javascript' ], function () {

                            // اپلیکیشن اندروید (android)
                            Route::group( [ 'prefix' => '/android' ], function () {

                                // ارسال ارور لاگ جدید جاوا اسکریپتی وب ویو در اپلیکیشن اندروید
                                // https://npub.ir/FAQ/?321
                                // apps/logs/error/javascript/android/submitNew
                                Route::any( '/submitNew', function ( Request $request ) {
                                    $platform = 'android';
                                    require_once( $_SERVER["DOCUMENT_ROOT"] . "/koorosh/on-error-receiver/index.php" );
                                } );

                            } );

                            // اپلیکیشن ویندوز (windows)
                            Route::group( [ 'prefix' => '/windows' ], function () {

                                // ارسال ارور لاگ جدید جاوا اسکریپتی وب ویو در اپلیکیشن ویندوز
                                // https://npub.ir/FAQ/?322
                                // apps/logs/error/javascript/windows/submitNew
                                Route::any( '/submitNew', function ( Request $request ) {
                                    $platform = 'windows';
                                    require_once( $_SERVER["DOCUMENT_ROOT"] . "/koorosh/on-error-receiver/index.php" );
                                } );

                            } );

                        } );

                    } );


                } );

                // فیدبک ها (feedbacks)
                Route::group( [ 'prefix' => '/feedbacks' ], function () {

                    // اپلیکیشن اندروید (android)
                    Route::group( [ 'prefix' => '/android' ], function () {

                        // ارسال فیدبک جدید اپلیکیشن اندروید
                        // https://npub.ir/FAQ/?325
                        // apps/feedbacks/android/submitNew
                        Route::post( '/submitNew', function ( Request $request ) {
                            require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/android_feedback.php" );
                        } );

                    } );

                    // اپلیکیشن ویندوز (windows)
                    Route::group( [ 'prefix' => '/windows' ], function () {

                        // ارسال فیدبک جدید اپلیکیشن ویندوز
                        // https://npub.ir/FAQ/?327
                        // apps/feedbacks/windows/submitNew
                        Route::post( '/submitNew', function ( Request $request ) {
                            require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/feedbacks/windows/submitNew/get.php" );
                        } );

                    } );

                } );

                // نوتیفیکیشن ها (notifications)
                Route::group( [ 'prefix' => '/notifications' ], function () {

                    // اپلیکیشن اندروید (android)
                    Route::group( [ 'prefix' => '/android' ], function () {

                        // ذخیره توکن جدید برای نوتیفیکیشن در اپلیکیشن اندروید
                        // https://npub.ir/FAQ/?353
                        // apps/notifications/android/saveToken
                        Route::post( '/saveToken', [
                            Noavarpub\Crm\Notification\Notification::class,
                            'save_token'
                        ] )->name( 'api-notification-save-token' );

                    } );

                    // اپلیکیشن ویندوز (windows)
                    Route::group( [ 'prefix' => '/windows' ], function () {

                        // ذخیره توکن جدید برای نوتیفیکیشن در اپلیکیشن ویندوز
                        // TODO: Should be implemented if it's necessary.
                        // apps/notifications/windows/saveToken
                        Route::post( '/saveToken', function ( Request $request ) {
                            // ...
                        } );

                    } );

                } );

                // سوالات متداول (faqs)
                Route::group( [ 'prefix' => '/faqs' ], function () {

                    // گرفتن تمام سوالات متداول
                    // https://npub.ir/FAQ/?331
                    // apps/faqs/all
                    Route::resource( '/all', Noavarpub\Crm\Faq::class );

                } );

                // مدیریت نسخه (versionControl)
                Route::group( [ 'prefix' => '/versionControl' ], function () {

                    // آپدیتر (updater)
                    Route::group( [ 'prefix' => '/updater' ], function () {

                        // آپدیتر اپلیکیشن اندروید (android)
                        Route::group( [ 'prefix' => '/android' ], function () {

                            // قسمت اصلی آپدیتر اپلیکیشن اندروید
                            // https://npub.ir/FAQ/?310
                            // apps/versionControl/updater/android/main
                            Route::any( '/main', function ( Request $request ) {
                                require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/android-version-control/api.php" );
                            } );

                            // گرفتن لینک دانلود آخرین نسخه یک معماری مشخص از اپلیکیشن اندروید
                            // https://npub.ir/FAQ/?343
                            // apps/versionControl/updater/android/getLatestVersionLink
                            Route::any( '/getLatestVersionLink', function ( Request $request ) {
                                $_GET['android'] = true;
                                require_once( $_SERVER["DOCUMENT_ROOT"] . "/apps/noavar_dl.php" );
                            } );


                        } );

                        // آپدیتر اپلیکیشن ویندوز (windows)
                        Route::group( [ 'prefix' => '/windows' ], function () {

                            // قسمت اصلی آپدیتر اپلیکیشن ویندوز
                            // https://npub.ir/FAQ/?311
                            // apps/versionControl/updater/windows/main
                            Route::any( '/main', [ Noavarpub\Crm\UpdateChecker::class, 'check_update' ] )->name( 'api-update-check' );

                            // گرفتن لینک دانلود پلیر وی ال سی اپلیکیشن ویندوز
                            // https://npub.ir/FAQ/?341
                            // apps/versionControl/updater/windows/getPlayerDownloadLink
                            Route::any( 'getPlayerDownloadLink', [
                                Noavarpub\Crm\UpdateChecker::class,
                                'player_download_link'
                            ] )->name( 'windows-player-download-link' );
                            // گرفتن اطلاعاتی مثل product-id و registery_node
                            // https://npub.ir/FAQ/?525
                            // apps/versionControl/updater/windows/getProductId
                            Route::any( 'getProductId', [
                                Noavarpub\Crm\UpdateChecker::class,
                                'get_product_id'
                            ] )->name( 'windows-get-product-id' );

                            // گرفتن لینک دانلود نسخه installer نرم‌افزار
                            // https://npub.ir/FAQ/?526
                            // apps/versionControl/updater/windows/getInstallerDownloadLink
                            Route::any( 'getInstallerDownloadLink', [
                                Noavarpub\Crm\UpdateChecker::class,
                                'installer_download_link'
                            ] )->name( 'windows-installer-download-link' );

                            // گرفتن لیست تمام ورژن های نرم افزار ویندوز
                            // https://npub.ir/FAQ/?342
                            // apps/versionControl/updater/windows/getListOfAllVersions
                            Route::get( '/getListOfAllVersions', function ( Request $request ) {
                                $os = "windows";

                                return ( new Noavarpub\Crm\UpdateChecker() )->getAllVersions( $os, $request );
                            } )->name( 'api-list-all-version' );

                        } );

                    } );

                } );

                // درخواست های عمومی (public)
                Route::group( [ 'prefix' => '/public' ], function () {

                    // درخواست های عمومی برای گرفتن اطلاعات
                    Route::group( [ 'prefix' => '/get' ], function () {

                        // گرفتن فینگرپرینت های واقعی سرتیفیکیت سرور نوآور
                        // https://npub.ir/FAQ/?284
                        // apps/public/get/sslCertificateRealFingerprints
                        Route::get( '/sslCertificateRealFingerprints', function ( Request $request ) {
                            require_once( $_SERVER["DOCUMENT_ROOT"] . "/alisol_plugins/vafaei/api/permissions/sslRealFingerprints/get.php" );
                        } );

                        // چک کردن کانکشن به سرور نوآور
                        // https://npub.ir/FAQ/?328
                        // apps/public/get/connectionChecker
                        Route::get( '/connectionChecker', function ( Request $request ) {
                            $http_response_code = 200;

                            return response( [ "result" => "ok" ], $http_response_code );
                        } );

                        // گرفتن لیست نرم افزارهای بلک لیست و وایت لیست ویندوز
                        // https://npub.ir/FAQ/?517
                        // apps/public/get/blacklistAndWhitelistApps
                        Route::get( '/blacklistAndWhitelistApps', function ( Request $request ) {
                            return file_get_contents( $_SERVER["DOCUMENT_ROOT"] . "/v/check_recording_app.json" );
                        } );

                    } );

                    // درخواست های عمومی برای صرفا صدا زدن یک فایل (ping)
                    Route::group( [ 'prefix' => '/ping' ], function () {

                        // درخواست های عمومی برای صدا زدن یک فایل در کران جاب ها (cronjobs)
                        Route::group( [ 'prefix' => '/cronjobs' ], function () {

                            // فرمان دستی اجرای کران جاب های لحظه ای
                            // https://npub.ir/FAQ/?352
                            // apps/public/ping/cronjobs/runInstantCronjobs
                            Route::get( '/runInstantCronjobs', function ( Request $request ) {
                                $ctx = stream_context_create( array( 'http' => array( 'timeout' => 5, ) ) );
                                @file_get_contents( "https://noavarpub.com/alisol_plugins/cronjobs/core/loop-tasks-by-time-instant.php", false, $ctx );

                                return [ "result" => "ok" ];
                            } );

                        } );

                    } );

                } );

                // دیپ لینک ها (deepLinks)
                Route::group( [ 'prefix' => '/deepLinks' ], function () {

                    // گرفتن لینک دیکریپت شده داخل دیپ لینک ارسال شده به نرم افزار
                    // https://npub.ir/FAQ/?339
                    // app/deepLinks/redirectToUrl
                    Route::post( '/redirectToUrl', function ( Request $request ) {

                        require_once( $_SERVER['DOCUMENT_ROOT'] . '/alisol_plugins/vafaei/vfConf.php' );
                        $url     = str_replace( '@', '+', urldecode( validPostParams( 'url' ) ) );
                        $decrypt = AESdecrypt( base64_decode( $url ) );
                        $token   = '';
                        if ( isset( $_GET['token'] ) ) {
                            $token = 'token=' . $_GET['token'];
                            if ( strpos( $decrypt, '&' ) !== false ) {
                                $decrypt .= '&' . $token;
                            } else {
                                $decrypt .= '?' . $token;
                            }
                        }
                        $link = "https://noavarpub.com/" . $decrypt;

                        return [
                            "result" => [
                                "link" => $link,
                            ],
                            "msg"    => "",
                            "code"   => 200,
                            "status" => true,
                            "token"  => null,
                        ];

                    } );

                } );

                //(app-guide) راهنمای نرم‌افزار - فعلا ویندوز کاربرد داره
                Route::group( [ 'prefix' => '/app-guide' ], function () {
                    Route::group( ['prefix'=>'/windows'], function () {
                        // $request->os = 'windows';
                        request()->os = 'windows';
                        Route::get( '/all', [ Noavarpub\Crm\ApplicationGuide::class, 'index' ] );
                        Route::get( '/get/{id}', [ Noavarpub\Crm\ApplicationGuide::class, 'show' ] );
                    } );
                    Route::group( ['prefix'=>'/android'], function () {
                        request()->os = 'android';
                        
                        Route::get( '/all', [ Noavarpub\Crm\ApplicationGuide::class, 'index' ] );
                        Route::get( '/get/{id}', [ Noavarpub\Crm\ApplicationGuide::class, 'show' ] );
                    } );
                } );

            } );

        } );

        // نسخه 2
        Route::group( [ 'prefix' => '/v2' ], function () {

            // کاربران (users)
            Route::group( [ 'prefix' => '/users' ], function () {

                // یک کاربر میهمان (بدون توکن) (guest)
                Route::group( [ 'prefix' => '/guest' ], function () {

                    // احراز هویت و گرفتن مجوزهای کاربر میهمان (auth)
                    Route::group( [ 'prefix' => '/auth' ], function () {

                        // اقدامات ورود به حساب برای احراز هویت کاربر میهمان (signin)
                        Route::group( [ 'prefix' => '/signin' ], function () {
                            // ارسال یوزرنیم(شماره موبایل) جهت شروع عملیات ورود توسط کاربر میهمان
                            // https://npub.ir/FAQ/?329
                            // users/guest/auth/signin/enterUsername
                            Route::post( '/enterUsername', [ \App\Http\Controllers\GuestController::class, 'enterUsername' ] );

                            // ارسال پسورد(کد پیامک شده) برای گرفتن توکن احراز هویت توسط کاربر میهمان
                            // https://npub.ir/FAQ/?330
                            // users/guest/auth/signin/enterPassword
                            Route::post( '/enterPassword', [ \App\Http\Controllers\GuestController::class, 'enterPassword' ] );
                        } );

                        // مجوزهای کاربر میهمان (permissions)
                        Route::group( [ 'prefix' => '/permissions' ], function () {

                            // گرفتن لیست مجوزهای صاحب یک آی پی بعنوان یک کاربر میهمان
                            // https://npub.ir/FAQ/?335
                            // users/guest/auth/permissions/all
                            Route::post( '/all', function ( Request $request ) {
                                $params            = [ 'to_json' => true ];
                                $params['user_id'] = null;
                                $params['ip']      = input( 'ip', request_p()->getIp() );

                                ( new Noavarpub\Crm\Users() )->user_permissions( $params );
                            } )->name( 'api-current-user-all-permissions' );

                        } );


                    } );

                } );

            } );
            
            Route::group([
                'middleware'=>[
                    'api.check.ip.iran',
                ]
            ],function(){
                Route::post('/test-ip',function(Request $request){
                    $iran_ip_range = new IranIPRange();
                    $ip_is_in_iran = $iran_ip_range->check_ip_is_in_iran( $request->ip());
                    return ['ip'=>$request->ip(),'msg'=>'validated','ip_is_in_iran'=>$ip_is_in_iran];
                });
            });
        } );

    } );


} );

Route::group( [
    'middleware' => [
        'api.save.error.logs',
    ]
], function () {


    Route::get( '/', function ( Request $request ) {
        return [
            "result" => [
                [
                    "title" => "لیست تمام ای.پی.آی های قابل استفاده در نرم‌افزار",
                    "url"   => "https://npub.ir/FAQ/?312",
                ],
                [
                    "title" => "لیست تمام ای.پی.آی های سایت شامل نرم‌افزار و غیره",
                    "url"   => "https://npub.ir/FAQ/?301",
                ],
            ],
            "msg"    => "Please read the documentation first to use the API.",
            "code"   => 200,
            "status" => true,
            "token"  => null,
        ];
    } );

    Route::fallback( function () {
        return [
            "result" => [],
            "msg"    => "404 not found.",
            "code"   => 404,
            "status" => true,
            "token"  => null,
        ];
    } );

} );


Route::get( '/search-faq/{search_query}' , [\App\Http\Controllers\TicketController::class, 'search_frequently_asked_questions']);

Route::get( '/faq-all' , [ \App\Http\Controllers\TicketController::class, 'get_all_faq' ]);

Route::put( '/close-ticket/{id}' , [\App\Http\Controllers\TicketController::class, 'closeTicker']);

Route::post( '/add-ticket' , [\App\Http\Controllers\TicketController::class, 'insert_ticket']);

Route::put( '/change-to-user-visited/{id}' , [App\Http\Controllers\TicketController::class, 'changeToUserVisited']);

//Route::get( '/ticket-list-test' , [ \App\Http\Controllers\TicketController::class, 'ticketListTest' ]);

Route::group(['middleware' => 'api.accessToken.validation'], function() {
    
    Route::post('/add-response/{id}', [App\Http\Controllers\TicketController::class , 'addResponse']);
    
    Route::delete( '/delete-response/{id}' , [App\Http\Controllers\TicketController::class, 'deleteResponse']);
    
    Route::post( '/update-response/{id}' , [App\Http\Controllers\TicketController::class, 'updateResponse']);
    
    Route::post( '/add-ticket-rate/{id}' , [\App\Http\Controllers\TicketController::class , 'rateTicket']);

    Route::post( '/add-responses-rate/{id}' , [\App\Http\Controllers\TicketController::class , 'rateResponse']);
    
    Route::get( '/show-ticket/{id}' , [\App\Http\Controllers\TicketController::class , 'getTicket']);
    
    Route::put( '/accept-ticket/{id}' , [App\Http\Controllers\TicketController::class, 'acceptTicket']);
    
    Route::put( '/mark-ticket/{id}' , [App\Http\Controllers\TicketController::class , 'markTicket']);
    
    Route::post( '/add-ticket-comment/{id}' , [App\Http\Controllers\TicketController::class , 'addTicketComment']);
    
    Route::post( '/change-ticket-department/{id}' , [App\Http\Controllers\TicketController::class , 'changeTicketDepartment']);
    
    Route::post( '/forward-to-user/{id}' , [App\Http\Controllers\TicketController::class , 'forwardTicketToUser']);
    
    Route::get( '/get-users-is-forward' , [App\Http\Controllers\TicketController::class , 'GetUsersIsForward']);
    
    Route::get( '/tickets-all' , [\App\Http\Controllers\TicketController::class, 'ticketList' ]);
    
    Route::get( '/show-ticket-test/{id}' , [App\Http\Controllers\TicketController::class, 'showTicketTest' ]);
    
});