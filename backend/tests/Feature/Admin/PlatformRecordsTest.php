<?php

namespace Tests\Feature\Admin;

use App\Enums\BusinessStatus;
use App\Enums\WalletEntryType;
use App\Models\Admin;
use App\Models\Business;
use App\Models\District;
use App\Models\Service;
use App\Models\User;
use App\Models\VehicleType;
use App\Models\Wallet;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PlatformRecordsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_designated_admin_can_access_management_routes(): void
    {
        $this->get(route('admin.users.index'))->assertRedirect(route('admin.login'));
        $admin = Admin::factory()->create();
        config(['auth.management_email' => null]);
        $this->actingAs($admin, 'admin')->get(route('admin.users.index'))->assertForbidden();
        config(['auth.management_email' => 'autre@example.com']);
        $this->get(route('admin.wallets.index'))->assertForbidden();
        $this->post(route('admin.businesses.store'))->assertForbidden();
        $this->get(route('admin.businesses.index'))->assertOk()->assertDontSee('Ajouter un garage');

        config(['auth.management_email' => strtoupper($admin->email)]);
        $this->get(route('admin.users.index'))->assertOk()->assertSee('Ajouter un utilisateur');
        $this->get(route('admin.wallets.index'))->assertOk()->assertSee('Portefeuilles');
    }

    public function test_the_designated_admin_can_prepare_update_and_reactivate_an_account(): void
    {
        $this->signInAsManager();
        $this->get(route('admin.users.create'))->assertOk();
        $this->post(route('admin.users.store'), [
            'name' => 'Kossi Préparé',
            'email' => 'KOSSI.EXEMPLE@GMAIL.COM',
            'phone' => '90 12 34 56',
        ])->assertRedirect();

        $user = User::query()->sole();
        $this->assertSame('kossi.exemple@gmail.com', $user->invited_google_email);
        $this->assertSame('+22890123456', $user->phone);
        $this->get(route('admin.users.edit', $user))->assertOk()->assertSee('Créer un portefeuille');
        $this->put(route('admin.users.update', $user), ['name' => 'Nouveau nom', 'phone' => null])->assertRedirect();
        $this->assertSame('Nouveau nom', $user->refresh()->name);

        $user->createToken('Téléphone');
        $user->deviceTokens()->create(['token' => 'jeton-push', 'platform' => 'android']);
        $this->delete(route('admin.users.destroy', $user))->assertRedirect();
        $this->assertNotNull($user->refresh()->disabled_at);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseCount('device_tokens', 0);
        $this->patch(route('admin.users.restore', $user))->assertRedirect();
        $this->assertNull($user->refresh()->disabled_at);
    }

    public function test_a_garage_can_be_created_updated_and_removed_from_the_directory(): void
    {
        $this->signInAsManager();
        $this->seed(ReferenceDataSeeder::class);
        $owner = User::factory()->create();
        $district = District::active()->firstOrFail();
        $vehicle = VehicleType::active()->firstOrFail();
        $service = Service::active()->firstOrFail();
        $profile = [
            'owner_user_id' => $owner->id,
            'trade_id' => $service->trade_id,
            'service_ids' => [$service->id],
            'name' => 'Garage du marché',
            'district_id' => $district->id,
            'phone' => '90 12 34 56',
            'latitude' => 6.1725,
            'longitude' => 1.2314,
            'vehicle_type_ids' => [$vehicle->id],
            'is_mobile' => true,
            'service_radius_km' => 10,
            'is_24_7' => false,
            'status' => 'published',
        ];

        $this->get(route('admin.businesses.create', ['owner' => $owner->id]))->assertOk()->assertSee($owner->name);
        $this->post(route('admin.businesses.store'), $profile)->assertRedirect();
        $business = Business::query()->sole();
        $slug = $business->slug;
        $this->assertSame($owner->id, $business->owner_user_id);
        $this->assertSame($district->city_id, $business->city_id);
        $this->assertSame($service->id, $business->services()->sole()->service_id);
        $this->get(route('admin.businesses.edit', $business))->assertOk()->assertSee('Services et tarifs');
        $this->put(route('admin.businesses.update', $business), array_replace($profile, ['name' => 'Garage rénové', 'is_mobile' => false]))->assertRedirect();
        $this->assertSame($slug, $business->refresh()->slug);
        $this->assertNull($business->service_radius_km);

        $this->delete(route('admin.businesses.destroy', $business))->assertRedirect();
        $this->assertSame(BusinessStatus::Suspended, $business->refresh()->status);
        $this->assertSame($service->id, $business->services()->sole()->service_id);
    }

    public function test_the_garage_profile_accepts_services_hours_and_photos_for_that_garage(): void
    {
        $this->signInAsManager();
        $this->seed(ReferenceDataSeeder::class);
        Storage::fake('public');
        $business = Business::factory()->create();
        $service = Service::active()->where('trade_id', $business->trade_id)->firstOrFail();
        $otherGarage = Business::factory()->create();
        $otherPhoto = $otherGarage->photos()->create([
            'path' => 'other.webp', 'thumbnail_path' => 'other-thumb.webp',
            'width' => 20, 'height' => 20, 'size_bytes' => 100, 'position' => 0,
        ]);

        $this->put(route('admin.businesses.services', $business), [
            'services' => [['service_id' => $service->id, 'price_min' => 1000, 'price_max' => 2000]],
        ])->assertRedirect();
        $this->assertDatabaseHas('business_services', ['business_id' => $business->id, 'price_min' => 1000]);
        $this->put(route('admin.businesses.hours', $business), [
            'opening_hours' => [['day' => 2, 'opens_at' => '08:00', 'closes_at' => '16:00']],
        ])->assertRedirect();
        $this->assertSame(2, $business->openingHours()->sole()->day_of_week);
        $this->delete(route('admin.businesses.photos.destroy', [$business, $otherPhoto->id]))->assertNotFound();
        $this->assertModelExists($otherPhoto);

        $this->post(route('admin.businesses.photos.store', $business), [
            'photo' => UploadedFile::fake()->image('atelier.jpg', 80, 40),
        ])->assertRedirect();
        $photo = $business->photos()->sole();
        Storage::disk('public')->assertExists([$photo->path, $photo->thumbnail_path]);
        $this->post(route('admin.businesses.photos.store', $business), [
            'photo' => UploadedFile::fake()->image('entree.jpg', 80, 40),
        ])->assertRedirect();
        $entrance = $business->photos()->whereKeyNot($photo->id)->sole();
        $this->patch(route('admin.businesses.photos.primary', [$business, $entrance->id]))->assertRedirect();
        $this->assertSame($entrance->id, $business->photos()->firstOrFail()->id);
        $this->delete(route('admin.businesses.photos.destroy', [$business, $photo->id]))->assertRedirect();
        $this->assertModelMissing($photo);
        Storage::disk('public')->assertMissing([$photo->path, $photo->thumbnail_path]);
    }

    public function test_an_adjustment_records_the_difference_and_the_admin_and_cannot_be_applied_twice(): void
    {
        $admin = $this->signInAsManager();
        $user = User::factory()->create();
        $this->post(route('admin.wallets.store'), ['user_id' => $user->id])->assertRedirect();
        $wallet = $user->wallet()->sole();
        $data = [
            'expected_balance_xof' => 0, 'balance_xof' => 3500,
            'reason' => 'Correction manuelle', 'adjustment_id' => Str::uuid()->toString(),
        ];
        $endpoint = route('admin.wallets.adjust', $wallet);

        $this->post($endpoint, $data)->assertRedirect(route('admin.wallets.edit', $wallet));
        $this->post($endpoint, $data)->assertRedirect();
        $this->post($endpoint, array_replace($data, ['adjustment_id' => Str::uuid()->toString()]))
            ->assertSessionHasErrors('balance_xof');
        $entry = $wallet->entries()->sole();
        $this->assertSame($admin->id, $entry->adjusted_by_admin_id);
        $this->assertSame(WalletEntryType::Adjustment, $entry->type);
        $this->assertSame(3500, $entry->amount_xof);
        $this->assertSame(3500, $wallet->refresh()->balance_xof);
        $this->post($endpoint, [
            'expected_balance_xof' => 3500, 'balance_xof' => 0,
            'reason' => 'Annulation de la correction', 'adjustment_id' => Str::uuid()->toString(),
        ])->assertRedirect();
        $this->assertDatabaseHas('wallet_entries', [
            'wallet_id' => $wallet->id, 'amount_xof' => 3500, 'direction' => 'debit', 'balance_after_xof' => 0,
        ]);
        $this->get(route('admin.wallets.edit', $wallet))->assertOk()->assertSee('Correction manuelle');
        $this->put(route('admin.wallets.update', $wallet), ['admin_note' => 'Vérifié sur relevé'])->assertRedirect();
        $this->assertSame('Vérifié sur relevé', $wallet->refresh()->admin_note);
        $this->delete(route('admin.wallets.destroy', $wallet))->assertSessionHasErrors('wallet');
        $this->assertModelExists($entry);
    }

    public function test_an_unused_empty_wallet_can_be_deleted(): void
    {
        $this->signInAsManager();
        $wallet = Wallet::factory()->create(['balance_xof' => 0]);

        $this->delete(route('admin.wallets.destroy', $wallet))->assertRedirect(route('admin.wallets.index'));
        $this->assertModelMissing($wallet);
        $this->assertModelExists($wallet->user);
    }

    private function signInAsManager(): Admin
    {
        $admin = Admin::factory()->create();
        config(['auth.management_email' => $admin->email]);
        $this->actingAs($admin, 'admin');

        return $admin;
    }
}
