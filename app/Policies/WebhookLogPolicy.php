<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\WebhookLog;

/** Written only by the TTN webhook; the panel may look but not change. */
class WebhookLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_admin;
    }

    public function view(User $user, WebhookLog $webhookLog): bool
    {
        return $user->is_admin;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, WebhookLog $webhookLog): bool
    {
        return false;
    }

    public function delete(User $user, WebhookLog $webhookLog): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
