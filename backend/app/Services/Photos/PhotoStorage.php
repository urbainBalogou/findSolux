<?php

namespace App\Services\Photos;

use App\Models\Business;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\Exceptions\DriverException;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * Photos légères pour les réseaux lents : redimensionnées, converties en WebP,
 * avec une vignette pour les listes. Les métadonnées EXIF (dont la position
 * GPS de la prise de vue) sont supprimées.
 */
class PhotoStorage
{
    public function attach(Business $business, UploadedFile $file): void
    {
        $max = config('findsolux.photos.max_per_business');
        $stored = null;

        try {
            DB::transaction(function () use ($business, $file, $max, &$stored): void {
                $locked = Business::query()->lockForUpdate()->findOrFail($business->id);
                if ($locked->photos()->count() >= $max) {
                    throw ValidationException::withMessages([
                        'photo' => "Vous avez atteint le maximum de {$max} photos. Supprimez-en une pour en ajouter une autre.",
                    ]);
                }

                $stored = $this->store($file, "businesses/{$locked->id}");
                $locked->photos()->create([
                    ...$stored,
                    'position' => ($locked->photos()->max('position') ?? -1) + 1,
                ]);
            });
        } catch (Throwable $exception) {
            if ($stored !== null) {
                $this->delete($stored['path'], $stored['thumbnail_path']);
            }
            throw $exception;
        }
    }

    public function makePrimary(Business $business, int $photoId): void
    {
        DB::transaction(function () use ($business, $photoId): void {
            $locked = Business::query()->lockForUpdate()->findOrFail($business->id);
            $primary = $locked->photos()->findOrFail($photoId);
            $ordered = $locked->photos()->whereKeyNot($photoId)->get()->prepend($primary);
            foreach ($ordered as $position => $photo) {
                $photo->update(['position' => $position]);
            }
        });
    }

    public function remove(Business $business, int $photoId): void
    {
        DB::transaction(function () use ($business, $photoId): void {
            $locked = Business::query()->lockForUpdate()->findOrFail($business->id);
            $photo = $locked->photos()->findOrFail($photoId);
            $photo->delete();
            $locked->photos()->get()->each(fn ($remaining, $position) => $remaining->update(['position' => $position]));

            DB::afterCommit(fn () => $this->delete($photo->path, $photo->thumbnail_path));
        });
    }

    /**
     * @return array{path: string, thumbnail_path: string, width: int, height: int, size_bytes: int}
     *
     * @throws ValidationException si le fichier n'est pas une image lisible
     */
    public function store(UploadedFile $file, string $directory): array
    {
        $config = config('findsolux.photos');
        // L'orientation EXIF est appliquée si l'extension PHP « exif » est active.
        $manager = new ImageManager(Driver::class, autoOrientation: true, strip: true);

        try {
            $image = $manager->decodePath($file->getRealPath());
        } catch (DriverException) {
            throw ValidationException::withMessages(['photo' => 'Cette image est illisible. Essayez une autre photo.']);
        }

        $image->scaleDown($config['max_dimension'], $config['max_dimension']);
        $photo = (string) $image->encode(new WebpEncoder($config['webp_quality']));
        $width = $image->width();
        $height = $image->height();

        $image->scaleDown($config['thumbnail_dimension'], $config['thumbnail_dimension']);
        $thumbnail = (string) $image->encode(new WebpEncoder($config['webp_quality']));

        $name = Str::uuid()->toString();
        $path = "{$directory}/{$name}.webp";
        $thumbnailPath = "{$directory}/{$name}-thumb.webp";

        try {
            if (! $this->disk()->put($path, $photo) || ! $this->disk()->put($thumbnailPath, $thumbnail)) {
                throw ValidationException::withMessages(['photo' => 'La photo n’a pas pu être enregistrée.']);
            }
        } catch (Throwable $exception) {
            $this->delete($path, $thumbnailPath);
            throw $exception;
        }

        return [
            'path' => $path,
            'thumbnail_path' => $thumbnailPath,
            'width' => $width,
            'height' => $height,
            'size_bytes' => strlen($photo),
        ];
    }

    public function delete(string ...$paths): void
    {
        $this->disk()->delete($paths);
    }

    private function disk(): Filesystem
    {
        return Storage::disk(config('findsolux.photos.disk'));
    }
}
