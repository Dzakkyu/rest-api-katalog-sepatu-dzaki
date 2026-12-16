<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreShoeRequest;
use App\Http\Requests\Api\UpdateShoeRequest;
use App\Http\Resources\ShoeResource;
use App\Models\Shoe;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ShoeController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return ShoeResource::collection(Shoe::query()->orderBy('id')->get());
    }

    public function store(StoreShoeRequest $request): ShoeResource
    {
        return new ShoeResource(Shoe::create($request->validated()));
    }

    public function show(Shoe $shoe): ShoeResource
    {
        return new ShoeResource($shoe);
    }

    public function update(UpdateShoeRequest $request, Shoe $shoe): ShoeResource
    {
        $shoe->update($request->validated());

        return new ShoeResource($shoe->refresh());
    }

    public function destroy(Shoe $shoe): Response
    {
        $shoe->delete();

        return response()->noContent();
    }
}
