<?php

namespace Tests\Feature;

use App\Models\Entry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_print_pages(): void
    {
        $make = fn (string $role) => User::create(['name' => "Demo $role", 'email' => "$role@example.com", 'password' => 'preview-only-1', 'role' => $role, 'must_change_password' => false]);
        [$admin, $client, $vendor] = [$make('admin'), $make('client'), $make('vendor')];
        foreach (['A' => '5', 'B' => '8'] as $ref => $dollars) {
            $this->actingAs($admin)->post('/admin/entries', ['entry_date' => '2026-12-22', 'client_id' => $client->id, 'vendor_id' => $vendor->id,
                'account' => "Shop $ref", 'card_number' => '4111 1111 1111 1111', 'dollars' => $dollars, 'sell_rate' => '100', 'status' => 'done']);
        }
        $this->actingAs($admin)->post("/admin/users/{$client->id}/bills", ['entry_ids' => [Entry::first()->id]]);
        $this->post("/admin/users/{$client->id}/payments", ['paid_on' => '2026-12-23', 'amount' => '200', 'method' => 'Cash']);
        $this->post("/admin/users/{$client->id}/bills", ['entry_ids' => [Entry::latest('id')->first()->id]]);
        fwrite(STDERR, "\nPAGESTART bill " . base64_encode($this->get('/b/' . \App\Models\ClientBill::latest('id')->first()->token)->assertOk()->getContent()) . " PAGEEND\n");
        fwrite(STDERR, "\nPAGESTART ledger " . base64_encode($this->actingAs($admin)->get("/admin/users/{$client->id}")->assertOk()->getContent()) . " PAGEEND\n");
        fwrite(STDERR, "\nPAGESTART portal " . base64_encode($this->actingAs($client)->get('/portal')->assertOk()->getContent()) . " PAGEEND\n");
        $this->actingAs($admin);
        $html = $this->get("/admin/users/{$client->id}/pay")->assertOk()->getContent();
        fwrite(STDERR, "\nPAGESTART pay " . base64_encode($html) . " PAGEEND\n");
    }
}
