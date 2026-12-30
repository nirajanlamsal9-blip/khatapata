<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/** Something the person should know about, in words they can act on. Shown as it is; never logged. */
class Bad extends Exception
{
    public function __construct(string $message, public readonly int $status = 400)
    {
        parent::__construct($message);
    }

    public function report(): bool
    {
        return true; // handled: nothing to write in the log
    }

    public function render(Request $request): Response
    {
        $inertia = $request->header('X-Inertia');
        if (! $inertia && $request->expectsJson()) {
            return response()->json(['error' => $this->getMessage()], $this->status);
        }
        if (! $request->isMethodSafe()) {
            return back()->withErrors(['message' => $this->getMessage()]);
        }

        return Inertia::render('Problem', ['message' => $this->getMessage()])->toResponse($request)->setStatusCode($this->status);
    }
}
