<?php

namespace App\Models;

use App\Concerns\BelongsToFacility;
use Database\Factories\BranchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['facility_id', 'code', 'name'])]
class Branch extends Model
{
    /** @use HasFactory<BranchFactory> */
    use BelongsToFacility, HasFactory, HasUuids;
}
