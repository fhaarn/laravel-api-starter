<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Courier;
use Illuminate\Http\Request;
use App\Http\Resources\CourierResource;
use PhpParser\Node\Expr\BinaryOp\Equal;

class CourierController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $sort = $request->query('sort', 'name');
        $perPage = max(1, min((int) $request->query('per_page', 10), 100));


        $direction = str_starts_with($sort, '-') ?  'desc' : 'asc';
        $column = ltrim($sort, '-');
        $courier_columns = ['created_at', 'name'];

        if (! in_array($column, $courier_columns, true)) {
            $column = "name";
            $direction = "asc";
        }

        $query = Courier::query();

        if ($request->query('level')) {
            $levels = explode(',', $request->query('level'));
            $query->whereIn('level', $levels);
        }

        if ($request->query('search')) {
            $words = explode(' ', $request->query('search'));

            foreach ($words as $word) {
                $query->where('name', 'like', "%$word%");
            }
        }

        $query->orderBy($column, $direction);
        $couriers = $query->paginate($perPage);

        return response()->json([
            'meta' => [
                'current_page' => $couriers->currentPage(),
                'last_page'    => $couriers->lastPage(),
                'per_page'     => $couriers->perPage(),
                'total'        => $couriers->total(),
            ],
            'data' => CourierResource::collection($couriers->items()),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'  => 'required|string|max:255',
            'email' => 'required|email|unique:couriers,email',
            'phone' => 'required|string|max:20|unique:couriers,phone',
            'level' => 'required|integer|max:5|min:1',
        ]);

        $courier = Courier::create($validated);

        return response()->json(new CourierResource($courier), 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $courier = Courier::findOrFail($id);

        return response()->json(new CourierResource($courier));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $courier = Courier::findOrFail($id);

        $validated = $request->validate([
            'name'  => 'required|string|max:255',
            'email' => 'required|email|unique:couriers,email,' . $courier->id,
            'phone' => 'required|string|max:20|unique:couriers,phone,' . $courier->id,
            'level' => 'required|integer|max:5|min:1',
        ]);

        $courier->update($validated);

        return response()->json(new CourierResource($courier));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $courier = Courier::findOrFail($id);

        $courier->delete();

        return response()->json([
            'message' => 'Courier deleted',
        ]);
    }
}
