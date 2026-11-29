<?php

namespace App\Models\Concerns;

use App\Enums\ApprovalStatus;
use Illuminate\Database\Eloquent\Builder;

/**
 * Shared pending / approved / rejected workflow for moderated content.
 *
 * @property ApprovalStatus $status
 * @property string|null $rejection_reason
 */
trait HasApprovalStatus
{
    public function initializeHasApprovalStatus(): void
    {
        $this->mergeCasts(['status' => ApprovalStatus::class]);
        $this->attributes['status'] ??= ApprovalStatus::Pending->value;
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('status'), ApprovalStatus::Approved);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('status'), ApprovalStatus::Pending);
    }

    public function isApproved(): bool
    {
        return $this->status === ApprovalStatus::Approved;
    }

    public function isPending(): bool
    {
        return $this->status === ApprovalStatus::Pending;
    }

    public function approve(): void
    {
        $this->forceFill(['status' => ApprovalStatus::Approved, 'rejection_reason' => null])->save();
    }

    public function reject(?string $reason = null): void
    {
        $this->forceFill(['status' => ApprovalStatus::Rejected, 'rejection_reason' => $reason])->save();
    }
}
