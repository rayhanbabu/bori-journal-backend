<?php 
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolPanel\Document\TestimonialController;

  Route::middleware('auth:sanctum')->group(function () {

         // Testimonial 
         Route::get('/{school_username}/testimonial', [TestimonialController::class, 'testimonial']);
         Route::post('/{school_username}/testimonial-add', [TestimonialController::class, 'testimonial_add']);
         Route::post('/{school_username}/testimonial-update/{id}', [TestimonialController::class, 'testimonial_update']);
         Route::delete('/{school_username}/testimonial-delete/{id}', [TestimonialController::class, 'testimonial_delete']);

  });

?>