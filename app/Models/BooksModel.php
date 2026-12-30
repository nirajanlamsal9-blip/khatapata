<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A record that belongs to one company. */
abstract class BooksModel extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    /** @param Builder<static> $query */
    public function scopeOfCompany(Builder $query, int $company): void
    {
        $query->where($this->qualifyColumn('company_id'), $company);
    }
}
