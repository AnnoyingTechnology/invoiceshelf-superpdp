<?php

namespace Modules\SuperPdp\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuperPdpInvoiceEvent extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'payload' => 'array',
        'occurred_at' => 'datetime',
    ];

    public function sync(): BelongsTo
    {
        return $this->belongsTo(SuperPdpInvoiceSync::class, 'super_pdp_invoice_sync_id');
    }
}
