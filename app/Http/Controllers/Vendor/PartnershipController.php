<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman ajakan kerja sama untuk Vendor/UMKM (F-08 / PBI-051).
 * Daftar dan keputusan dimuat lewat API vendor.
 */
class PartnershipController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('vendor/kerja-sama/Index');
    }
}
