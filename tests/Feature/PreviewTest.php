<?php

namespace Tests\Feature;

use App\Support\MailSamples;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_print_emails(): void
    {
        foreach (array_keys(MailSamples::KINDS) as $kind) {
            fwrite(STDERR, "\nMAILSTART $kind " . base64_encode(MailSamples::make($kind)->render()) . " MAILEND\n");
        }
        $this->assertTrue(true);
    }
}
