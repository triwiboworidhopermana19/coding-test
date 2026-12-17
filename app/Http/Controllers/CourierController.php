<?php

namespace App\Http\Controllers;

use App\Http\Requests\Couriers\IndexCourierRequest;
use App\Http\Requests\Couriers\StoreCourierRequest;
use App\Http\Requests\Couriers\UpdateCourierRequest;
use App\Models\Courier;
use Illuminate\Http\JsonResponse;

class CourierController extends Controller
{
    /**
     * Display a listing of the resource.
     * 
     * @param  IndexCourierRequest  $request
     * @return JsonResponse
     */
    public function index(IndexCourierRequest $request): JsonResponse
    {
        $filters = $request->validated();

        $query = Courier::query();

        if (! empty($filters['search'])) {
            $keywords = preg_split(
                '/\s+/u',
                trim($filters['search']),
                -1,
                PREG_SPLIT_NO_EMPTY
            );

            foreach ($keywords as $keyword) {
                $query->where('name', 'like', "%{$keyword}%");
            }
        }

        if (isset($filters['level'])) {
            $query->whereIn('level', $filters['level']);
        }

        $couriers = $query
            ->orderBy(
                $filters['sort'] ?? 'name',
                $filters['direction'] ?? 'asc'
            )
            ->orderBy('id')
            ->paginate((int) ($filters['per_page'] ?? 15))
            ->withQueryString();

        return response()->json($couriers);
    }

    /**
     * Store a newly created resource in storage.
     * 
     * @param  StoreCourierRequest  $request
     * @return JsonResponse
     */
    public function store(StoreCourierRequest $request): JsonResponse
    {
        $courier = Courier::create($request->validated());

        return response()->json($courier, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Courier $courier)
    {
        return response()->json($courier);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCourierRequest $request, Courier $courier)
    {
        $courier->update($request->validated());

        return response()->json($courier->refresh());
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Courier $courier)
    {
        $courier->delete();

        return response()->noContent();
    }
}
