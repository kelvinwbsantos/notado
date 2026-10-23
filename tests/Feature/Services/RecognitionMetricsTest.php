<?php

use App\Models\Contribution;
use App\Models\CultureValue;
use App\Models\Recognition;
use App\Models\RecognitionTrigger;
use App\Models\Team;
use App\Models\User;
use App\Services\RecognitionMetrics;

test('team metrics measure coverage, latency and who is recognizing', function () {
    $team = Team::factory()->create();
    $manager = User::factory()->create(['team_id' => $team->id]);
    $team->update(['manager_id' => $manager->id]);
    [$ana, $pedro, $julia] = User::factory(3)->create(['team_id' => $team->id]);

    $recognize = function (User $from, User $to, ?int $latencyDays = null) {
        $trigger = null;

        if ($latencyDays !== null) {
            $trigger = RecognitionTrigger::factory()->resolved()->create(['user_id' => $to->id]);
            $trigger->contributions()->attach(Contribution::factory()->create([
                'user_id' => $to->id,
                'occurred_at' => now()->subDays($latencyDays),
            ]));
        }

        return Recognition::factory()->create([
            'sender_id' => $from->id,
            'recipient_id' => $to->id,
            'trigger_id' => $trigger?->id,
        ]);
    };

    $recognize($manager, $ana, 1);
    $recognize($pedro, $ana, 3);
    $recognize($manager, $pedro, 2);
    $old = $recognize($ana, $julia);
    $old->forceFill(['created_at' => now()->subMonths(2)])->save();

    $metrics = new RecognitionMetrics(now()->subDays(7), now()->addMinute());
    [$row] = $metrics->teams(collect([$team]));

    expect($row)
        ->members->toBe(4)
        ->recognized->toBe(2)
        ->unrecognized->toBe(2)
        ->messages->toBe(3)
        ->median_latency_days->toBe(2.0)
        ->peer_share->toBe(33);
});

test('the summary reports concentration and values that did not show up', function () {
    $values = collect(['Colaboração', 'Qualidade', 'Cuidado com as pessoas'])
        ->map(fn ($name, $position) => CultureValue::factory()->create(['name' => $name, 'position' => $position]));

    $star = User::factory()->create();
    Recognition::factory(3)->create(['recipient_id' => $star->id])
        ->each(fn (Recognition $r) => $r->values()->attach($values[0]));
    Recognition::factory()->create()->values()->attach($values[1]);

    $summary = (new RecognitionMetrics(now()->subDay(), now()->addMinute()))->summary();

    expect($summary)
        ->messages->toBe(4)
        ->recognized->toBe(2)
        ->concentration->toBe(100)
        ->values_present->toBe(['Colaboração', 'Qualidade'])
        ->values_missing->toBe(['Cuidado com as pessoas']);
});

test('metrics stay empty without recognitions', function () {
    $summary = RecognitionMetrics::currentMonth()->summary();

    expect($summary)
        ->messages->toBe(0)
        ->median_latency_days->toBeNull()
        ->concentration->toBeNull()
        ->peer_share->toBeNull();
});
