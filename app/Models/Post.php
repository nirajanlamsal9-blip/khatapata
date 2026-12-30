<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** An article of the public blog. */
class Post extends Model
{
    public $timestamps = false;

    protected $guarded = [];
}
