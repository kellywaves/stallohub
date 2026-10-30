<?php

declare(strict_types=1);

use App\Models\BusinessInvitation;
use App\Models\User;

test('a user can exist with only a phone number', function (): void {
    $user = User::factory()->withoutEmail()->withoutPassword()->create();

    expect($user->fresh())->email->toBeNull()->password->toBeNull()->phone->toStartWith('+233');
});

test('an invitation can be created without an email', function (): void {
    $invitation = BusinessInvitation::factory()->withoutEmail()->create();

    expect($invitation->fresh()->email)->toBeNull();
});
