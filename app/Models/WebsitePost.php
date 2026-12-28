<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsitePost extends Model
{
    protected $guarded = [];

    protected $casts = ['published_at' => 'datetime'];
}
