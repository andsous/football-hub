<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ChampionshipResource;
use App\Http\Resources\MatchResource;
use App\Models\Championship;
use App\Services\Football\FootballMatchClassifier;
use App\Services\Football\FootballQueryService;
use App\Services\Football\FootballSnapshot;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ChampionshipController extends Controller
{
    public function __construct(
        private readonly FootballQueryService $query,
        private readonly FootballMatchClassifier $classifier,
    ) {}

    public function index(): JsonResponse
    {
        $snapshot = $this->query->championships();

        return $this->payload(ChampionshipResource::collection($snapshot->data), $snapshot);
    }

    public function fixtures(int $id): JsonResponse
    {
        $championship = $this->resolve($id);
        $snapshot = $this->query->championshipMatches($championship->code);

        return $this->payload(
            MatchResource::collection($this->classifier->fixtures($snapshot->data)),
            $snapshot,
        );
    }

    public function results(int $id): JsonResponse
    {
        $championship = $this->resolve($id);
        $snapshot = $this->query->championshipMatches($championship->code);

        return $this->payload(
            MatchResource::collection($this->classifier->results($snapshot->data)),
            $snapshot,
        );
    }

    private function resolve(int $id): Championship
    {
        $snapshot = $this->query->championships();
        $championship = $snapshot->data->firstWhere('id', $id);

        if ($championship === null) {
            throw new NotFoundHttpException('Championship not found.');
        }

        return $championship;
    }

    private function payload(mixed $resource, FootballSnapshot $snapshot): JsonResponse
    {
        return $resource->additional(['meta' => $snapshot->meta()])->response();
    }
}
