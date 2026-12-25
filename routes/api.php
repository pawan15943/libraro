<?php

use App\Http\Controllers\DataController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//     return $request->user();
// });


Route::prefix('v1')->middleware(['api', 'check.app.version'])->group(function () {
    require __DIR__.'/api/v1.php';
});

// Razorpay server-to-server webhook (event: order.paid). Authenticated by the
// X-Razorpay-Signature HMAC, so no api_key / auth middleware.
Route::post('webhooks/razorpay', [\App\Http\Controllers\WebhookController::class, 'razorpay'])
    ->middleware('throttle:120,1');

Route::get('update/learner', [DataController::class, 'updateLearnerStatus']);
Route::get('/delete-expired-learners', [DataController::class, 'deleteExpiredLearners']);

