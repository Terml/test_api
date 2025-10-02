<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Building;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BuildingController extends Controller
{
    private function getChildActivityIds($parentId, $activityIds) {
        $children = \App\Models\Activity::where('parent_id', $parentId)->get();
        foreach ($children as $child) {
            $activityIds->push($child->id);
            $this->getChildActivityIds($child->id, $activityIds);
        }
        return $activityIds;
    }

    public function getOrganizations(Request $request, $buildingId): JsonResponse
    {
        $apiKey = $request->header('API-Key');
        if (!$apiKey || $apiKey !== config('app.api_key')) {
            return response()->json([
                'ошибка' => 'Не авторизован',
                'сообщение' => 'Неверный или отсутствующий API ключ'
            ], 401, [], JSON_UNESCAPED_UNICODE);
        }
        $building = Building::with(['organizations'])->find($buildingId);
        if (!$building) {
            return response()->json([
                'ошибка' => 'Не найдено',
                'сообщение' => 'Здание не найдено'
            ], 404, [], JSON_UNESCAPED_UNICODE);
        }
        $organizations = $building->organizations->map(function ($organization) {
            $activities = collect();
            if ($organization->activities) {
                $activities = \App\Models\Activity::whereIn('id', $organization->activities)->get();
            }
            return [
                'идентификатор' => $organization->id,
                'название' => $organization->name,
                'телефоны' => $organization->phones,
                'виды_деятельности' => $activities->map(function ($activity) {
                    return [
                        'название' => $activity->name,
                        'полный_путь' => $activity->full_path,
                    ];
                }),
                'здание' => [
                    'адрес' => $organization->building->address,
                    'координаты' => [
                        'широта' => $organization->building->latitude,
                        'долгота' => $organization->building->longitude,
                    ],
                ],
            ];
        });
        return response()->json([
            'здание' => [
                'адрес' => $building->address,
                'координаты' => [
                    'широта' => $building->latitude,
                    'долгота' => $building->longitude,
                ],
            ],
            'организации' => $organizations,
            'общее_количество' => $organizations->count(),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }
    public function getBuildings(Request $request): JsonResponse
    {
        $apiKey = $request->header('API-Key');
        if (!$apiKey || $apiKey !== config('app.api_key')) {
            return response()->json([
                'ошибка' => 'Не авторизован',
                'сообщение' => 'Неверный или отсутствующий API ключ'
            ], 401, [], JSON_UNESCAPED_UNICODE);
        }
        $buildings = Building::withCount('organizations')->get()->map(function ($building) {
            return [
                'идентификатор' => $building->id,
                'адрес' => $building->address,
                'координаты' => [
                    'широта' => $building->latitude,
                    'долгота' => $building->longitude,
                ],
                'количество_организаций' => $building->organizations_count,
            ];
        });
        return response()->json([
            'здания' => $buildings,
            'общее_количество' => $buildings->count(),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }
    public function getOrganizationsByActivity(Request $request, $activityId): JsonResponse
    {
        $apiKey = $request->header('API-Key');
        if (!$apiKey || $apiKey !== config('app.api_key')) {
            return response()->json([
                'ошибка' => 'Не авторизован',
                'сообщение' => 'Неверный или отсутствующий API ключ'
            ], 401, [], JSON_UNESCAPED_UNICODE);
        }
        $activity = \App\Models\Activity::find($activityId);
        if (!$activity) {
            return response()->json([
                'ошибка' => 'Не найдено',
                'сообщение' => 'Вид деятельности не найден'
            ], 404, [], JSON_UNESCAPED_UNICODE);
        }
        $activityIds = collect([(int)$activityId]);
        $allActivityIds = $this->getChildActivityIds((int)$activityId, $activityIds);
        $organizations = \App\Models\Organization::with(['building'])
            ->where(function ($query) use ($allActivityIds) {
                foreach ($allActivityIds as $id) {
                    $query->orWhereJsonContains('activities', $id);
                }
            })
            ->get();
        $organizations = $organizations->map(function ($organization) {
            $activities = collect();
            if ($organization->activities) {
                $activities = \App\Models\Activity::whereIn('id', $organization->activities)->get();
            } 
            return [
                'идентификатор' => $organization->id,
                'название' => $organization->name,
                'телефоны' => $organization->phones,
                'виды_деятельности' => $activities->map(function ($activity) {
                    return [
                        'название' => $activity->name,
                        'полный_путь' => $activity->full_path,
                    ];
                }),
                'здание' => [
                    'адрес' => $organization->building->address,
                    'координаты' => [
                        'широта' => $organization->building->latitude,
                        'долгота' => $organization->building->longitude,
                    ],
                ],
            ];
        });
        return response()->json([
            'вид_деятельности' => [
                'название' => $activity->name,
                'полный_путь' => $activity->full_path,
            ],
            'организации' => $organizations,
            'общее_количество' => $organizations->count(),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }
    public function getActivities(Request $request): JsonResponse
    {
        $apiKey = $request->header('API-Key');
        if (!$apiKey || $apiKey !== config('app.api_key')) {
            return response()->json([
                'ошибка' => 'Не авторизован',
                'сообщение' => 'Неверный или отсутствующий API ключ'
            ], 401, [], JSON_UNESCAPED_UNICODE);
        }
        $activities = \App\Models\Activity::orderBy('level')
            ->orderBy('sort_order')
            ->get()
            ->map(function ($activity) {
                return [
                    'идентификатор' => $activity->id,
                    'название' => $activity->name,
                    'полный_путь' => $activity->full_path,
                ];
            });
        return response()->json([
            'виды_деятельности' => $activities,
            'общее_количество' => $activities->count(),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }
    public function getOrganization(Request $request, $organizationId): JsonResponse
    {
        $apiKey = $request->header('API-Key');
        if (!$apiKey || $apiKey !== config('app.api_key')) {
            return response()->json([
                'ошибка' => 'Не авторизован',
                'сообщение' => 'Неверный или отсутствующий API ключ'
            ], 401, [], JSON_UNESCAPED_UNICODE);
        }
        $organization = \App\Models\Organization::with(['building'])->find($organizationId);
        if (!$organization) {
            return response()->json([
                'ошибка' => 'Не найдено',
                'сообщение' => 'Организация не найдена'
            ], 404, [], JSON_UNESCAPED_UNICODE);
        }
        $activities = collect();
        if ($organization->activities) {
            $activities = \App\Models\Activity::whereIn('id', $organization->activities)->get();
        }
        $organizationData = [
            'идентификатор' => $organization->id,
            'название' => $organization->name,
            'телефоны' => $organization->phones,
            'виды_деятельности' => $activities->map(function ($activity) {
                return [
                    'название' => $activity->name,
                    'полный_путь' => $activity->full_path,
                ];
            }),
            'здание' => [
                'идентификатор' => $organization->building->id,
                'адрес' => $organization->building->address,
                'координаты' => [
                    'широта' => $organization->building->latitude,
                    'долгота' => $organization->building->longitude,
                ],
            ],
        ];
        return response()->json($organizationData, 200, [], JSON_UNESCAPED_UNICODE);
    }
    public function searchOrganizationsByActivity(Request $request, $activityId): JsonResponse
    {
        $apiKey = $request->header('API-Key');
        if (!$apiKey || $apiKey !== config('app.api_key')) {
            return response()->json([
                'ошибка' => 'Не авторизован',
                'сообщение' => 'Неверный или отсутствующий API ключ'
            ], 401, [], JSON_UNESCAPED_UNICODE);
        }
        $activity = \App\Models\Activity::find($activityId);
        if (!$activity) {
            return response()->json([
                'ошибка' => 'Не найдено',
                'сообщение' => 'Вид деятельности не найден'
            ], 404, [], JSON_UNESCAPED_UNICODE);
        }
        $activityIds = collect([$activityId]);
        $allActivityIds = $this->getChildActivityIds($activityId, $activityIds);
        $organizations = \App\Models\Organization::with(['building'])
            ->where(function ($query) use ($allActivityIds) {
                foreach ($allActivityIds as $id) {
                    $query->orWhereJsonContains('activities', $id);
                }
            })
            ->get()
            ->map(function ($organization) {
                $activities = collect();
                if ($organization->activities) {
                    $activities = \App\Models\Activity::whereIn('id', $organization->activities)->get();
                }
                return [
                    'идентификатор' => $organization->id,
                    'название' => $organization->name,
                    'телефоны' => $organization->phones,
                    'виды_деятельности' => $activities->map(function ($activity) {
                        return [
                            'название' => $activity->name,
                            'полный_путь' => $activity->full_path,
                        ];
                    }),
                    'здание' => [
                        'адрес' => $organization->building->address,
                        'координаты' => [
                            'широта' => $organization->building->latitude,
                            'долгота' => $organization->building->longitude,
                        ],
                    ],
                ];
            });
        return response()->json([
            'искомый_вид_деятельности' => [
                'название' => $activity->name,
                'полный_путь' => $activity->full_path,
            ],
            'организации' => $organizations,
            'общее_количество' => $organizations->count(),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }
    public function searchOrganizationsByName(Request $request): JsonResponse
    {
        $apiKey = $request->header('API-Key');
        if (!$apiKey || $apiKey !== config('app.api_key')) {
            return response()->json([
                'ошибка' => 'Не авторизован',
                'сообщение' => 'Неверный или отсутствующий API ключ'
            ], 401, [], JSON_UNESCAPED_UNICODE);
        }
        $searchTerm = $request->query('q');
        if (!$searchTerm) {
            return response()->json([
                'ошибка' => 'Неверный запрос',
                'сообщение' => 'Требуется поисковый запрос. Используйте ?q=поисковый_запрос'
            ], 400, [], JSON_UNESCAPED_UNICODE);
        }
        $organizations = \App\Models\Organization::with(['building'])
            ->where('name', 'like', "%{$searchTerm}%")
            ->get()
            ->map(function ($organization) {
                $activities = collect();
                if ($organization->activities) {
                    $activities = \App\Models\Activity::whereIn('id', $organization->activities)->get();
                }
                return [
                    'идентификатор' => $organization->id,
                    'название' => $organization->name,
                    'телефоны' => $organization->phones,
                    'виды_деятельности' => $activities->map(function ($activity) {
                        return [
                            'название' => $activity->name,
                            'полный_путь' => $activity->full_path,
                        ];
                    }),
                    'здание' => [
                        'адрес' => $organization->building->address,
                        'координаты' => [
                            'широта' => $organization->building->latitude,
                            'долгота' => $organization->building->longitude,
                        ],
                    ],
                ];
            });
        return response()->json([
            'поисковый_запрос' => $searchTerm,
            'организации' => $organizations,
            'общее_количество' => $organizations->count(),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }
    public function searchByRadius(Request $request): JsonResponse
    {
        $apiKey = $request->header('API-Key');
        if (!$apiKey || $apiKey !== config('app.api_key')) {
            return response()->json([
                'ошибка' => 'Не авторизован',
                'сообщение' => 'Неверный или отсутствующий API ключ'
            ], 401, [], JSON_UNESCAPED_UNICODE);
        }
        $lat = (float) $request->query('lat');
        $lng = (float) $request->query('lng');
        $radiusKm = (float) ($request->query('radius') ?? 5);
        if (!$lat || !$lng) {
            return response()->json([
                'ошибка' => 'Неверный запрос',
                'сообщение' => 'Требуются параметры lat и lng'
            ], 400, [], JSON_UNESCAPED_UNICODE);
        }
        $earth = 6371; // километров
        $buildings = Building::query()
            ->select('*')
            ->selectRaw("($earth * acos(cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude)))) AS distance_km", [$lat, $lng, $lat])
            ->having('distance_km', '<=', $radiusKm)
            ->orderBy('distance_km')
            ->with(['organizations'])
            ->get();
        $result = $buildings->map(function ($building) {
            return [
                'идентификатор' => $building->id,
                'адрес' => $building->address,
                'координаты' => [
                    'широта' => (float) $building->latitude,
                    'долгота' => (float) $building->longitude,
                ],
                'организации' => $building->organizations->map(function ($organization) {
                    $activities = collect();
                    if ($organization->activities) {
                        $activities = \App\Models\Activity::whereIn('id', $organization->activities)->get();
                    }
                    return [
                        'идентификатор' => $organization->id,
                        'название' => $organization->name,
                        'телефоны' => $organization->phones,
                        'виды_деятельности' => $activities->map(function ($activity) {
                            return [
                                'название' => $activity->name,
                                'полный_путь' => $activity->full_path,
                            ];
                        }),
                    ];
                }),
                'количество_организаций' => $building->organizations->count(),
            ];
        });
        return response()->json([
            'центр_поиска' => [
                'широта' => $lat,
                'долгота' => $lng,
            ],
            'радиус_км' => $radiusKm,
            'здания' => $result,
            'общее_количество' => $result->count(),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }
}