<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ValuationExport;

class ValuationExportPolicy
{
    /**
     * Determine whether the administrator can view the export status record.
     */
    public function view(User $user, ValuationExport $valuationExport): bool
    {
        return $user->is_admin === true && (int) $valuationExport->user_id === (int) $user->id;
    }

    /**
     * Determine whether the administrator can download the completed export file.
     */
    public function download(User $user, ValuationExport $valuationExport): bool
    {
        return $user->is_admin === true && (int) $valuationExport->user_id === (int) $user->id;
    }
}
