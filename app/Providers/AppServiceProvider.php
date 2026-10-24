<?php

namespace App\Providers;

use App\Jira\JiraClient;
use App\Jira\JiraOAuth;
use App\Models\JiraConnection;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(JiraClient::class, fn ($app) => new JiraClient(JiraConnection::current(), $app->make(JiraOAuth::class)));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureGates();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // Inertia props stay flat; paginated collections still keep their "data" key.
        JsonResource::withoutWrapping();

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

    /**
     * Managers work their team's recognition queue. Until there is an HR or
     * leadership role, managers also get the cross-team leadership view.
     */
    protected function configureGates(): void
    {
        Gate::define('manage-team', fn (User $user): bool => $user->managedTeam()->exists());
        Gate::define('view-leadership', fn (User $user): bool => $user->managedTeam()->exists());
        Gate::define('administer', fn (User $user): bool => $user->is_admin);
    }
}
