<?php

namespace App\Models;

use App\Enums\InventoryMovementStatus;
use App\Enums\InventoryMovementType;
use App\Services\AccountingDecimal;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * Append-only stock ledger. Quantity is signed: positive increases stock,
 * negative decreases it. The only permitted change is the review decision
 * (approve or reject) of an adjustment that is still pending.
 */
#[Fillable(['item_id', 'branch_id', 'location_id', 'type', 'issue_movement_id', 'quantity', 'transaction_date', 'issued_to', 'reference', 'notes', 'purchase_order_id', 'purchase_order_line_id', 'transfer_group', 'idempotency_key', 'status', 'created_by', 'approved_by', 'approved_at', 'rejection_reason'])]
class InventoryMovement extends Model
{
    /** Columns a reviewer may set when deciding a pending adjustment. */
    private const REVIEW_FIELDS = ['status', 'approved_by', 'approved_at', 'rejection_reason', 'updated_at'];

    protected static function booted(): void
    {
        static::updating(function (InventoryMovement $movement): void {
            $wasPending = $movement->getRawOriginal('status') === InventoryMovementStatus::Pending->value;
            if (! $wasPending || array_diff(array_keys($movement->getDirty()), self::REVIEW_FIELDS) !== []) {
                throw new LogicException('Stock movements are immutable. Record a correcting movement instead.');
            }
        });
        static::deleting(function (): void {
            throw new LogicException('Stock movements cannot be deleted.');
        });
    }

    protected function casts(): array
    {
        return [
            'type' => InventoryMovementType::class, 'status' => InventoryMovementStatus::class,
            'quantity' => 'decimal:4', 'transaction_date' => 'date', 'approved_at' => 'datetime',
        ];
    }

    public function issueMovement(): BelongsTo
    {
        return $this->belongsTo(self::class, 'issue_movement_id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(self::class, 'issue_movement_id');
    }

    /**
     * Total quantity returned against this issue movement.
     */
    public function returnedQuantity(): string
    {
        if ($this->type !== InventoryMovementType::Issue) {
            return '0.0000';
        }

        $sum = $this->returns()
            ->where('type', InventoryMovementType::Return->value)
            ->where('status', InventoryMovementStatus::Posted->value)
            ->sum('quantity');

        return AccountingDecimal::string(BigDecimal::of((string) ($sum ?: '0'))->toScale(4));
    }

    /**
     * Remaining unreturned quantity for this issue movement.
     */
    public function remainingReturnableQuantity(): string
    {
        if ($this->type !== InventoryMovementType::Issue || $this->status !== InventoryMovementStatus::Posted) {
            return '0.0000';
        }

        $issued = AccountingDecimal::of($this->quantity)->abs();
        $returned = AccountingDecimal::of($this->returnedQuantity());
        $remaining = $issued->minus($returned);

        return $remaining->isNegative() ? '0.0000' : AccountingDecimal::string($remaining);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'item_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(InventoryLocation::class, 'location_id');
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function purchaseOrderLine(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderLine::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** The user who approved or rejected a pending adjustment. */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
