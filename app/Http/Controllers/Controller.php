<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests; // أضفه هنا

abstract class Controller
{
    use AuthorizesRequests; // وأضفه هنا
}