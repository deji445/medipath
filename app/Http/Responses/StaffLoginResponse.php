<?php

namespace App\Http\Responses;

use App\Models\StaffUser;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\LoginResponse;

class StaffLoginResponse implements LoginResponse
{
    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return new JsonResponse(['two_factor' => false]);
        }

        $request->session()->forget('url.intended');

        /** @var StaffUser $staffUser */
        $staffUser = $request->user();

        return $staffUser->isSuperAdmin()
            ? to_route('platform.index')
            : to_route('dashboard');
    }
}
