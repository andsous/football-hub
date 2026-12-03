<?php

namespace App\Integrations\Football;

use Illuminate\Support\Carbon;

class FootballPayloadNormalizer
{
    /**
     * @param  array<string, mixed>  $raw
     * @return array{external_id: int, name: string, code: string, emblem_url: ?string, country: ?string}|null
     */
    public function championship(array $raw): ?array
    {
        $externalId = $this->positiveInt($raw['id'] ?? null);
        $name = $this->nonEmptyString($raw['name'] ?? null);
        $code = $this->nonEmptyString($raw['code'] ?? null);

        if ($externalId === null || $name === null || $code === null) {
            return null;
        }

        $area = is_array($raw['area'] ?? null) ? $raw['area'] : [];

        return [
            'external_id' => $externalId,
            'name' => $name,
            'code' => strtoupper($code),
            'emblem_url' => $this->nullableString($raw['emblem'] ?? null),
            'country' => $this->nullableString($area['name'] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array{external_id: int, name: string, short_name: ?string, crest_url: ?string}|null
     */
    public function team(array $raw): ?array
    {
        $externalId = $this->positiveInt($raw['id'] ?? null);
        $name = $this->nonEmptyString($raw['name'] ?? null);

        if ($externalId === null || $name === null) {
            return null;
        }

        return [
            'external_id' => $externalId,
            'name' => $name,
            'short_name' => $this->nullableString($raw['shortName'] ?? null),
            'crest_url' => $this->nullableString($raw['crest'] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array{
     *     external_id: int,
     *     competition_external_id: ?int,
     *     competition_code: ?string,
     *     competition: array<string, mixed>|null,
     *     home_team: array{external_id: int, name: string, short_name: ?string, crest_url: ?string},
     *     away_team: array{external_id: int, name: string, short_name: ?string, crest_url: ?string},
     *     scheduled_at: Carbon,
     *     status: string,
     *     venue: ?string,
     *     venue_present: bool,
     *     home_score: ?int,
     *     away_score: ?int
     * }|null
     */
    public function match(array $raw): ?array
    {
        $externalId = $this->positiveInt($raw['id'] ?? null);
        $status = $this->nonEmptyString($raw['status'] ?? null);
        $scheduledAt = $this->utcDate($raw['utcDate'] ?? null);
        $homeTeam = is_array($raw['homeTeam'] ?? null) ? $this->team($raw['homeTeam']) : null;
        $awayTeam = is_array($raw['awayTeam'] ?? null) ? $this->team($raw['awayTeam']) : null;

        if ($externalId === null || $status === null || $scheduledAt === null || $homeTeam === null || $awayTeam === null) {
            return null;
        }

        $competition = is_array($raw['competition'] ?? null) ? $raw['competition'] : null;
        $normalizedCompetition = $competition !== null ? $this->championship($competition) : null;
        [$homeScore, $awayScore] = $this->fullTimeScores(is_array($raw['score'] ?? null) ? $raw['score'] : []);

        return [
            'external_id' => $externalId,
            'competition_external_id' => $normalizedCompetition['external_id'] ?? $this->positiveInt($competition['id'] ?? null),
            'competition_code' => $normalizedCompetition['code'] ?? $this->nonEmptyString($competition['code'] ?? null),
            'competition' => $competition,
            'home_team' => $homeTeam,
            'away_team' => $awayTeam,
            'scheduled_at' => $scheduledAt,
            'status' => $status,
            'venue' => array_key_exists('venue', $raw) ? $this->nullableString($raw['venue']) : null,
            'venue_present' => array_key_exists('venue', $raw),
            'home_score' => $homeScore,
            'away_score' => $awayScore,
        ];
    }

    /**
     * @param  array<string, mixed>  $score
     * @return array{0: ?int, 1: ?int}
     */
    private function fullTimeScores(array $score): array
    {
        $fullTime = is_array($score['fullTime'] ?? null) ? $score['fullTime'] : [];

        $home = array_key_exists('home', $fullTime)
            ? $fullTime['home']
            : ($fullTime['homeTeam'] ?? null);
        $away = array_key_exists('away', $fullTime)
            ? $fullTime['away']
            : ($fullTime['awayTeam'] ?? null);

        return [$this->nullableInt($home), $this->nullableInt($away)];
    }

    private function utcDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->utc();
        } catch (\Throwable) {
            return null;
        }
    }

    private function positiveInt(mixed $value): ?int
    {
        $int = $this->nullableInt($value);

        if ($int === null || $int <= 0) {
            return null;
        }

        return $int;
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value)) {
            return $value;
        }

        if (is_float($value) && $value == (int) $value) {
            return (int) $value;
        }

        return null;
    }

    private function nonEmptyString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function nullableString(mixed $value): ?string
    {
        return $this->nonEmptyString($value);
    }
}
