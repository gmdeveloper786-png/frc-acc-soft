<?php

use App\Enums\SystemRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Restrict global Cash Flow classification management away from the
     * general Accountant role so single-branch accountants cannot alter
     * organization-wide Cash Flow Statement classifications.
     */
    public function up(): void
    {
        $roleId = DB::table('roles')
            ->where('name', SystemRole::Accountant->value)
            ->where('guard_name', 'web')
            ->value('id');

        $permissionId = DB::table('permissions')
            ->where('name', 'cash_flow.manage_classification')
            ->where('guard_name', 'web')
            ->value('id');

        if ($roleId && $permissionId) {
            DB::table('role_has_permissions')
                ->where('role_id', $roleId)
                ->where('permission_id', $permissionId)
                ->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Intentionally non-restoring: rollback must not silently re-grant
        // organization-wide Cash Flow classification authority to branch Accountants.
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
