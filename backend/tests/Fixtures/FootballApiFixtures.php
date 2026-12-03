<?php

namespace Tests\Fixtures;

final class FootballApiFixtures
{
    /**
     * @return array<string, mixed>
     */
    public static function competitions(bool $includeUnsupported = true): array
    {
        $competitions = [
            [
                'id' => 2021,
                'name' => 'Premier League',
                'code' => 'PL',
                'emblem' => 'https://crests.football-data.org/PL.png',
                'area' => ['id' => 2072, 'name' => 'England', 'code' => 'ENG'],
            ],
            [
                'id' => 2013,
                'name' => 'Campeonato Brasileiro Série A',
                'code' => 'BSA',
                'emblem' => 'https://crests.football-data.org/BSA.png',
                'area' => ['id' => 2032, 'name' => 'Brazil', 'code' => 'BRA'],
            ],
        ];

        if ($includeUnsupported) {
            $competitions[] = [
                'id' => 2001,
                'name' => 'UEFA Champions League',
                'code' => 'CL',
                'emblem' => 'https://crests.football-data.org/CL.png',
                'area' => ['id' => 2077, 'name' => 'Europe', 'code' => 'EUR'],
            ];
        }

        return [
            'count' => count($competitions),
            'filters' => ['client' => 'test'],
            'competitions' => $competitions,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function coverageCompetitions(bool $includeUnsupported = true): array
    {
        $payload = self::competitions(false);
        $extra = [
            [
                'id' => 2014,
                'name' => 'Primera Division',
                'code' => 'PD',
                'emblem' => 'https://crests.football-data.org/PD.png',
                'area' => ['id' => 2224, 'name' => 'Spain', 'code' => 'ESP'],
            ],
            [
                'id' => 2002,
                'name' => 'Bundesliga',
                'code' => 'BL1',
                'emblem' => 'https://crests.football-data.org/BL1.png',
                'area' => ['id' => 2088, 'name' => 'Germany', 'code' => 'DEU'],
            ],
            [
                'id' => 2019,
                'name' => 'Serie A',
                'code' => 'SA',
                'emblem' => 'https://crests.football-data.org/SA.png',
                'area' => ['id' => 2114, 'name' => 'Italy', 'code' => 'ITA'],
            ],
        ];

        /** @var list<array<string, mixed>> $competitions */
        $competitions = array_merge($payload['competitions'], $extra);

        if ($includeUnsupported) {
            $competitions[] = [
                'id' => 2001,
                'name' => 'UEFA Champions League',
                'code' => 'CL',
                'emblem' => 'https://crests.football-data.org/CL.png',
                'area' => ['id' => 2077, 'name' => 'Europe', 'code' => 'EUR'],
            ];
        }

        return [
            'count' => count($competitions),
            'filters' => ['client' => 'test'],
            'competitions' => $competitions,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function plTeams(): array
    {
        return [
            'count' => 2,
            'filters' => ['season' => '2026'],
            'competition' => [
                'id' => 2021,
                'name' => 'Premier League',
                'code' => 'PL',
                'emblem' => 'https://crests.football-data.org/PL.png',
            ],
            'teams' => [
                self::arsenal(),
                self::liverpool(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function bsaTeams(): array
    {
        return [
            'count' => 1,
            'filters' => ['season' => '2026'],
            'competition' => [
                'id' => 2013,
                'name' => 'Campeonato Brasileiro Série A',
                'code' => 'BSA',
            ],
            'teams' => [
                [
                    'id' => 1767,
                    'name' => 'SE Palmeiras',
                    'shortName' => 'Palmeiras',
                    'tla' => 'PAL',
                    'crest' => 'https://crests.football-data.org/1767.png',
                    'venue' => 'Allianz Parque',
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function pdTeams(): array
    {
        return [
            'count' => 1,
            'filters' => ['season' => '2026'],
            'competition' => [
                'id' => 2014,
                'name' => 'Primera Division',
                'code' => 'PD',
                'emblem' => 'https://crests.football-data.org/PD.png',
            ],
            'teams' => [
                [
                    'id' => 77,
                    'name' => 'Athletic Club',
                    'shortName' => 'Athletic',
                    'tla' => 'ATH',
                    'crest' => 'https://crests.football-data.org/77.png',
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function bl1Teams(): array
    {
        return [
            'count' => 1,
            'filters' => ['season' => '2026'],
            'competition' => [
                'id' => 2002,
                'name' => 'Bundesliga',
                'code' => 'BL1',
                'emblem' => 'https://crests.football-data.org/BL1.png',
            ],
            'teams' => [
                [
                    'id' => 1,
                    'name' => '1. FC Köln',
                    'shortName' => '1. FC Köln',
                    'tla' => 'KOE',
                    'crest' => 'https://crests.football-data.org/1.png',
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function saTeams(): array
    {
        return [
            'count' => 1,
            'filters' => ['season' => '2026'],
            'competition' => [
                'id' => 2019,
                'name' => 'Serie A',
                'code' => 'SA',
                'emblem' => 'https://crests.football-data.org/SA.png',
            ],
            'teams' => [
                [
                    'id' => 98,
                    'name' => 'AC Milan',
                    'shortName' => 'Milan',
                    'tla' => 'MIL',
                    'crest' => 'https://crests.football-data.org/98.png',
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function plMatches(): array
    {
        return [
            'filters' => ['season' => '2026'],
            'competition' => [
                'id' => 2021,
                'name' => 'Premier League',
                'code' => 'PL',
                'emblem' => 'https://crests.football-data.org/PL.png',
                'area' => ['name' => 'England'],
            ],
            'matches' => [
                self::finishedMatch(),
                self::timedMatch(),
                self::drawMatch(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function emptyMatches(): array
    {
        return [
            'filters' => ['season' => '2026'],
            'resultSet' => ['count' => 0],
            'competition' => [
                'id' => 2021,
                'name' => 'Premier League',
                'code' => 'PL',
            ],
            'matches' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function teamMatches(): array
    {
        return [
            'filters' => ['permission' => 'TIER_ONE', 'limit' => 100],
            'resultSet' => ['count' => 2],
            'matches' => [
                self::finishedMatch(),
                self::championsLeagueMatch(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function arsenal(): array
    {
        return [
            'id' => 57,
            'name' => 'Arsenal FC',
            'shortName' => 'Arsenal',
            'tla' => 'ARS',
            'crest' => 'https://crests.football-data.org/57.png',
            'venue' => 'Emirates Stadium',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function liverpool(): array
    {
        return [
            'id' => 64,
            'name' => 'Liverpool FC',
            'shortName' => 'Liverpool',
            'tla' => 'LIV',
            'crest' => 'https://crests.football-data.org/64.png',
            'venue' => 'Anfield',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function finishedMatch(): array
    {
        return [
            'id' => 560631,
            'utcDate' => '2026-11-08T20:00:00Z',
            'status' => 'FINISHED',
            'competition' => [
                'id' => 2021,
                'name' => 'Premier League',
                'code' => 'PL',
                'emblem' => 'https://crests.football-data.org/PL.png',
                'area' => ['name' => 'England'],
            ],
            'homeTeam' => self::liverpool(),
            'awayTeam' => self::arsenal(),
            'score' => [
                'winner' => 'AWAY_TEAM',
                'duration' => 'REGULAR',
                'fullTime' => ['home' => 0, 'away' => 1],
                'halfTime' => ['home' => 0, 'away' => 1],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function timedMatch(): array
    {
        return [
            'id' => 560662,
            'utcDate' => '2026-12-03T20:00:00Z',
            'status' => 'TIMED',
            'competition' => [
                'id' => 2021,
                'name' => 'Premier League',
                'code' => 'PL',
                'area' => ['name' => 'England'],
            ],
            'homeTeam' => self::arsenal(),
            'awayTeam' => self::liverpool(),
            'score' => [
                'winner' => null,
                'duration' => 'REGULAR',
                'fullTime' => ['home' => null, 'away' => null],
                'halfTime' => ['home' => null, 'away' => null],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function drawMatch(): array
    {
        return [
            'id' => 560700,
            'utcDate' => '2026-11-15T15:00:00Z',
            'status' => 'FINISHED',
            'competition' => [
                'id' => 2021,
                'name' => 'Premier League',
                'code' => 'PL',
                'area' => ['name' => 'England'],
            ],
            'homeTeam' => self::arsenal(),
            'awayTeam' => self::liverpool(),
            'score' => [
                'winner' => 'DRAW',
                'duration' => 'REGULAR',
                'fullTime' => ['home' => 0, 'away' => 0],
                'halfTime' => ['home' => 0, 'away' => 0],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function inPlayMatch(): array
    {
        return [
            'id' => 560801,
            'utcDate' => '2026-12-03T16:00:00Z',
            'status' => 'IN_PLAY',
            'competition' => [
                'id' => 2021,
                'name' => 'Premier League',
                'code' => 'PL',
                'area' => ['name' => 'England'],
            ],
            'homeTeam' => self::arsenal(),
            'awayTeam' => self::liverpool(),
            'score' => [
                'winner' => null,
                'duration' => 'REGULAR',
                'fullTime' => ['home' => 1, 'away' => 0],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function postponedMatch(): array
    {
        return [
            'id' => 560802,
            'utcDate' => '2026-12-10T20:00:00Z',
            'status' => 'POSTPONED',
            'competition' => [
                'id' => 2021,
                'name' => 'Premier League',
                'code' => 'PL',
                'area' => ['name' => 'England'],
            ],
            'homeTeam' => self::liverpool(),
            'awayTeam' => self::arsenal(),
            'score' => [
                'winner' => null,
                'duration' => 'REGULAR',
                'fullTime' => ['home' => null, 'away' => null],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function championsLeagueMatch(): array
    {
        return [
            'id' => 539001,
            'utcDate' => '2026-11-25T20:00:00Z',
            'status' => 'FINISHED',
            'competition' => [
                'id' => 2001,
                'name' => 'UEFA Champions League',
                'code' => 'CL',
                'area' => ['name' => 'Europe'],
            ],
            'homeTeam' => self::arsenal(),
            'awayTeam' => [
                'id' => 86,
                'name' => 'Real Madrid CF',
                'shortName' => 'Real Madrid',
                'crest' => 'https://crests.football-data.org/86.png',
            ],
            'score' => [
                'winner' => 'HOME_TEAM',
                'duration' => 'REGULAR',
                'fullTime' => ['home' => 2, 'away' => 1],
            ],
        ];
    }
}
