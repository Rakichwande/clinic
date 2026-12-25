<?php

namespace App\Models;

use App\Concerns\BelongsToFacility;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $payer_id
 * @property string $member_number
 */
class PatientMembership extends Model
{
    use BelongsToFacility, HasUuids;

    protected $fillable = ['facility_id', 'patient_id', 'payer_id', 'member_number'];
}
