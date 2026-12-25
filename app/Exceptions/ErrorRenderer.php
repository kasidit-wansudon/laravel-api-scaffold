<?php

namespace App\Exceptions;

use App\Traits\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/** Whatever goes wrong, and wherever, leaves the application in the same shape. */
class ErrorRenderer
{
    use ApiResponse;

    public function __invoke(Throwable $e): ?JsonResponse
    {
        if ($e instanceof HttpResponseException) {
            return null; // somebody has already built the answer
        }

        if ($e instanceof ValidationException) {
            return $this->error(__('api.status.422'), $e->status, $e->errors());
        }

        // Two requests with the same e-mail address can both pass the validation.
        if ($e instanceof UniqueConstraintViolationException) {
            return $this->error(__('api.duplicate'), 409);
        }

        $status = match (true) {
            $e instanceof AuthenticationException => 401,
            $e instanceof HttpExceptionInterface => $e->getStatusCode(),
            default => 500,
        };

        return $this->error(
            $this->message($e, $status),
            $status,
            headers: $e instanceof HttpExceptionInterface ? $e->getHeaders() : ($status === 401 ? ['WWW-Authenticate' => 'Bearer'] : []),
            extra: ! $e instanceof HttpExceptionInterface && $status === 500 && config('app.debug')
                ? ['debug' => ['exception' => $e::class, 'message' => $e->getMessage(), 'at' => $e->getFile().':'.$e->getLine()]]
                : [],
        );
    }

    /** Messages of the framework name classes and tables. Only the statuses without a text of ours show their own. */
    private function message(Throwable $e, int $status): string
    {
        return match (true) {
            Lang::has("api.status.$status") => __("api.status.$status"),
            $status < 500 && $e->getMessage() !== '' => $e->getMessage(),
            default => __('api.status.500'),
        };
    }
}
