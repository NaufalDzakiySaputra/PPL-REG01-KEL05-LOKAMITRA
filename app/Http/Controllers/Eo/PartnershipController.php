<?php

namespace App\Http\Controllers\Eo;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman keputusan kerja sama untuk EO (F-08 / PBI-051).
 * EO melihat ajakan yang pernah dikirim beserta keputusan vendor.
 */
class PartnershipController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('eo/kerja-sama/Index');
    }
}
