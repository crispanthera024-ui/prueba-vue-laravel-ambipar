<?php

namespace App\Http\Controllers;

use App\Http\Requests\GenerateRouteRequest;
use App\Http\Requests\RouteRequest;
use App\Models\Location;
use App\Models\Routes;
use Fhaculty\Graph\Graph;
use Graphp\Algorithms\ShortestPath\Dijkstra;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use OutOfBoundsException;
use UnexpectedValueException;

class RouteController extends Controller
{
    public function index(): JsonResponse
    {
        $routes = Routes::query()
            ->with(['location:id,label', 'destination:id,label'])
            ->latest('id')
            ->get()
            ->map(function (Routes $route): array {
                return [
                    'id' => $route->id,
                    'origin' => $route->location?->label,
                    'destination' => $route->destination?->label,
                    'distance_km' => (float) $route->total_distance,
                    'duration_minutes' => (float) $route->total_duration,
                    'status' => $route->status,
                    'created_at' => $route->created_at?->toDateTimeString(),
                ];
            });

        return response()->json([
            'routes' => $routes,
        ], Response::HTTP_OK);
    }

    public function generate(GenerateRouteRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $nodesById = collect($validated['nodes'])->keyBy('id');
        $originId = $this->resolveNodeId($validated['origin'], $validated['nodes']);
        $destinationId = $this->resolveNodeId($validated['destination'], $validated['nodes']);

        if ($originId === null || $destinationId === null) {
            return response()->json([
                'message' => 'Origin and destination must exist in nodes by id, name, or label.',
                'available_nodes' => $nodesById->keys()->values(),
            ], 422);
        }

        $graph = new Graph();
        $vertices = [];

        foreach ($nodesById as $nodeId => $nodeData) {
            $vertices[$nodeId] = $graph->createVertex($nodeId);
        }

        foreach ($validated['edges'] as $edge) {
            if (!isset($vertices[$edge['from']], $vertices[$edge['to']])) {
                return response()->json([
                    'message' => 'Each edge must reference valid node ids.',
                ], 422);
            }

            $vertices[$edge['from']]
                ->createEdgeTo($vertices[$edge['to']])
                ->setWeight((float) $edge['weight']);
        }

        try {
            $algorithm = new Dijkstra($vertices[$originId]);
            $pathEdges = $algorithm->getEdgesTo($vertices[$destinationId])->getVector();
            $totalWeight = (float) $algorithm->getDistance($vertices[$destinationId]);
        } catch (OutOfBoundsException|UnexpectedValueException $exception) {
            return response()->json([
                'message' => 'No valid path was found for the provided graph.',
                'error' => $exception->getMessage(),
            ], 422);
        }

        // In this example, edge weight is treated as distance in kilometers.
        $distanceKm = round($totalWeight, 2);
        $averageSpeedKmH = 40;
        $durationMinutes = round(($distanceKm / $averageSpeedKmH) * 60, 1);

        $orderedVertexIds = [$originId];
        $currentVertex = $vertices[$originId];

        foreach ($pathEdges as $edge) {
            $nextVertex = $edge->getVertexToFrom($currentVertex);
            $orderedVertexIds[] = (string) $nextVertex->getId();
            $currentVertex = $nextVertex;
        }

        $coordinates = collect($orderedVertexIds)
            ->map(function (string $nodeId) use ($nodesById): array {
                $node = $nodesById->get($nodeId);

                return [
                    'id' => $nodeId,
                    'lat' => (float) $node['lat'],
                    'lng' => (float) $node['lng'],
                ];
            })
            ->values();

        return response()->json([
            'message' => 'Shortest path calculated successfully.',
            'origin' => $originId,
            'destination' => $destinationId,
            'total_weight' => $totalWeight,
            'distance_km' => $distanceKm,
            'duration_minutes' => $durationMinutes,
            'coordinates' => $coordinates,
        ], Response::HTTP_OK);
    }

    private function resolveNodeId(string $value, array $nodes): ?string
    {
        $needle = mb_strtolower(trim($value));

        foreach ($nodes as $node) {
            $id = (string) $node['id'];
            $name = isset($node['name']) ? mb_strtolower((string) $node['name']) : null;
            $label = isset($node['label']) ? mb_strtolower((string) $node['label']) : null;

            if (mb_strtolower($id) === $needle || $name === $needle || $label === $needle) {
                return $id;
            }
        }

        return null;
    }

    public function store(RouteRequest $request) : JsonResponse {
        
        $validated = $request->validated();

        DB::beginTransaction();

        $location = Location::firstOrCreate(
            ['label' => $validated['origin']],
            [
                'latitude' => $validated['coordinates'][0]['lat'],
                'longitude' => $validated['coordinates'][0]['lng'],
                'source_type' => 'user_input',
                'raw_input' => $validated['origin']
            ]
        );


        $destination = Location::firstOrCreate(
            ['label' => $validated['destination']],
            [
                'latitude' => $validated['coordinates'][count($validated['coordinates']) - 1]['lat'],
                'longitude' => $validated['coordinates'][count($validated['coordinates']) - 1]['lng'],
                'source_type' => 'user_input',
                'raw_input' => $validated['destination']
            ]
        );


        $Routes = Routes::create([
            'location_id' => $location->id,
            'destination_id' => $destination->id,
            'total_distance' => $validated['distance_km'],
            'total_duration' => $validated['duration_minutes'],
            'route_segments' => json_encode($validated['edges']),
            'status' => 'completed'
        ]);


        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Route stored successfully.',
            'route_id' => $Routes->id,
        ], Response::HTTP_CREATED);
    }
}
