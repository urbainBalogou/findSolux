<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MyBusinessResource;
use App\Models\Business;
use App\Services\Photos\PhotoStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MyBusinessPhotoController extends Controller
{
    public function __construct(private readonly PhotoStorage $photos) {}

    public function store(Request $request): JsonResponse
    {
        $business = $request->user()->business;
        $request->validate([
            'photo' => ['required', 'file', 'mimes:jpeg,png,webp', 'max:'.config('findsolux.photos.max_upload_kb')],
        ]);

        $this->photos->attach($business, $request->file('photo'));

        return (new MyBusinessResource($business->load(MyBusinessResource::RELATIONS)))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Nouvel ordre d'affichage : la première photo est la photo principale.
     */
    public function reorder(Request $request): MyBusinessResource
    {
        $business = $request->user()->business;
        $photoIds = $business->photos()->pluck('id')->all();

        $data = $request->validate([
            'photo_ids' => ['required', 'array', 'size:'.count($photoIds)],
            'photo_ids.*' => ['integer', 'distinct', Rule::in($photoIds)],
        ], [
            'photo_ids.size' => 'La liste doit contenir toutes vos photos.',
        ]);

        DB::transaction(function () use ($data, $business) {
            $locked = Business::query()->lockForUpdate()->findOrFail($business->id);
            $ids = array_map('intval', $data['photo_ids']);
            $currentIds = $locked->photos()->pluck('id')->all();
            if (count($ids) !== count($currentIds) || array_diff($ids, $currentIds) !== []) {
                throw ValidationException::withMessages(['photo_ids' => 'La liste doit contenir toutes vos photos.']);
            }
            foreach (array_values($ids) as $position => $id) {
                $locked->photos()->whereKey($id)->update(['position' => $position]);
            }
        });

        return new MyBusinessResource($business->load(MyBusinessResource::RELATIONS));
    }

    public function destroy(Request $request, int $photo): MyBusinessResource
    {
        $business = $request->user()->business;
        $this->photos->remove($business, $photo);

        return new MyBusinessResource($business->load(MyBusinessResource::RELATIONS));
    }
}
