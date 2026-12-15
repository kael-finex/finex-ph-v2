<?php

namespace App\Policies;

use App\Models\AppSetting;
use App\Models\User;

class AppSettingPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('settings.view');
    }

    public function manage(User $actor, ?AppSetting $setting = null): bool
    {
        return $actor->can('settings.manage');
    }
}
