<?php

namespace App\Http\Controllers;

use App\Support\TenantContext;
use Inertia\Inertia;
use Inertia\Response;

class HospitalBedsController extends Controller
{
    public function __invoke(TenantContext $tenantContext): Response
    {
        abort_if($tenantContext->isSuperAdmin() || $tenantContext->hospitalId() === null, 403);

        return Inertia::render('hospital/Beds');
    }
}
