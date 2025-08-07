<?php

use App\Http\Controllers\Api\V2\PostsController;

Route::apiResource('order', PostsController::class);
