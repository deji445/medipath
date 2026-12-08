<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\LogoutResponse;

class StaffLogoutResponse implements LogoutResponse
{
    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return new JsonResponse('', 204);
        }

        return match ($request->query('portal')) {
            'platform' => to_route('platform.login'),
            'hospital' => to_route('hospital.login', $request->query('hospital')
                ? ['hospital' => $request->query('hospital')]
                : []),
            default => to_route('home'),
        };
    }
}
