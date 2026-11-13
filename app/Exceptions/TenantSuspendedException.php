<?php

namespace App\Exceptions;

use Exception;

class TenantSuspendedException extends Exception
{
    public function render($request)
    {
        return response()->json([
            'success' => false,
            'message' => $this->getMessage() ?: 'This agency workspace is currently suspended or past due. Please contact Propert Cruise billing support.',
        ], 403);
    }
}

