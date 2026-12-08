<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BusinessStatus;
use App\Enums\CommercialOfferType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GrantSubscriptionRequest;
use App\Http\Requests\Admin\SaveBusinessRequest;
use App\Models\Business;
use App\Models\CommercialOffer;
use App\Models\District;
use App\Models\Service;
use App\Models\Trade;
use App\Models\User;
use App\Models\VehicleType;
use App\Services\Offers\BusinessEntitlements;
use App\Services\Offers\SubscriptionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Garages inscrits : état de l'adhésion, solde, octroi manuel d'offres (§3.3).
 */
class BusinessController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());

        $businesses = Business::query()
            ->with(['district:id,name', 'owner:id,phone', 'owner.wallet:id,user_id,balance_xof'])
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $match) => $match
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', '%'.preg_replace('/\D/', '', $search).'%'),
            ))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.businesses.index', [
            'businesses' => $businesses,
            'search' => $search,
            'grantableOffers' => CommercialOffer::query()
                ->whereIn('type', [CommercialOfferType::Membership, CommercialOfferType::ServiceBundle, CommercialOfferType::StaffBundle])
                ->orderBy('type')
                ->orderBy('position')
                ->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.businesses.form', [
            ...$this->references(),
            'business' => new Business,
            'trades' => Trade::active()->orderBy('name')->get(),
            'services' => Service::active()->with('trade:id,name')->orderBy('name')->get(),
            'owner' => User::query()->whereNull('team_business_id')->find($request->integer('owner')),
        ]);
    }

    public function store(SaveBusinessRequest $request, BusinessEntitlements $entitlements): RedirectResponse
    {
        $district = District::findOrFail($request->validated('district_id'));

        try {
            $business = DB::transaction(function () use ($request, $district, $entitlements): Business {
                $owner = User::query()->lockForUpdate()->findOrFail($request->validated('owner_user_id'));
                if ($owner->isTeamMember() || $owner->disabled_at !== null || $owner->business()->exists()) {
                    throw ValidationException::withMessages(['owner_user_id' => 'Choisissez un compte personnel actif sans garage.']);
                }

                $business = new Business($this->profile($request, $district));
                $business->trade_id = $request->validated('trade_id');
                $business->owner()->associate($owner);
                $business->slug = Business::uniqueSlug($business->name, $district);
                $business->status = $request->enum('status', BusinessStatus::class);
                $business->save();
                $business->vehicleTypes()->sync($request->validated('vehicle_type_ids'));
                $business->services()->createMany(
                    array_map(fn (int $id): array => ['service_id' => $id], $request->validated('service_ids')),
                );
                $entitlements->sync($business);

                return $business;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['owner_user_id' => 'Un garage vient d’être créé avec ce propriétaire ou ce nom. Vérifiez les informations et réessayez.']);
        }

        return redirect()->route('admin.businesses.edit', $business)->with('success', 'Garage créé.');
    }

    public function edit(Business $business): View
    {
        $business->load('owner.wallet', 'trade', 'vehicleTypes', 'openingHours', 'services', 'photos');

        return view('admin.businesses.form', [
            ...$this->references($business),
            'business' => $business,
            'services' => Service::query()->where('trade_id', $business->trade_id)->where(
                fn (Builder $query) => $query->active()->orWhereIn('id', $business->services->pluck('service_id')->all()),
            )->orderBy('name')->get(),
        ]);
    }

    public function update(SaveBusinessRequest $request, Business $business, BusinessEntitlements $entitlements): RedirectResponse
    {
        $district = District::findOrFail($request->validated('district_id'));
        DB::transaction(function () use ($request, $business, $district, $entitlements): void {
            $locked = Business::query()->lockForUpdate()->findOrFail($business->id);
            $locked->fill($this->profile($request, $district));
            $locked->status = $request->enum('status', BusinessStatus::class);
            $locked->save();

            $vehicleIds = $request->validated('vehicle_type_ids');
            $locked->vehicleTypes()->sync($vehicleIds);
            $locked->services()->whereNotNull('vehicle_type_id')->whereNotIn('vehicle_type_id', $vehicleIds)->delete();
            $entitlements->sync($locked);
        }, 3);

        return back()->with('success', 'Fiche mise à jour.');
    }

    public function destroy(Business $business): RedirectResponse
    {
        $business->forceFill(['status' => BusinessStatus::Suspended])->save();

        return back()->with('success', 'Garage retiré de l’annuaire.');
    }

    /** @return array<string, mixed> */
    private function profile(SaveBusinessRequest $request, District $district): array
    {
        return [
            ...$request->safe()->only(['name', 'description', 'latitude', 'longitude', 'landmark', 'is_mobile', 'is_24_7']),
            'phone' => $request->phoneNumber('phone'),
            'whatsapp_phone' => $request->phoneNumber('whatsapp_phone'),
            'district_id' => $district->id,
            'city_id' => $district->city_id,
            'service_radius_km' => $request->boolean('is_mobile') ? $request->validated('service_radius_km') : null,
        ];
    }

    /** @return array<string, mixed> */
    private function references(?Business $business = null): array
    {
        return [
            'districts' => District::query()->with('city:id,name')->where(
                fn (Builder $query) => $query->where(fn (Builder $active) => $active->active()
                    ->whereHas('city', fn (Builder $city) => $city->active()))
                    ->orWhere('id', $business?->district_id),
            )->orderBy('name')->get(),
            'vehicleTypes' => VehicleType::query()->where(
                fn (Builder $query) => $query->active()->orWhereIn('id', $business?->vehicleTypes->modelKeys() ?? []),
            )->orderBy('name')->get(),
        ];
    }

    /**
     * Offre accordée sans débit (offre de lancement, geste commercial).
     */
    public function grant(GrantSubscriptionRequest $request, Business $business, SubscriptionService $subscriptions): RedirectResponse
    {
        $offer = CommercialOffer::findOrFail($request->validated('offer_id'));
        $subscriptions->grant($business, $offer, Auth::guard('admin')->user());

        return back()->with('success', "« {$offer->name} » a été accordée à {$business->name}.");
    }
}
