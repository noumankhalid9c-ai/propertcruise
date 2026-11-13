<?php

namespace App\Exceptions;

use Exception;

class UnauthorizedTenantAccessException extends Exception
{
    public function render($request)
    {
        return response()->json([
            'success' => false,
            'message' => $this->getMessage() ?: 'Unauthorized access: You do not belong to this tenant company.',
        ], 403);
    }
}

