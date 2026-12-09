<?php

namespace App\Enums;

/**
 * Review state of a content item's current draft. Independent of whether an
 * earlier version is already live.
 */
enum DraftStatus: string
{
    case Draft = 'draft';
    case InReview = 'in_review';
    case Approved = 'approved';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::InReview => 'In review',
            self::Approved => 'Approved',
        };
    }
}
