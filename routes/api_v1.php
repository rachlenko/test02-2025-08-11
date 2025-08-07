<?php

use App\Http\Controllers\Api\V1\PostsController;

Route::apiResource('order', PostsController::class);
