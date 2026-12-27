<?php

use Illuminate\Support\Facades\Route;

Route::prefix('api')->namespace('Jaber\Sewing\Http')->group(function () {
    
// =========================================================
// Routes لتقرير الخياطة (Sewing Report)
// =========================================================
Route::get('sewing-report', 'SewingReportApiController@report');
});