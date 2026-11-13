<?php

namespace App\Exceptions;

use Exception;

class TenantNotFoundException extends Exception
{
    public function render($request)
    {
        return response()->json([
            'success' => false,
            'message' => $this->getMessage() ?: 'Tenant workspace not found for this domain or identifier.',
        ], 404);
    }
}

