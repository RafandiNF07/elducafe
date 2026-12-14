<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Halaman Utama aplikasi setelah login (class diagram boundary HalamanUtama).
     */
    public function index(): Response
    {
        return Inertia::render('HalamanUtama');
    }
}
