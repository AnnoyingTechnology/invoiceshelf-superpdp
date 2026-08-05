<?php

namespace Modules\SuperPdp\Entities;

use App\Models\Expense;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SuperPdpInvoiceSync extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'metadata' => 'array',
        'status_codes' => 'array',
        'submitted_at' => 'datetime',
        'last_synced_at' => 'datetime',
        'processing_started_at' => 'datetime',
        'processed_at' => 'datetime',
        'next_retry_at' => 'datetime',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(SuperPdpInvoiceEvent::class, 'super_pdp_invoice_sync_id');
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }
}
