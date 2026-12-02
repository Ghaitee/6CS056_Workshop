<?php

use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\StudentController;
use Illuminate\Support\Facades\Route;

Route::apiResource('courses', CourseController::class)->names('api.courses');
Route::apiResource('students', StudentController::class)->names('api.students');