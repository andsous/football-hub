<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TeamSearchRequest;
use App\Http\Resources\MatchResource;
use App\Http\Resources\TeamResource;
use App\Models\Team;
use App\Services\Football\FootballMatchClassifier;
use App\Services\Football\FootballQueryService;
use App\Services\Football\FootballSnapshot;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class TeamController extends Controller
{
    public function __construct(
        private readonly FootballQueryService $query,
        private readonly FootballMatchClassifier $classifier,
    ) {}

    public function search(TeamSearchRequest $request): JsonResponse
    {
        $snapshot = $this->query->searchTeams($request->validated('q'));

        return $this->payload(TeamResource::collection($snapshot->data), $snapshot);
    }

    public function fixtures(int $id): JsonResponse
    {
        $team = $this->resolve($id);
        $snapshot = $this->query->teamMatches($team->external_id);

        return $this->payload(
            MatchResource::collection($this->classifier->fixtures($snapshot->data)),
            $snapshot,
            $team,
        );
    }

    public function results(int $id): JsonResponse
    {
        $team = $this->resolve($id);
        $snapshot = $this->query->teamMatches($team->external_id);

        return $this->payload(
            MatchResource::collection($this->classifier->results($snapshot->data)),
            $snapshot,
            $team,
        );
    }

    private function resolve(int $id): Team
    {
        $catalog = $this->query->teamCatalog();
        $team = $catalog->data->firstWhere('id', $id);

        if ($team === null) {
            throw new NotFoundHttpException('Team not found.');
        }

        return $team;
    }

    private function payload(mixed $resource, FootballSnapshot $snapshot, ?Team $team = null): JsonResponse
    {
        $meta = $snapshot->meta();

        if ($team !== null) {
            $meta['team'] = (new TeamResource($team))->resolve();
        }

        return $resource->additional(['meta' => $meta])->response();
    }
}
