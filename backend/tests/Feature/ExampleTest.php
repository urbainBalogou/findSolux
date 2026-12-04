<?php

namespace Tests\Feature;

use App\Enums\CommercialOfferType;
use App\Models\CommercialOffer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_homepage_lists_active_offers_in_catalog_order(): void
    {
        CommercialOffer::factory()->create([
            'type' => CommercialOfferType::ServiceBundle,
            'name' => 'Pack découverte',
            'quantity' => 7,
            'price_xof' => 12_000,
        ]);
        CommercialOffer::factory()->create([
            'name' => 'Adhésion permanente',
            'duration_value' => null,
            'duration_unit' => null,
            'is_unlimited' => true,
            'position' => 2,
        ]);
        CommercialOffer::factory()->create();
        CommercialOffer::factory()->create([
            'name' => 'Offre interne',
            'is_active' => false,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(['Adhésion mensuelle', 'Adhésion permanente', 'Pack découverte'])
            ->assertSeeText("12\u{202F}000 FCFA")
            ->assertSeeText('Sans limite')
            ->assertSeeInOrder(['<dt>Quantité</dt>', '<dd>7</dd>'], false)
            ->assertDontSeeText('Offre interne');
    }

    public function test_the_homepage_shows_a_message_when_no_offer_is_available(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSeeText('Aucune offre disponible pour le moment.');
    }
}
