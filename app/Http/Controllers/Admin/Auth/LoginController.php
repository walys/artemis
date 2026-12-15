<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class LoginController extends Controller
{
    public function index()
    {

        $user = Auth::guard('admin')->user();
        if ($user) {
            return redirect()->route('admin.dashboard');
        }
        return Inertia::render('admin/auth/Login');
    }
}