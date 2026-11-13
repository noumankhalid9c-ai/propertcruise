<?php

namespace App\Exceptions;

use Exception;

class QuotaExceededException extends Exception
{
    protected string $resource;
    protected int $limit;

    public function __construct(string $resource, int $limit, string $message = '')
    {
        $this->resource = $resource;
        $this->limit = $limit;
        parent::__construct($message ?: "The limit for {$resource} ({$limit}) on your current subscription plan has been reached. Please upgrade your package.");
    }

    public function render($request)
    {
        return response()->json([
            'success' => false,
            'error' => 'QUOTA_EXCEEDED',
            'resource' => $this->resource,
            'limit' => $this->limit,
            'message' => $this->getMessage(),
        ], 422);
    }
}

