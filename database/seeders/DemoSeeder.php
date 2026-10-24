<?php

namespace Database\Seeders;

use App\Enums\ContributionKind;
use App\Enums\TriggerRule;
use App\Enums\Visibility;
use App\Models\Contribution;
use App\Models\CultureValue;
use App\Models\JiraIssue;
use App\Models\Recognition;
use App\Models\RecognitionTrigger;
use App\Models\Team;
use App\Models\User;
use App\Services\OccasionTriggers;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Illustrative data from the Notado prototype. Sign in as
 * marina@notado.test with the password "password".
 */
class DemoSeeder extends Seeder
{
    private const MESSAGES = [
        'Obrigado por segurar a operação durante a virada do mês. Sua calma fez o time inteiro trabalhar melhor.',
        'Sua revisão encontrou detalhes que ninguém tinha visto. A entrega saiu muito mais redonda.',
        'Você parou o que estava fazendo para me ajudar a destravar a integração. Fez toda a diferença no prazo.',
        'O atendimento que você deu ao cliente virou referência para o time. Cuidado de verdade.',
        'Você trouxe uma ideia simples que economizou horas de retrabalho para todo mundo.',
        'Obrigada por documentar o processo com tanto carinho. Quem chegou depois agradece.',
        'Sua iniciativa de puxar a retrospectiva ajudou o time a sair mais preparado.',
        'Os testes que você fez antes da publicação evitaram um problema sério em produção.',
    ];

    /** @var Collection<string, CultureValue> */
    private Collection $values;

    /**
     * Seed the prototype's people, Jira facts, triggers and recognitions.
     */
    public function run(): void
    {
        fake()->seed(2026);
        $this->values = CultureValue::all()->keyBy('name')->toBase();

        $product = Team::create(['name' => 'Produto', 'jira_project_key' => 'PROD']);
        $operations = Team::create(['name' => 'Operações', 'jira_project_key' => 'OPS']);
        $experience = Team::create(['name' => 'Experiência', 'jira_project_key' => 'CX']);

        $marina = $this->person($product, 'Marina Costa', 'Gestora de Produto', 'marina@notado.test');
        $ana = $this->person($product, 'Ana Lima', 'Product Designer', avatar: 'photo-1580489944761-15a19d654956');
        $pedro = $this->person($product, 'Pedro Clicks', 'Desenvolvedor', avatar: 'photo-1500648767791-00dcc994a43e');
        $julia = $this->person($product, 'Júlia Mendes', 'Analista de Marketing', avatar: 'photo-1534528741775-53994a69daeb');
        $lucas = $this->person($product, 'Lucas Almeida', 'Desenvolvedor Front-end', avatar: 'photo-1506794778202-cad84cf45f1d');
        $beatriz = $this->person($product, 'Beatriz Nunes', 'Analista de Qualidade', avatar: 'photo-1517841905240-472988babdf9');
        $productOthers = User::factory(6)->create(['team_id' => $product->id]);
        $product->update(['manager_id' => $marina->id]);
        $marina->forceFill(['is_admin' => true])->save();

        $rafael = $this->person($experience, 'Rafael Oliveira', 'Gestor de Experiência');
        $experienceOthers = User::factory(47)->create(['team_id' => $experience->id]);
        $experience->update(['manager_id' => $rafael->id]);

        $operationsMembers = User::factory(20)->create(['team_id' => $operations->id]);
        $operations->update(['manager_id' => $operationsMembers->first()?->id]);

        $everyone = User::all();

        // Older recognitions explain how long each person has gone without one.
        $this->recognize($pedro, $ana, Visibility::Team, ['Colaboração'], 66, 12, $everyone,
            'Ana, você transformou um problema complexo em uma experiência simples. Sua escuta nas entrevistas e o cuidado com cada detalhe fizeram toda a diferença no lançamento. Muito bom construir isso com você!');
        $this->recognize($rafael, $julia, Visibility::Company, ['Qualidade'], 35, 24, $everyone,
            'A campanha ficou incrível! Júlia conectou os times, trouxe novas ideias e entregou uma comunicação que tem a nossa cara. Um resultado para celebrar juntos.');
        $this->recognize($ana, $lucas, Visibility::Profile, ['Colaboração'], 24, 3, $everyone,
            'Lucas, obrigada por pegar junto no protótipo navegável. Sem você, o teste com usuários não teria acontecido nessa semana.');
        $this->recognize($marina, $beatriz, Visibility::Private, ['Qualidade'], 18, 0, $everyone,
            'Beatriz, quero te agradecer pelo rigor nos testes do último ciclo. Sei que nem sempre é visível, mas eu vejo.');
        $this->recognize($julia, $productOthers[0], Visibility::Company, ['Cuidado com as pessoas'], 1, 9, $everyone,
            'Obrigada por acolher as pessoas novas do time com tanta paciência. O onboarding ficou muito mais leve.');
        $this->recognize($beatriz, $productOthers[1], Visibility::Team, ['Colaboração', 'Qualidade'], 0, 4, $everyone,
            'Você revisou os casos de teste comigo e ainda sugeriu cenários que não tínhamos pensado. Parceria demais!', hoursAgo: 2);
        $this->recognize($marina, $pedro, Visibility::Team, ['Protagonismo'], 0, 8, $everyone,
            'Pedro, obrigada por assumir a investigação do incidente e compartilhar os aprendizados com o time. Sua iniciativa nos ajudou a resolver rápido e a sair mais preparados.', hoursAgo: 4);

        $this->productTriggers($product, $ana, $pedro, $julia, $lucas, $beatriz);

        // Date-sensitive occasions: Lucas's birthday is coming up and
        // Beatriz completes three years at the company today.
        $lucas->update(['birthday' => now()->addDays(2)->format('m-d')]);
        $beatriz->update(['hired_on' => now()->subYears(3)->toDateString()]);
        $ana->update(['birthday' => now()->addMonths(4)->format('m-d')]);

        $this->teamActivity($operations, $operationsMembers, recognized: 15, messages: 41, peerShare: 0.22, latencyDays: 3, everyone: $everyone);
        $this->teamActivity($experience, $experienceOthers->prepend($rafael), recognized: 40, messages: 75, peerShare: 0.52, latencyDays: 1, everyone: $everyone);

        app(OccasionTriggers::class)->generate(now());
    }

    private function person(Team $team, string $name, string $jobTitle, ?string $email = null, ?string $avatar = null): User
    {
        return User::factory()->create([
            'team_id' => $team->id,
            'name' => $name,
            'job_title' => $jobTitle,
            'email' => $email ?? fake()->unique()->safeEmail(),
            'avatar' => $avatar ? "https://images.unsplash.com/{$avatar}?w=160&h=160&fit=crop&crop=faces" : null,
        ]);
    }

    /**
     * @param  array<int, string>  $values
     * @param  Collection<int, User>  $everyone
     */
    private function recognize(
        User $sender,
        User $recipient,
        Visibility $visibility,
        array $values,
        int $daysAgo,
        int $celebrations,
        Collection $everyone,
        string $message,
        int $hoursAgo = 0,
        ?RecognitionTrigger $trigger = null,
    ): Recognition {
        $createdAt = now()->subDays($daysAgo)->subHours($hoursAgo);

        $recognition = Recognition::create([
            'sender_id' => $sender->id,
            'recipient_id' => $recipient->id,
            'team_id' => $sender->team_id,
            'trigger_id' => $trigger?->id,
            'message' => $message,
            'visibility' => $visibility,
        ]);
        $recognition->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();
        $recognition->values()->attach($this->values->only($values)->pluck('id'));

        if ($celebrations > 0 && $visibility !== Visibility::Private) {
            $recognition->celebrants()->attach(
                $everyone->except([$sender->id, $recipient->id])->random($celebrations)->pluck('id'),
            );
        }

        return $recognition;
    }

    private function productTriggers(Team $team, User $ana, User $pedro, User $julia, User $lucas, User $beatriz): void
    {
        $issue = fn (string $key, string $summary, int $daysAgo) => JiraIssue::create([
            'team_id' => $team->id,
            'jira_id' => (string) (10000 + (int) substr($key, 5)),
            'key' => $key,
            'summary' => $summary,
            'status' => 'Concluído',
            'resolved_at' => now()->subDays($daysAgo),
        ]);

        $payment = $issue('PROD-142', 'Integração com o gateway de pagamento', 0);
        $environment = $issue('PROD-145', 'Ambiente de homologação do pagamento', 0);
        $onboarding = $issue('PROD-138', 'Comunicação do onboarding', 1);
        $form = $issue('PROD-153', 'Integração do formulário de contato', 1);
        $signup = $issue('PROD-154', 'Validação do cadastro', 0);
        $signupFix = $issue('PROD-150', 'Correção do formulário de cadastro', 0);

        $fact = fn (User $user, JiraIssue $issue, ContributionKind $kind, string $description, ?User $confirmedBy = null) => Contribution::create([
            'user_id' => $user->id,
            'jira_issue_id' => $issue->id,
            'confirmed_by_id' => $confirmedBy?->id,
            'kind' => $kind,
            'description' => $description,
            'external_id' => "jira:{$issue->key}:{$kind->value}:{$user->id}",
            'occurred_at' => $issue->resolved_at,
        ]);

        $trigger = function (User $user, ContributionKind $kind, TriggerRule $rule, string $title, string $summary, Contribution ...$facts): void {
            RecognitionTrigger::create([
                'user_id' => $user->id,
                'kind' => $kind,
                'rule' => $rule,
                'title' => $title,
                'summary' => $summary,
            ])->contributions()->attach(array_map(fn (Contribution $c) => $c->id, $facts));
        };

        $trigger($ana, ContributionKind::Test, TriggerRule::UnrecognizedContribution,
            'Teste e ajuda que não ficaram no nome do card',
            'Testou o fluxo de pagamento e encontrou uma falha antes da entrega. Pedro registrou que Ana ajudou a configurar o ambiente.',
            $fact($ana, $payment, ContributionKind::Test, 'Falha identificada no pagamento antes da entrega'),
            $fact($ana, $environment, ContributionKind::Help, 'Apoio na configuração do ambiente', $pedro));

        $trigger($julia, ContributionKind::Review, TriggerRule::UnrecognizedContribution,
            'Revisão que tornou a entrega mais clara',
            'Revisou a comunicação do onboarding e apontou inconsistências antes da publicação.',
            $fact($julia, $onboarding, ContributionKind::Review, 'Revisora registrada'));

        $trigger($pedro, ContributionKind::Delivery, TriggerRule::FirstDelivery,
            'A primeira integração de pagamento foi entregue',
            'Concluiu a integração com o gateway. Ana participou dos testes e do apoio ao ambiente.',
            $fact($pedro, $payment, ContributionKind::Delivery, 'Responsável pela integração'));

        $trigger($lucas, ContributionKind::Help, TriggerRule::ConfirmedHelp,
            'Apoio que desbloqueou uma entrega',
            'Lucas ajudou Pedro a corrigir a integração do formulário. O apoio foi registrado pelo colega na tarefa.',
            $fact($lucas, $form, ContributionKind::Help, 'Apoio na correção da integração', $pedro));

        $trigger($beatriz, ContributionKind::Test, TriggerRule::TestContribution,
            'Um teste que evitou um erro na publicação',
            'Beatriz identificou uma falha de validação no cadastro durante os testes e registrou o problema antes da publicação.',
            $fact($beatriz, $signup, ContributionKind::Test, 'Falha de validação encontrada antes da entrega'));

        $trigger($pedro, ContributionKind::Review, TriggerRule::Review,
            'Revisão de uma correção',
            'Revisou a correção do formulário de cadastro.',
            $fact($pedro, $signupFix, ContributionKind::Review, 'Revisão concluída'));
    }

    /**
     * Spread a month of recognitions over a team so the leadership view has data.
     *
     * @param  Collection<int, User>  $members
     * @param  Collection<int, User>  $everyone
     */
    private function teamActivity(Team $team, Collection $members, int $recognized, int $messages, float $peerShare, int $latencyDays, Collection $everyone): void
    {
        $manager = $members->firstWhere('id', $team->manager_id) ?? $members->first();
        $recipients = $members->where('id', '!=', $manager?->id)->shuffle()->take($recognized)->values();
        $monthDays = max(1, now()->day - 1);

        for ($i = 0; $i < $messages; $i++) {
            $recipient = $recipients[$i % $recipients->count()];
            $sender = fake()->boolean((int) ($peerShare * 100))
                ? $members->where('id', '!=', $recipient->id)->random()
                : $manager;
            $daysAgo = fake()->numberBetween(0, $monthDays);
            $kind = fake()->randomElement(ContributionKind::cases());

            $contribution = Contribution::create([
                'user_id' => $recipient->id,
                'kind' => $kind,
                'description' => $kind->label().' registrada',
                'occurred_at' => now()->subDays($daysAgo + $latencyDays),
            ]);
            $trigger = RecognitionTrigger::create([
                'user_id' => $recipient->id,
                'kind' => $kind,
                'rule' => TriggerRule::UnrecognizedContribution,
                'title' => $kind->label().' registrada',
                'summary' => $contribution->description,
                'resolved_at' => now()->subDays($daysAgo),
            ]);
            $trigger->contributions()->attach($contribution->id);

            $this->recognize(
                $sender ?? $recipient, $recipient,
                fake()->randomElement([Visibility::Team, Visibility::Company]),
                fake()->randomElements(array_slice(CultureValueSeeder::VALUES, 0, 3), fake()->numberBetween(1, 2)),
                $daysAgo, fake()->numberBetween(0, 10), $everyone,
                fake()->randomElement(self::MESSAGES),
                trigger: $trigger,
            );
        }
    }
}
