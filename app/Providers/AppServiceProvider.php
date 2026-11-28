<?php

declare(strict_types=1);

namespace App\Providers;

use App\Actions\Moolre\DisableSandboxInProduction;
use App\Actions\Payments\WarnAboutUnknownPaymentProvider;
use App\Actions\Paystack\DisableTestKeysInProduction;
use App\Http\Middleware\SetCurrentBusiness;
use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Mirror\Events\ImpersonationStarted;
use Mirror\Events\ImpersonationStopped;
use RalphJSmit\Laravel\SEO\Facades\SEOManager;
use RalphJSmit\Laravel\SEO\TagCollection;
use RalphJSmit\Laravel\SEO\Tags\TitleTag;
use Throwable;

final class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();
        $this->configureHttpClients();
        $this->configureSeo();
        $this->configureNotificationChannels();
        $this->configureRateLimits();
        $this->configureImpersonationAuditLogging();
    }

    /**
     * Broadcast texts are sent at most this many a minute, so Arkesel is never flooded.
     */
    private function configureRateLimits(): void
    {
        RateLimiter::for('broadcast-sms', fn (): Limit => Limit::perMinute((int) config('services.sms.broadcast_per_minute')));
    }

    /**
     * Notifications can use the 'sms' channel, which sends through Arkesel.
     */
    private function configureNotificationChannels(): void
    {
        Notification::extend('sms', fn (Application $app): SmsChannel => $app->make(SmsChannel::class));
    }

    /**
     * Record the start and end of impersonation sessions for audit traceability.
     */
    private function configureImpersonationAuditLogging(): void
    {
        Event::listen(ImpersonationStarted::class, function (ImpersonationStarted $event): void {
            Log::info('User impersonation started', [
                'impersonator_id' => $event->impersonator->getAuthIdentifier(),
                'impersonated_id' => $event->impersonated->getAuthIdentifier(),
                'context' => $event->context,
            ]);
        });

        Event::listen(ImpersonationStopped::class, function (ImpersonationStopped $event): void {
            Log::info('User impersonation stopped', [
                'impersonator_id' => $event->impersonator->getAuthIdentifier(),
                'impersonated_id' => $event->impersonated->getAuthIdentifier(),
                'context' => $event->context,
            ]);
        });
    }

    /**
     * Inertia's <Head> renders each page's <title>; the SEO package adds the rest.
     */
    private function configureSeo(): void
    {
        SEOManager::tagTransformer(fn (TagCollection $tags): TagCollection => $tags->reject(fn (Renderable $tag): bool => $tag instanceof TitleTag));
    }

    /**
     * Http::moolre() is a client pointed at the Moolre API with the public key, which is all
     * collections and status checks need. Nothing is retried: Moolre dedupes on Idempotency-Key.
     *
     * Http::paystack() is a client already pointed at the Paystack API with the secret key. Only
     * reads are retried, and only when Paystack could not answer (no connection or a server error): a repeated POST reuses its reference, so Paystack answers "Duplicate
     * Transaction Reference" and hides why the first one failed.
     */
    private function configureHttpClients(): void
    {
        app(DisableSandboxInProduction::class)->handle();
        app(DisableTestKeysInProduction::class)->handle();
        app(WarnAboutUnknownPaymentProvider::class)->handle();

        Http::macro('moolre', fn (): PendingRequest => Http::baseUrl((string) config('services.moolre.base_url'))
            ->withHeaders([
                'X-API-USER' => (string) config('services.moolre.user'),
                'X-API-PUBKEY' => (string) config('services.moolre.public_key'),
            ])
            ->acceptJson()
            ->asJson()
            ->timeout(15));

        Http::macro('paystack', fn (): PendingRequest => Http::baseUrl((string) config('services.paystack.base_url'))
            ->withToken((string) config('services.paystack.secret_key'))
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->retry(2, 250, fn (Throwable $exception, PendingRequest $request, ?string $method): bool => $method === 'GET'
                && ($exception instanceof ConnectionException || ($exception instanceof RequestException && $exception->response->serverError())), throw: false));

    }

    /**
     * Grant super-admins every ability and scope permissions to the current business.
     */
    private function configureAuthorization(): void
    {
        Gate::before(fn (User $user): ?bool => $user->isSuperAdmin() ? true : null);

        /** @var \Illuminate\Foundation\Http\Kernel $kernel */
        $kernel = $this->app->make(Kernel::class);

        $kernel->addToMiddlewarePriorityBefore(SetCurrentBusiness::class, SubstituteBindings::class);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    private function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
