<?php

use App\Jira\JiraException;
use App\Jira\JiraSync;
use App\Models\Team;
use App\Models\User;
use App\Services\OccasionTriggers;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('notado:occasion-triggers', function (OccasionTriggers $occasions) {
    $created = $occasions->generate(now());
    $this->info("{$created} gatilho(s) de data criado(s).");
})->purpose('Cria gatilhos de aniversário e tempo de empresa para os próximos dias');

Schedule::command('notado:occasion-triggers')->dailyAt('06:00');

Artisan::command('notado:jira-sync {--team= : Id da equipe} {--days= : Reler os últimos N dias}', function (JiraSync $sync) {
    $teams = Team::whereNotNull('jira_project_key')
        ->when($this->option('team'), fn ($query, $id) => $query->whereKey($id))
        ->get();

    foreach ($teams as $team) {
        try {
            $result = $sync->team($team, $this->option('days') !== null ? (int) $this->option('days') : null);
            $this->info("{$team->name}: {$result['issues']} issue(s), {$result['contributions']} contribuição(ões) nova(s).");
        } catch (JiraException $exception) {
            $this->error("{$team->name}: {$exception->getMessage()}");
        }
    }
})->purpose('Importa do Jira as contribuições das issues concluídas');

Schedule::command('notado:jira-sync')->everyTenMinutes()->withoutOverlapping();

Artisan::command('notado:make-admin {email}', function (string $email) {
    $user = User::where('email', $email)->first();

    if ($user === null) {
        $this->error("Nenhuma pessoa com o e-mail {$email}.");

        return 1;
    }

    $user->forceFill(['is_admin' => true])->save();
    $this->info("{$user->name} agora administra o Notado.");

    return 0;
})->purpose('Dá acesso de administração a uma pessoa');
