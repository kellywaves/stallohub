<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Only one business may hold an approved sender ID, whatever its case, even when two admins
 * approve the same name at the same moment.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("create unique index sender_id_applications_approved_unique on sender_id_applications (lower(sender_id)) where status = 'approved'");
    }

    public function down(): void
    {
        DB::statement('drop index sender_id_applications_approved_unique');
    }
};
