<?php

namespace Workbench\App\Models;

use Illuminate\Database\Eloquent\Model;
use Whitecube\NovaFlexibleContent\Value\FlexibleCast;

class Page extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'content' => FlexibleCast::class,
        ];
    }
}
