<?php

namespace App\Http\Controllers;

use App\Traits\ApiResponse;
use App\Traits\HasPagination;

abstract class Controller
{
    use ApiResponse, HasPagination;
}
