<?php

namespace App\Traits;

use Closure;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\Cursor;

/** Both kinds sort by id, so a page has one meaning only. */
trait HasPagination
{
    /** ?page=2, or ?pagination=cursor and then ?cursor=... */
    protected function paginate(Request $request, Builder $query): LengthAwarePaginator|CursorPaginator
    {
        $request->validate(['pagination' => ['string', 'in:offset,cursor']]);

        if ($request->input('pagination') === 'cursor' || $request->has('cursor')) {
            return $this->paginateByCursor($request, $query);
        }

        $request->validate(['page' => ['integer', 'min:1', 'max:1000000']]);

        return $query->orderBy($query->qualifyColumn('id'))->paginate($this->perPage($request));
    }

    protected function paginateByCursor(Request $request, Builder $query): CursorPaginator
    {
        // The framework takes an unreadable cursor for "no cursor" and starts again at page one:
        // a client that follows it would never stop.
        $request->validate(['cursor' => ['nullable', 'string', function (string $key, mixed $value, Closure $fail) {
            if (! is_int(Cursor::fromEncoded($value)?->toArray()['id'] ?? null)) {
                $fail(__('api.invalid_cursor'));
            }
        }]]);

        return $query->orderBy('id')->cursorPaginate($this->perPage($request), cursor: $request->input('cursor'));
    }

    private function perPage(Request $request): int
    {
        $request->validate(['per_page' => ['integer', 'min:1', 'max:'.config('api.pagination.max')]]);

        return $request->integer('per_page', config('api.pagination.default'));
    }
}
