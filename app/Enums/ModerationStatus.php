<?php

namespace App\Enums;

enum ModerationStatus: string
{
    case DRAFT = 'draft';
    case PENDING = 'pending';
    case PENDING_APPROVAL = 'pending_approval';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case PUBLISHED = 'published';
    case EXPIRED = 'expired';
    case ARCHIVED = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::PENDING, self::PENDING_APPROVAL => 'Pending Approval',
            self::APPROVED => 'Approved',
            self::REJECTED => 'Rejected',
            self::PUBLISHED => 'Published',
            self::EXPIRED => 'Expired',
            self::ARCHIVED => 'Archived',
        };
    }

    public function isPending(): bool
    {
        return $this === self::PENDING || $this === self::PENDING_APPROVAL;
    }

    public function isLive(): bool
    {
        return $this === self::APPROVED || $this === self::PUBLISHED;
    }
}
