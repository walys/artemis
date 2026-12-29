<?php

namespace App\Http\Controllers\Admin\Blocked;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class BlockedController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/blocked/Index');
    }
}