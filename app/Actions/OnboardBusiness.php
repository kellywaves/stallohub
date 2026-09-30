<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Creates a business on a merchant's behalf, with its logo and cover image if given. It stays
 * pending until the invited owner accepts.
 */
final readonly class OnboardBusiness
{
    public function __construct(private InviteBusinessMember $inviteMember)
    {
        //
    }

    /**
     * @param  array<string, mixed>  $details
     * @param  array{email: string, name?: string|null, phone?: string|null}  $owner
     */
    public function handle(array $details, array $owner, User $admin, ?UploadedFile $logo = null, ?UploadedFile $cover = null): Business
    {
        return DB::transaction(function () use ($details, $owner, $admin, $logo, $cover): Business {
            $business = Business::query()->create([
                ...$details,
                'status' => BusinessStatus::Pending,
            ]);

            if ($logo instanceof UploadedFile) {
                $business->addMedia($logo)->toMediaCollection(Business::LOGO_COLLECTION);
            }

            if ($cover instanceof UploadedFile) {
                $business->addMedia($cover)->toMediaCollection(Business::COVER_COLLECTION);
            }

            $this->inviteMember->handle($business, $owner, Role::BUSINESS_OWNER, $admin);

            return $business;
        });
    }
}
