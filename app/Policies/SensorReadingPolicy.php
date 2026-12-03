<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SensorReading;
use App\Models\User;

/** Written only by the TTN webhook; the panel may look but not change. */
class SensorReadingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_admin;
    }

    public function view(User $user, SensorReading $sensorReading): bool
    {
        return $user->is_admin;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, SensorReading $sensorReading): bool
    {
        return false;
    }

    public function delete(User $user, SensorReading $sensorReading): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
