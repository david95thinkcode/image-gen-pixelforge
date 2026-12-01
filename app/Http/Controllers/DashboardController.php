<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{

    public function home() {
        return redirect()->route('chat.index');
    }

    public function defaultHome() {
        return Inertia::render('Dashboard');
    }
}
