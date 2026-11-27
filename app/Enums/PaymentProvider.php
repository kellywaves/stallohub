<?php

declare(strict_types=1);

namespace App\Enums;

use App\Actions\Payments\MoolreGateway;
use App\Actions\Payments\PaymentGateway;
use App\Actions\Payments\PaystackGateway;
use App\Models\Business;

/**
 * The providers that can take online payments. Only one is active at a time (PAYMENT_PROVIDER in
 * .env); a provider that is no longer active still confirms the payments it already started.
 */
enum PaymentProvider: string
{
    case Moolre = 'moolre';
    case Paystack = 'paystack';

    /**
     * The provider new online checkouts go through, or null when online payments are off.
     */
    public static function active(): ?self
    {
        foreach (self::cases() as $provider) {
            if ($provider->isEnabled()) {
                return $provider;
            }
        }

        return null;
    }

    public function label(): string
    {
        return match ($this) {
            self::Moolre => 'Moolre',
            self::Paystack => 'Paystack',
        };
    }

    /**
     * Its keys are set, so it can confirm payments even when it no longer takes new ones.
     */
    public function isConfigured(): bool
    {
        return match ($this) {
            self::Moolre => Business::moolreConfigured() && filled(config('services.moolre.webhook_secret')),
            self::Paystack => filled(config('services.paystack.secret_key')),
        };
    }

    /**
     * It is the provider chosen in .env and its keys are set.
     */
    public function isEnabled(): bool
    {
        return (bool) config("services.{$this->value}.enabled") && $this->isConfigured();
    }

    public function gateway(): PaymentGateway
    {
        return app(match ($this) {
            self::Moolre => MoolreGateway::class,
            self::Paystack => PaystackGateway::class,
        });
    }
}
