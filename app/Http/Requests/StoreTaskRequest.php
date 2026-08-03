<?php

namespace App\Http\Requests;

class StoreTaskRequest extends TaskRequest
{
    protected $errorBag = 'createTask';
}
