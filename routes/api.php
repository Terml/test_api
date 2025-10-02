<?php

use App\Http\Controllers\Api\BuildingController;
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

Route::get('/buildings', [BuildingController::class, 'getBuildings']);
Route::get('/buildings/{buildingId}/organizations', [BuildingController::class, 'getOrganizations']);
Route::get('/activities', [BuildingController::class, 'getActivities']);
Route::get('/activities/{activityId}/organizations', [BuildingController::class, 'getOrganizationsByActivity']);
Route::get('/organizations/{organizationId}', [BuildingController::class, 'getOrganization']);
Route::get('/search/activities/{activityId}/organizations', [BuildingController::class, 'searchOrganizationsByActivity']);
Route::get('/search/organizations', [BuildingController::class, 'searchOrganizationsByName']);
Route::get('/search/radius', [BuildingController::class, 'searchByRadius']);