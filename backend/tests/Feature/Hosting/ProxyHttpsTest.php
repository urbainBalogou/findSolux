<?php

namespace Tests\Feature\Hosting;

use App\Models\Business;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Hébergement derrière un proxy qui reçoit le HTTPS (Railway) : les liens
 * générés doivent garder le schéma vu par le client.
 */
class ProxyHttpsTest extends TestCase
{
    use RefreshDatabase;

    public function test_links_are_https_when_the_proxy_received_https(): void
    {
        $this->seed(ReferenceDataSeeder::class);
        $business = Business::factory()->create();

        $this->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'mecadispo.up.railway.app',
            'X-Forwarded-Port' => '443',
        ])
            ->getJson("/api/v1/businesses/{$business->slug}")
            ->assertOk()
            ->assertJsonPath('data.share_url', "https://mecadispo.up.railway.app/garages/{$business->slug}");
    }
}
