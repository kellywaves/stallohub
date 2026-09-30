<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/**
 * The stock ledger is part of the product data: anyone who can see products can read it.
 * Entries are only ever written by RecordInventoryTransaction, never edited through a policy.
 */
final class InventoryTransactionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('products:view');
    }
}
