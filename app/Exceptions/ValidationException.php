<?php

namespace App\Exceptions;

use Exception;
use Throwable;

class ValidationException extends Exception
{
    protected string $errorCode;
    protected array $details;

    public function __construct(
        string $message = "Validation processing error",
        string $errorCode = "VALIDATION_ERROR",
        int $code = 400,
        array $details = [],
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
        $this->errorCode = $errorCode;
        $this->details = $details;
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getDetails(): array
    {
        return $this->details;
    }

    public function render($request)
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => $this->errorCode,
                    'message' => $this->getMessage(),
                    'details' => $this->details,
                ]
            ], $this->getCode() ?: 400);
        }

        return null;
    }
}
