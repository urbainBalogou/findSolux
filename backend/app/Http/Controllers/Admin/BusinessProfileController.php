<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Business\UpdateBusinessServicesRequest;
use App\Http\Requests\Business\UpdateOpeningHoursRequest;
use App\Models\Business;
use App\Services\Offers\BusinessEntitlements;
use App\Services\Photos\PhotoStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BusinessProfileController extends Controller
{
    public function hours(UpdateOpeningHoursRequest $request, Business $business): RedirectResponse
    {
        DB::transaction(function () use ($request, $business): void {
            $locked = Business::query()->lockForUpdate()->findOrFail($business->id);
            $locked->openingHours()->delete();
            $locked->openingHours()->createMany(array_map(fn (array $range): array => [
                'day_of_week' => $range['day'],
                'opens_at' => $range['opens_at'],
                'closes_at' => $range['closes_at'],
            ], $request->validated('opening_hours')));
        }, 3);

        return back()->with('success', 'Horaires mis à jour.');
    }

    public function services(UpdateBusinessServicesRequest $request, Business $business, BusinessEntitlements $entitlements): RedirectResponse
    {
        DB::transaction(function () use ($request, $business, $entitlements): void {
            $locked = Business::query()->lockForUpdate()->findOrFail($business->id);
            $services = $request->validated('services');
            $vehicleTypes = $locked->vehicleTypes()->pluck('vehicle_types.id')->all();
            foreach ($services as $index => $service) {
                if (isset($service['vehicle_type_id']) && ! in_array((int) $service['vehicle_type_id'], $vehicleTypes, true)) {
                    throw ValidationException::withMessages(["services.{$index}.vehicle_type_id" => 'Ce véhicule ne figure plus dans la fiche.']);
                }
            }
            $locked->services()->delete();
            $locked->services()->createMany($services);
            $entitlements->sync($locked);
        }, 3);

        return back()->with('success', 'Services mis à jour.');
    }

    public function storePhoto(Request $request, Business $business, PhotoStorage $photos): RedirectResponse
    {
        $request->validate([
            'photo' => ['required', 'file', 'mimes:jpeg,png,webp', 'max:'.config('findsolux.photos.max_upload_kb')],
        ]);
        $photos->attach($business, $request->file('photo'));

        return back()->with('success', 'Photo ajoutée.');
    }

    public function primaryPhoto(Business $business, int $photo, PhotoStorage $photos): RedirectResponse
    {
        $photos->makePrimary($business, $photo);

        return back()->with('success', 'Photo principale mise à jour.');
    }

    public function destroyPhoto(Business $business, int $photo, PhotoStorage $photos): RedirectResponse
    {
        $photos->remove($business, $photo);

        return back()->with('success', 'Photo supprimée.');
    }
}
