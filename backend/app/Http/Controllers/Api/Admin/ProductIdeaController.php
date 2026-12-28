<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\ProductIdeas\ListProductIdeas;
use App\Actions\ProductIdeas\UpdateProductIdea;
use App\Enums\IdeaStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveProductIdeaRequest;
use App\Http\Requests\ProductIdeas\ListProductIdeasRequest;
use App\Http\Resources\Admin\AdminProductIdeaResource;
use App\Http\Resources\PaginatedCollection;
use App\Models\ProductIdea;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ProductIdeaController extends Controller
{
    public function index(ListProductIdeasRequest $request, ListProductIdeas $listIdeas): PaginatedCollection
    {
        $ideas = $listIdeas->handle($request->validated(), $request->perPage(), IdeaStatus::cases());

        return new PaginatedCollection($ideas, AdminProductIdeaResource::class);
    }

    public function show(int $id): AdminProductIdeaResource
    {
        return new AdminProductIdeaResource(ProductIdea::withVotes()->findOrFail($id));
    }

    public function store(SaveProductIdeaRequest $request): JsonResponse
    {
        $idea = ProductIdea::create($request->validated());

        return $this->show($idea->id)->response()->setStatusCode(201);
    }

    public function update(SaveProductIdeaRequest $request, int $id, UpdateProductIdea $updateIdea): AdminProductIdeaResource
    {
        $updateIdea->handle($id, $request->validated());

        return $this->show($id);
    }

    /** Its votes are deleted too. */
    public function destroy(int $id): Response
    {
        ProductIdea::findOrFail($id)->delete();

        return response()->noContent();
    }
}
