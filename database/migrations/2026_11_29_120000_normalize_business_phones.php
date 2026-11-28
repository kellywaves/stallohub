<?php

declare(strict_types=1);

use App\Actions\NormalizePhoneNumber;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Business phones used to be saved as typed ("053 459 7140"), so WhatsApp links to the shop
 * pointed at a number WhatsApp could not find. Rewrites them as +233…; a phone whose
 * international form already belongs to another business is left as it is and logged.
 */
return new class extends Migration
{
    public function up(): void
    {
        $normalize = app(NormalizePhoneNumber::class);

        DB::table('businesses')
            ->whereNotNull('phone')
            ->where('phone', 'not like', '+%')
            ->orderBy('id')
            ->each(function (object $business) use ($normalize): void {
                $phone = $normalize->handle((string) $business->phone, $business->country ?? 'GH');

                if (DB::table('businesses')->where('phone', $phone)->exists()) {
                    Log::warning('Business phone left unchanged: its international form is taken.', ['business_id' => $business->id, 'phone' => $business->phone]);

                    return;
                }

                DB::table('businesses')->where('id', $business->id)->update(['phone' => $phone]);
            });
    }

    public function down(): void
    {
        //
    }
};
