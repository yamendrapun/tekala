<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\ProductIdeas\ChangeIdeaPicture;
use App\Actions\ProductIdeas\ListProductIdeas;
use App\Actions\ProductIdeas\UpdateProductIdea;
use App\Enums\IdeaStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveProductIdeaRequest;
use App\Http\Requests\Admin\UploadPictureRequest;
use App\Http\Requests\ProductIdeas\ListProductIdeasRequest;
use App\Http\Resources\Admin\AdminProductIdeaResource;
use App\Http\Resources\PaginatedCollection;
use App\Models\ProductIdea;
use App\Services\PictureStore;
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
    public function destroy(int $id, PictureStore $pictures): Response
    {
        $idea = ProductIdea::findOrFail($id);
        $idea->delete();

        if ($idea->image_path !== null) {
            $pictures->delete($idea->image_path);
        }

        return response()->noContent();
    }

    public function savePicture(UploadPictureRequest $request, int $id, ChangeIdeaPicture $changePicture): AdminProductIdeaResource
    {
        $changePicture->handle($id, $request->file('image'));

        return $this->show($id);
    }

    public function deletePicture(int $id, ChangeIdeaPicture $changePicture): Response
    {
        $changePicture->handle($id, null);

        return response()->noContent();
    }
}
