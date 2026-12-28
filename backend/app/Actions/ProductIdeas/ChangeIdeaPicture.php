<?php

namespace App\Actions\ProductIdeas;

use App\Models\ProductIdea;
use App\Services\PictureStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class ChangeIdeaPicture
{
    public function __construct(private readonly PictureStore $pictures) {}

    /**
     * An idea has one picture. A new one takes the place of the old one.
     *
     * @param  UploadedFile|null  $file  Null takes the picture away
     *
     * @throws ValidationException
     */
    public function handle(int $ideaId, ?UploadedFile $file): void
    {
        ProductIdea::findOrFail($ideaId);
        $path = $file === null ? null : $this->pictures->save($file->getPathname(), 'ideas')
            ?? throw ValidationException::withMessages(['image' => __('shop.picture_unreadable')]);

        try {
            $oldPath = DB::transaction(function () use ($ideaId, $path): ?string {
                $idea = ProductIdea::query()->lockForUpdate()->findOrFail($ideaId);
                $oldPath = $idea->image_path;
                $idea->forceFill(['image_path' => $path])->save();

                return $oldPath;
            });
        } catch (Throwable $error) {
            if ($path !== null) {
                $this->pictures->delete($path);
            }

            throw $error;
        }

        if ($oldPath !== null) {
            $this->pictures->delete($oldPath);
        }
    }
}
