<?php

use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ReorderTasksController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/tasks');

Route::post('tasks/reorder', ReorderTasksController::class)->name('tasks.reorder');

Route::resource('tasks', TaskController::class)->only(['index', 'store', 'update', 'destroy']);
Route::resource('projects', ProjectController::class)->only(['store', 'destroy']);
