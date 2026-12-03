<?php

use App\Integrations\Football\FootballPayloadNormalizer;
use Tests\Fixtures\FootballApiFixtures;

test('it maps championship team and match fields from observed payloads', function () {
    $normalizer = new FootballPayloadNormalizer;
    $championship = $normalizer->championship(FootballApiFixtures::competitions()['competitions'][0]);
    $team = $normalizer->team(FootballApiFixtures::arsenal());
    $finished = $normalizer->match(FootballApiFixtures::finishedMatch());
    $timed = $normalizer->match(FootballApiFixtures::timedMatch());
    $draw = $normalizer->match(FootballApiFixtures::drawMatch());

    expect($championship)->toMatchArray([
        'external_id' => 2021,
        'name' => 'Premier League',
        'code' => 'PL',
        'emblem_url' => 'https://crests.football-data.org/PL.png',
        'country' => 'England',
    ])
        ->and($team)->toMatchArray([
            'external_id' => 57,
            'name' => 'Arsenal FC',
            'short_name' => 'Arsenal',
            'crest_url' => 'https://crests.football-data.org/57.png',
        ])
        ->and($finished['home_score'])->toBe(0)
        ->and($finished['away_score'])->toBe(1)
        ->and($finished['venue_present'])->toBeFalse()
        ->and($timed['home_score'])->toBeNull()
        ->and($timed['away_score'])->toBeNull()
        ->and($draw['home_score'])->toBe(0)
        ->and($draw['away_score'])->toBe(0)
        ->and($finished['scheduled_at']->timezone->getName())->toBe('UTC')
        ->and($finished['scheduled_at']->toIso8601String())->toBe('2026-11-08T20:00:00+00:00');
});

test('it accepts documented fullTime homeTeam keys as a defensive fallback', function () {
    $raw = FootballApiFixtures::finishedMatch();
    $raw['score']['fullTime'] = ['homeTeam' => 3, 'awayTeam' => 2];

    $normalized = (new FootballPayloadNormalizer)->match($raw);

    expect($normalized['home_score'])->toBe(3)
        ->and($normalized['away_score'])->toBe(2);
});

test('it skips records without a valid external id', function () {
    $normalizer = new FootballPayloadNormalizer;

    expect($normalizer->championship(['name' => 'Premier League', 'code' => 'PL']))->toBeNull()
        ->and($normalizer->team(['name' => 'Arsenal FC']))->toBeNull()
        ->and($normalizer->match(['utcDate' => '2026-11-08T20:00:00Z', 'status' => 'FINISHED']))->toBeNull();
});

test('it distinguishes a missing venue key from an explicit null venue', function () {
    $normalizer = new FootballPayloadNormalizer;
    $missing = $normalizer->match(FootballApiFixtures::finishedMatch());
    $presentNull = FootballApiFixtures::finishedMatch();
    $presentNull['venue'] = null;
    $withVenue = FootballApiFixtures::finishedMatch();
    $withVenue['venue'] = 'Anfield';

    expect($missing['venue_present'])->toBeFalse()
        ->and($missing['venue'])->toBeNull()
        ->and($normalizer->match($presentNull)['venue_present'])->toBeTrue()
        ->and($normalizer->match($presentNull)['venue'])->toBeNull()
        ->and($normalizer->match($withVenue)['venue'])->toBe('Anfield');
});
