<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_print_pages(): void
    {
        $vendor = User::create(['name' => 'Demo Supplier', 'email' => 'supplier@example.com', 'password' => 'preview-only-1', 'role' => 'vendor', 'must_change_password' => false]);
        foreach (['home' => '/portal', 'funds' => '/portal/funds', 'bills' => '/portal/bills'] as $name => $url) {
            $html = $this->actingAs($vendor)->get($url)->assertOk()->getContent();
            fwrite(STDERR, "\nPAGESTART $name " . base64_encode($html) . " PAGEEND\n");
        }
    }
}
