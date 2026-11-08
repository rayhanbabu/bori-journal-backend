<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PdfController;
use App\Http\Controllers\SocialAuthController;


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

      Route::get('/', function () {
            return response()->json([
                'message' => 'API is working fine. Healthy check success',
            ], 200);
      });


   Route::get('/auth/google', [SocialAuthController::class, 'redirectToGoogle']);
   Route::get('/auth/google/callback', [SocialAuthController::class, 'handleGoogleCallback']);

  

    Route::get('/generate-pdf', [PdfController::class, 'generatePDF']);
