<?php

namespace Tests\Feature;

use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_latest_payment_is_shown_within_the_inclusive_date_range(): void
    {
        $client = Client::create(['name' => 'Jane', 'surname' => 'Doe']);
        $client->payments()->create(['amount' => 100])->forceFill(['created_at' => '2025-01-01 09:00:00'])->save();
        $client->payments()->create(['amount' => 250])->forceFill(['created_at' => '2025-01-02 18:30:00'])->save();
        $client->payments()->create(['amount' => 300])->forceFill(['created_at' => '2025-01-03 10:00:00'])->save();

        $this->get('/2025-01-01/2025-01-02')
            ->assertOk()
            ->assertSee('250')
            ->assertDontSee('300');
        $this->get('/')->assertOk()->assertSee('300');
    }

    public function test_invalid_or_reversed_date_ranges_are_rejected(): void
    {
        $this->from('/')->post('/submit', ['from_date' => '2025-01-02', 'to_date' => '2025-01-01'])
            ->assertRedirect('/')
            ->assertSessionHasErrors('to_date');
        $this->get('/invalid/2025-01-01')->assertNotFound();
    }
}
