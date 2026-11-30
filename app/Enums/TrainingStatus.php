<?php

namespace App\Enums;

enum TrainingStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';
}
