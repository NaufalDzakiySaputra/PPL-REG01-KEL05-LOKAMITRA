<?php

namespace App\Http\Controllers\Eo;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TugasController extends Controller
{
    public function index(Request $request): Response
    {
        abort_if(
            $request->user()->eo === null,
            403,
            'Profil EO tidak ditemukan.'
        );

        return Inertia::render('eo/tugas/Index');
    }

    public function create(Request $request): Response
    {
        abort_if(
            $request->user()->eo === null,
            403,
            'Profil EO tidak ditemukan.'
        );

        return Inertia::render('eo/tugas/Create');
    }
}
