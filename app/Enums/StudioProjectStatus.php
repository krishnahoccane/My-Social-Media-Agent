<?php

namespace App\Enums;

enum StudioProjectStatus: string
{
    case Draft = 'draft';
    case Generating = 'generating';
    case ReadyForReview = 'ready_for_review';
    case Completed = 'completed';
    case Archived = 'archived';
    case Failed = 'failed';

    public function label(): string
    {
        return str_replace('_', ' ', $this->value);
    }
}
