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
        foreach (range(1, 4) as $n) {
            $this->actingAs($admin)->post('/admin/entries', ['entry_date' => '2026-12-2' . $n, 'client_id' => $client->id, 'vendor_id' => $vendor->id,
                'account' => "Extra $n", 'card_number' => '4111 1111 1111 1111', 'dollars' => '3', 'sell_rate' => '100', 'usdt_rate' => '1.01', 'status' => 'done']);
        }
        $this->actingAs($admin)->post("/admin/users/{$client->id}/bills", ['entry_ids' => [Entry::first()->id]]);
        $this->post("/admin/users/{$client->id}/payments", ['paid_on' => '2026-12-23', 'amount' => '200', 'method' => 'Cash']);
        $this->post("/admin/users/{$client->id}/bills", ['entry_ids' => [Entry::latest('id')->first()->id]]);
        fwrite(STDERR, "\nPAGESTART bill " . base64_encode(gzencode($this->get('/b/' . \App\Models\ClientBill::latest('id')->first()->token)->assertOk()->getContent())) . " PAGEEND\n");
        fwrite(STDERR, "\nPAGESTART ledger " . base64_encode(gzencode($this->actingAs($admin)->get("/admin/users/{$client->id}")->assertOk()->getContent())) . " PAGEEND\n");
        fwrite(STDERR, "\nPAGESTART portal " . base64_encode(gzencode($this->actingAs($client)->get('/portal')->assertOk()->getContent())) . " PAGEEND\n");
        fwrite(STDERR, "\nPAGESTART mail " . base64_encode(gzencode(\App\Support\MailSamples::make('client-account')->render())) . " PAGEEND\n");
        fwrite(STDERR, "\nPAGESTART supplier " . base64_encode(gzencode($this->actingAs($vendor)->get('/portal/bills')->assertOk()->getContent())) . " PAGEEND\n");
        fwrite(STDERR, "\nPAGESTART ledger2 " . base64_encode(gzencode($this->actingAs($admin)->get("/admin/users/{$vendor->id}")->assertOk()->getContent())) . " PAGEEND\n");
        $this->actingAs($admin);
        foreach (['site_whatsapp' => '8801700000000', 'site_phone' => '01700-000000', 'site_email' => 'hello@example.com', 'site_stat1_number' => '200+'] as $k => $v) { \App\Support\Setting::put($k, $v); }
        \App\Support\Site::saveClients(array_map(fn ($n) => ['id' => $n, 'name' => $n, 'file' => null, 'url' => null], ['HT Shop', 'Demo Mart', 'Demo IT', 'Demo Lifestyle', 'Demo Gadgets', 'Demo Store', 'Demo Agency']));
        fwrite(STDERR, "\nPAGESTART home " . base64_encode(gzencode($this->get('/')->assertOk()->getContent())) . " PAGEEND\n");
        $html = $this->get("/admin/users/{$client->id}/pay")->assertOk()->getContent();
        fwrite(STDERR, "\nPAGESTART pay " . base64_encode(gzencode($html)) . " PAGEEND\n");
    }
}
