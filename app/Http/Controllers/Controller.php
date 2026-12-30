<?php

namespace App\Http\Controllers;

use App\Exceptions\Bad;
use App\Support\Ctx;
use App\Support\Field;
use App\Support\Input;
use App\Support\NepaliDate;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

abstract class Controller
{
    /**
     * The answer to a request that changed something. An Inertia page goes to $to, or back to where it was with fresh
     * props, and finds $result in the flash data. Anything else gets $result as JSON.
     */
    protected function done(array $result = [], ?string $to = null, int $status = 200): Response
    {
        if (request()->header('X-Inertia')) {
            if ($result) {
                Inertia::flash('result', $result);
            }

            return $to ? redirect($to) : back();
        }

        return response()->json($result ?: ['ok' => true], $status);
    }

    /** Stops people whose role lacks a right. */
    protected function allow(string $capability): void
    {
        if (! app(Ctx::class)->can($capability)) {
            throw new Bad('Your role does not allow that. Ask an owner or admin', 403);
        }
    }

    /** @return array{0: int, 1: int} limit and offset of a list */
    protected function page(Request $request): array
    {
        return [min(200, max(1, $request->integer('limit') ?: 50)), max(0, $request->integer('offset'))];
    }

    /** A search text as a LIKE pattern, with its own % and _ taken literally. */
    protected function like(?string $text): string
    {
        return '%'.addcslashes(mb_substr((string) $text, 0, 100), '\\%_').'%';
    }

    protected function day(?string $date, ?string $default = null): ?string
    {
        return $date ? Input::check(['date' => $date], ['date' => Field::date()])['date'] : $default;
    }

    protected function reason(Request $request): string
    {
        return Input::check($request->all(), ['reason' => Field::need('A reason', 300)])['reason'];
    }

    protected function today(): string
    {
        return NepaliDate::today();
    }
}
