<?php

namespace Modules\SuperPdp\Entities;

use Illuminate\Database\Eloquent\Model;

class SuperPdpSyncCursor extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'metadata' => 'array',
    ];
}
