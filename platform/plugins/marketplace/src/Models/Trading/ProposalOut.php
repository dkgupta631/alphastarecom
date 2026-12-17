<?php

namespace Botble\Marketplace\Models\Trading;

use Botble\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProposalOut extends BaseModel
{
    protected $table = 'it_proposal_out';

    protected $fillable = [
        'proposal_no',
        'proposal_date',
        'supplier_id',
        'supplier_name',
        'supplier_email',
        'supplier_contact_person',
        'customer_name',
        'customer_email',
        'customer_contact_person',
        'subject',
        'description',
        'closing_date',
        'currency',
        'isc_cost',
        'our_cost',
        'total_amount',
        'status',
        'internal_remarks',
        'approval_remarks',
        'store_id',
        'created_by',
    ];

    protected $casts = [
        'proposal_date' => 'date',
        'closing_date' => 'date',
        'isc_cost' => 'decimal:2',
        'our_cost' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CLOSED = 'closed';

    public static function statusLabels(): array
    {
        return [
            self::STATUS_DRAFT    => 'Draft',
            self::STATUS_PENDING  => 'Pending',
            self::STATUS_APPROVED => 'Approved',
            self::STATUS_REJECTED => 'Rejected',
            self::STATUS_CLOSED   => 'Closed',
        ];
    }

    public static function currencyOptions(): array
    {
        return ['MYR', 'USD', 'EUR', 'SGD', 'GBP', 'JPY', 'CNY', 'AUD'];
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ProposalDocument::class, 'proposal_id')
            ->where('proposal_type', 'out');
    }

    public static function generateProposalNo(): string
    {
        $year = now()->year;
        $prefix = 'PRP-' . $year . '-';
        $last = static::query()
            ->where('proposal_no', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('proposal_no');

        if ($last) {
            $seq = (int) substr($last, -3) + 1;
        } else {
            $seq = 1;
        }

        return $prefix . str_pad($seq, 3, '0', STR_PAD_LEFT);
    }
}
