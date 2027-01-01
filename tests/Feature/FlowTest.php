<?php

namespace Tests\Feature;

use App\Mail\BillInvoice;
use App\Support\WebPush;
use Illuminate\Support\Facades\Http;
use App\Mail\AccountDetails;
use App\Mail\TopupNotice;
use App\Support\Site;
use App\Models\ClientBill;
use App\Models\BankAccount;
use App\Models\Entry;
use App\Models\FundRequest;
use App\Models\PaymentProof;
use App\Models\User;
use App\Support\Billing;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FlowTest extends TestCase
{
    use RefreshDatabase;

    private const CARD = '4111111111111111';

    private function user(string $role, array $extra = []): User
    {
        static $n = 0;
        $n++;

        return User::create($extra + [
            'name' => ucfirst($role) . " $n", 'email' => "$role$n@example.com",
            'password' => 'secret-pass-1', 'role' => $role, 'must_change_password' => false,
        ]);
    }

    public function test_one_box_takes_the_ad_account_name_or_id(): void
    {
        [$admin, $client, $vendor] = [$this->user('admin'), $this->user('client'), $this->user('vendor')];
        $blank = ['ad_account_name' => '', 'ad_account_id' => ''];

        $new = $this->sale($admin, $client, $vendor, ['account' => 'Ht bazar 000'] + $blank);
        $this->assertSame(['Ht bazar 000', 'Ht bazar 000', ''], [$new->ad_account_name, $new->ad_account_id, $new->extraId()]);

        $known = $this->sale($admin, $client, $vendor, ['bm_name' => 'My BM']);
        $again = $this->sale($admin, $client, $vendor, ['account' => '1000001'] + $blank);
        $this->assertSame(['Demo Account', '1000001', 'My BM'], [$again->ad_account_name, $again->ad_account_id, $again->bm_name]);

        $picked = $this->sale($admin, $client, $vendor, ['account' => "1000001 · Demo Account · {$client->name}"] + $blank);
        $this->assertSame($known->ad_account_id, $picked->ad_account_id);
        $this->get("/admin/entries?edit={$new->id}")->assertOk()->assertSee('name="account"', false);
    }

    public function test_a_supplier_card_fee_is_added_to_the_supplier_bill_only(): void
    {
        [$admin, $client, $vendor] = [$this->user('admin'), $this->user('client'), $this->user('vendor')];
        $numbers = ['dollars' => '500', 'usdt_rate' => '1.03', 'usdt_bdt' => '120', 'sell_rate' => '130'];

        $plain = $this->sale($admin, $client, $vendor, $numbers + ['fee_percent' => '3']);
        $this->assertSame([51500, null], [$plain->buyUsdt(), $plain->fee_rate]);

        $charged = $this->sale($admin, $client, $vendor, $numbers + ['has_fee' => '1', 'fee_percent' => '3']);
        $this->assertSame([51500, 1545, 53045], [$charged->fundUsdt(), $charged->feeUsdt(), $charged->buyUsdt()]);
        $this->assertSame(6500000, $charged->sellTotal());
        $this->assertSame('3% = $15.00 (15.45 USDT)', $charged->feeText());
        $this->assertSame(51500 + 53045, $vendor->fresh()->totals()['billed']);

        $this->actingAs($vendor)->get('/portal')->assertOk();
        $this->get('/portal/funds')->assertOk()->assertSee('Total fund')->assertSee('3% = $15.00 (15.45 USDT)')->assertSee('530.45 USDT');

        // 243 dollars at 0.89 with a 3% fee: the rate applies to the fee as well.
        $small = $this->sale($admin, $client, $vendor, ['dollars' => '243', 'usdt_rate' => '0.89', 'has_fee' => '1', 'fee_percent' => '3'] + $numbers);
        $this->assertSame([21627, 649, 22276], [$small->fundUsdt(), $small->feeUsdt(), $small->buyUsdt()]);
    }

    public function test_a_bill_link_carries_the_previous_due_forward(): void
    {
        [$admin, $client, $vendor] = [$this->user('admin'), $this->user('client'), $this->user('vendor')];
        $rate = ['dollars' => '100', 'sell_rate' => '100'];
        $first = $this->sale($admin, $client, $vendor, $rate + ['entry_date' => '2026-12-01']);

        $this->actingAs($admin)->post("/admin/users/{$client->id}/bills")->assertSessionHasNoErrors();
        $one = ClientBill::latest('id')->first();
        $this->actingAs($admin)->post("/admin/users/{$client->id}/payments", ['paid_on' => '2026-12-02', 'amount' => '4000', 'method' => 'Cash']);
        $this->assertSame([1000000, 400000, 600000], array_values(array_intersect_key($one->summary(), ['total' => 1, 'paid' => 1, 'due' => 1])));

        $second = $this->sale($admin, $client, $vendor, $rate + ['entry_date' => '2026-12-05']);
        $this->actingAs($admin)->post("/admin/users/{$client->id}/bills", ['entry_ids' => [$second->id]]);
        $two = ClientBill::latest('id')->first();
        $sum = $two->summary();
        $this->assertSame([1600000, 0, 1600000], [$sum['total'], $sum['paid'], $sum['due']]);
        $this->assertSame($first->id, $sum['previous'][0]['entry']->id);

        auth()->logout();
        $this->get("/b/{$two->token}")->assertOk()->assertSee('Previous due')->assertSee('16,000.00')->assertDontSee('4111111111111111');
        $this->actingAs($admin)->get("/admin/users/{$client->id}")->assertOk()->assertSee($two->number());
    }

    public function test_a_supplier_bill_link_is_in_usdt_and_hides_the_customer(): void
    {
        [$admin, $client, $vendor] = [$this->user('admin'), $this->user('client'), $this->user('vendor')];
        $client->update(['name' => 'Hidden Client']);
        $rate = ['dollars' => '500', 'usdt_rate' => '0.9', 'sell_rate' => '130', 'has_fee' => '1', 'fee_percent' => '3'];
        $first = $this->sale($admin, $client, $vendor, $rate);

        $this->actingAs($admin)->get("/admin/users/{$vendor->id}")->assertOk()->assertSee('Make bill link')->assertSee('463.50 USDT');
        $this->post("/admin/users/{$vendor->id}/bills", ['entry_ids' => [$first->id]])->assertSessionHasNoErrors();
        $bill = ClientBill::latest('id')->first();
        $this->post("/admin/users/{$vendor->id}/payments", ['paid_on' => '2026-12-23', 'amount' => '100', 'method' => 'Binance', 'entry_ids' => [$first->id]])->assertSessionHasNoErrors();
        $sum = $bill->summary();
        $this->assertSame([46350, 10000, 36350], [$sum['total'], $sum['paid'], $sum['due']]);

        auth()->logout();
        $this->get("/b/{$bill->token}")->assertOk()->assertSee('363.50 USDT')->assertSee('1111')
            ->assertDontSee('4111111111111111')->assertDontSee('4111 1111 1111 1111')->assertDontSee('Hidden Client')->assertDontSee('৳')->assertDontSee('Demo Account');

        foreach (['', '/bills', '/funds', '/payments'] as $page) {
            $this->actingAs($vendor)->get("/portal$page")->assertOk()->assertDontSee('Hidden Client')->assertDontSee('Demo Account');
        }
        $this->get('/portal/bills')->assertSee('Unpaid bills')->assertSee('Invoices')->assertSee('363.50 USDT')->assertSee($bill->number());
    }

    public function test_payment_in_pays_the_oldest_due_on_its_own(): void
    {
        [$admin, $client, $vendor] = [$this->user('admin'), $this->user('client'), $this->user('vendor')];
        $rate = ['dollars' => '8', 'sell_rate' => '100'];
        $old = $this->sale($admin, $client, $vendor, $rate + ['entry_date' => '2026-11-01']);
        $new = $this->sale($admin, $client, $vendor, $rate + ['entry_date' => '2026-12-01']);

        $this->get("/admin/users/{$client->id}/pay")->assertOk()->assertSee('Payment In')->assertSee($old->reference);
        $this->get("/admin/users/{$vendor->id}/pay")->assertOk()->assertSee('Payment Send');
        $this->post("/admin/users/{$client->id}/payments", ['pick' => '1', 'paid_on' => '2026-12-23', 'method' => 'Cash', 'amount' => '1000'])->assertSessionHasNoErrors();

        $bills = Billing::bills($client)->keyBy(fn ($b) => $b['entry']->id);
        $this->assertSame([0, 60000], [$bills[$old->id]['due'], $bills[$new->id]['due']]);
        $this->assertSame([[20000, '2026-12-23']], array_map(fn ($p) => [$p['amount'], $p['date']->format('Y-m-d')], $bills[$new->id]['history']));

        // One bill for both, the paid one included; asking again gives the same bill.
        $this->post("/admin/users/{$client->id}/bills", ['entry_ids' => [$old->id, $new->id]])->assertSessionHasNoErrors();
        $this->post("/admin/users/{$client->id}/bills", ['entry_ids' => [$new->id, $old->id]])->assertSessionHasNoErrors();
        $this->assertSame(1, ClientBill::count());
        $sum = ClientBill::first()->summary();
        $this->assertSame([160000, 100000, 60000], [$sum['total'], $sum['paid'], $sum['due']]);
        $this->get('/b/' . ClientBill::first()->token)->assertOk()->assertSee('2 invoice(s)')->assertSee('Total dollars')->assertSee('$16.00')->assertSee($old->reference)->assertSee('25% paid')->assertSee('on 23 Dec 2026');
        $this->get("/admin/users/{$client->id}")->assertOk()->assertSee('This bill is already made')->assertSee('data-billed="1"', false);
    }

    public function test_web_push_encryption_matches_the_standard(): void
    {
        // The worked example in RFC 8291, appendix A.
        $d = WebPush::unb64('yfWPiYE-n46HLnH0KqZOF1fJJU3MYrct3AELtAQ-oRw');
        $mine = WebPush::unb64('BP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A8');
        $der = "\x30\x77\x02\x01\x01\x04\x20" . $d . "\xa0\x0a\x06\x08" . hex2bin('2a8648ce3d030107') . "\xa1\x44\x03\x42\x00" . $mine;
        $pem = "-----BEGIN EC PRIVATE KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END EC PRIVATE KEY-----\n";

        $body = WebPush::encrypt('When I grow up, I want to be a watermelon',
            WebPush::unb64('BCVxsr7N_eNgVRqvHtD0zTZsEc6-VV-JvLexhqUzORcxaOzi6-AYWXvTBHm4bjyPjs7Vd8pZGH6SRpkNtoIAiw4'),
            WebPush::unb64('BTBZMqHH6r4Tts7J_aSIgg'), [$pem, $mine], WebPush::unb64('DGv6ra1nlYgDCS1FRnbzlw'));

        $this->assertSame('DGv6ra1nlYgDCS1FRnbzlwAAEABBBP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A_yl95bQpu6cVPTpK4Mqgkf1CXztLVBSt2Ks3oZwbuwXPXLWyouBWLVWGNWQexSgSxsj_Qulcy4a-fN', WebPush::b64($body));
    }

    public function test_phones_are_notified_and_the_bill_is_mailed(): void
    {
        Mail::fake();
        Http::fake(['*' => Http::response('', 201)]);
        [$admin, $client, $vendor] = [$this->user('admin'), $this->user('client'), $this->user('vendor')];
        [, $point] = WebPush::newKeys();
        foreach ([$client, $vendor] as $i => $user) {
            $this->actingAs($user)->postJson('/push/subscribe', ['endpoint' => "https://fcm.googleapis.com/fcm/send/phone$i",
                'keys' => ['p256dh' => WebPush::b64($point), 'auth' => WebPush::b64(random_bytes(16))]])->assertOk();
        }
        $this->actingAs($client)->postJson('/push/subscribe', ['endpoint' => 'https://example.com/x',
            'keys' => ['p256dh' => WebPush::b64($point), 'auth' => WebPush::b64(random_bytes(16))]])->assertStatus(422);
        $this->get('/portal')->assertOk()->assertSee('Turn on notifications');

        $entry = $this->sale($admin, $client, $vendor);
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request->hasHeader('Content-Encoding', 'aes128gcm') && str_starts_with($request->header('Authorization')[0], 'vapid t='));

        $this->post("/admin/users/{$client->id}/bills", ['entry_ids' => [$entry->id]])->assertSessionHasNoErrors();
        Mail::assertSent(BillInvoice::class, fn ($mail) => $mail->hasTo($client->email));
        Http::assertSentCount(3);
        $this->assertStringContainsString('Your invoice BL-', (new BillInvoice(ClientBill::first()))->render());

        $this->post("/admin/users/{$client->id}/payments", ['paid_on' => '2026-12-23', 'method' => 'Cash', 'amount' => '100'])->assertSessionHasNoErrors();
        Http::assertSentCount(4);
        $this->assertSame(7 * 1440, config('session.lifetime'));
    }

    public function test_owner_edits_the_website_and_its_client_list(): void
    {
        config(['app.brand_dir' => 'brand-test']);
        $admin = $this->user('admin');
        $this->user('client', ['name' => 'Private Customer']);
        $this->get('/')->assertOk()->assertSee('Fund your ad accounts')->assertDontSee('Private Customer')->assertDontSee('Our clients');

        $this->actingAs($this->user('client'))->get('/admin/website')->assertForbidden();
        $this->actingAs($admin)->get('/admin/website')->assertOk();
        $this->post('/admin/website', ['site_title' => 'New headline', 'site_whatsapp' => '8801700000000', 'site_about' => "<script>x</script>"])->assertSessionHasNoErrors();
        $this->post('/admin/website', ['site_facebook' => 'javascript:alert(1)'])->assertSessionHasErrors('site_facebook');
        $this->post('/admin/website/clients', ['name' => 'Shown Shop'])->assertSessionHasNoErrors();
        $this->post('/admin/website/clients', ['logos' => [UploadedFile::fake()->image('Alpha.png', 100, 40), UploadedFile::fake()->image('Beta.png', 100, 40)]])->assertSessionHasNoErrors();
        $this->assertSame(['Shown Shop', 'Alpha', 'Beta'], array_column(Site::clients(), 'name'));

        $this->get('/')->assertOk()->assertSee('New headline')->assertSee('Shown Shop')->assertDontSee('<script>x', false);
        foreach (Site::clients() as $client) {
            $this->delete("/admin/website/clients/{$client['id']}")->assertSessionHasNoErrors();
        }
        $this->assertSame([], Site::clients());
        $this->assertSame([], glob(Site::logoDir() . '/*'));
    }

    public function test_a_signed_in_admin_browses_the_website_as_a_visitor(): void
    {
        $admin = $this->user('admin');
        $client = $this->user('client', ['password' => 'secret-pass-1', 'must_change_password' => false]);

        $this->actingAs($admin)->get('/')->assertOk()->assertSee('Log in')->assertDontSee('My account');
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/admin/login')->assertRedirect('/home');
        $this->post('/login', ['email' => $client->email, 'password' => 'secret-pass-1'])->assertRedirect();
        $this->assertAuthenticatedAs($client);
        $this->get('/login')->assertRedirect('/home');
        $this->get('/')->assertSee('My account');
    }

    public function test_bill_buttons_work_when_the_database_returns_numbers_as_text(): void
    {
        Mail::fake();
        [$admin, $client, $vendor] = [$this->user('admin'), $this->user('client'), $this->user('vendor')];
        $entry = $this->sale($admin, $client, $vendor);
        $this->post("/admin/users/{$client->id}/bills", ['entry_ids' => [$entry->id]])->assertSessionHasNoErrors();
        $bill = ClientBill::first();

        $this->post("/admin/users/{$client->id}/bills/{$bill->id}/mail")->assertRedirect();
        $this->delete("/admin/users/{$client->id}/bills/{$bill->id}")->assertRedirect();
        $this->assertSame(0, ClientBill::count());
    }

    public function test_previous_due_is_folded_on_the_bill(): void
    {
        Mail::fake();
        [$admin, $client, $vendor] = [$this->user('admin'), $this->user('client'), $this->user('vendor')];
        $old = $this->sale($admin, $client, $vendor, ['entry_date' => '2026-11-01']);
        $this->post("/admin/users/{$client->id}/bills", ['entry_ids' => [$old->id]])->assertSessionHasNoErrors();
        $new = $this->sale($admin, $client, $vendor, ['entry_date' => '2026-12-01']);
        $this->post("/admin/users/{$client->id}/bills", ['entry_ids' => [$new->id]])->assertSessionHasNoErrors();
        $bill = ClientBill::latest('id')->first();

        $this->get('/b/' . $bill->token)->assertOk()
            ->assertSee('<details class="prev"', false)->assertSee('See details')->assertSee($old->reference)->assertSee($new->reference);
        $html = (new BillInvoice($bill))->render();
        $this->assertStringContainsString('1 earlier invoice(s)', $html);
        $this->assertStringNotContainsString($old->reference, $html);
    }

    public function test_the_typed_transaction_id_is_the_number_on_the_bill(): void
    {
        [$admin, $client, $vendor] = [$this->user('admin'), $this->user('client'), $this->user('vendor')];
        $typed = $this->sale($admin, $client, $vendor, ['txn_id' => 'META-778899']);
        $plain = $this->sale($admin, $client, $vendor);
        $this->assertSame(['META-778899', $plain->reference], [$typed->number(), $plain->number()]);
        $this->actingAs($admin)->post("/admin/users/{$client->id}/bills", ['entry_ids' => [$typed->id, $plain->id]])->assertSessionHasNoErrors();
        $this->get('/b/' . ClientBill::latest('id')->first()->token)->assertOk()
            ->assertSee('META-778899')->assertSee($plain->reference)->assertDontSee($typed->reference)
            ->assertSee('Card •••• ' . $typed->card_last4)->assertDontSee('4111111111111111');
    }

    public function test_average_rates_stay_out_of_the_pages_outside_treasury(): void
    {
        [$admin, $client, $vendor] = [$this->user('admin'), $this->user('client'), $this->user('vendor')];
        $this->sale($admin, $client, $vendor);
        foreach (['/admin', '/admin/entries'] as $page) {
            $this->actingAs($admin)->get($page)->assertOk()->assertDontSee('Average');
        }
    }

    public function test_the_owner_finds_the_client_list_from_profile_and_settings(): void
    {
        $this->actingAs($this->user('admin'));
        $this->get('/profile')->assertOk()->assertSee('Website clients')->assertSee(route('admin.website') . '#clients', false);
        $this->get('/admin/settings')->assertOk()->assertSee('Website clients &amp; logos', false);
        $this->get('/admin/website')->assertOk()->assertSee('Add client')->assertDontSee('Their website');
    }

    public function test_a_client_logo_may_be_avif_but_not_svg(): void
    {
        config(['app.brand_dir' => 'brand-test']);
        $this->actingAs($this->user('admin'));
        $avif = UploadedFile::fake()->createWithContent('Gamma.avif', "\0\0\0\x1cftypavif\0\0\0\0avifmif1miaf");
        $this->post('/admin/website/clients', ['name' => 'Gamma', 'logos' => [$avif]])->assertSessionHasNoErrors();
        $client = Site::clients()[0];
        $this->assertStringEndsWith('.avif', $client['file']);

        $svg = UploadedFile::fake()->createWithContent('Bad.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>x</script></svg>');
        $this->post('/admin/website/clients', ['name' => 'Bad', 'logos' => [$svg]])->assertSessionHasErrors('logos.0');
        $this->delete("/admin/website/clients/{$client['id']}")->assertSessionHasNoErrors();
        $this->assertSame([], Site::clients());
    }

    public function test_front_page_lists_the_services(): void
    {
        $this->get('/')->assertOk()->assertSee('International website payment')->assertDontSee('Minimum $500')->assertSee('Live chat')->assertSee('Meta ad account funding')
            ->assertDontSee('01624125810')->assertDontSee('Fund request');
    }

    public function test_a_website_visitor_can_chat_with_the_team(): void
    {
        $this->postJson('/live-chat', ['body' => ''])->assertStatus(422);
        $this->postJson('/live-chat', ['body' => 'What is the rate?'])->assertOk();
        $this->postJson('/live-chat', ['body' => 'For Meta'])->assertOk();
        $chat = \App\Models\VisitorChat::sole();
        $this->getJson('/live-chat')->assertOk()->assertJsonCount(3, 'messages')->assertJsonPath('messages.0.mine', true)
            ->assertJsonPath('messages.1.mine', false);
        $this->assertStringContainsString('01624125810', \App\Models\VisitorMessage::where('from_team', true)->sole()->body);

        $admin = $this->user('admin');
        $this->actingAs($admin)->get('/admin/chat')->assertOk()->assertSee('Visitor #')->assertSee('Website visitor');
        $this->getJson('/admin/chat/unread')->assertJsonPath('unread', 2);
        $this->get("/admin/chat?visitor={$chat->id}")->assertOk()->assertSee("Visitor #{$chat->id}");
        $this->postJson("/admin/chat/visitors/{$chat->id}/messages", ['body' => '125 taka'])->assertOk();
        $this->getJson("/admin/chat/visitors/{$chat->id}/messages")->assertJsonCount(4, 'messages');
        $this->getJson('/admin/chat/unread')->assertJsonPath('unread', 0);

        $this->actingAs($this->user('client'))->getJson("/admin/chat/visitors/{$chat->id}/messages")->assertForbidden();
        // Another browser sees nothing of this conversation.
        auth()->logout();
        $this->flushSession();
        $this->getJson('/live-chat')->assertJsonCount(0, 'messages');
        $this->actingAs($admin)->delete("/admin/chat/visitors/{$chat->id}")->assertRedirect();
        $this->assertSame(0, \App\Models\VisitorMessage::count());
    }

    public function test_only_an_allowed_supplier_sets_their_own_rate(): void
    {
        [$admin, $client, $vendor, $other] = [$this->user('admin'), $this->user('client'), $this->user('vendor'), $this->user('vendor')];
        $entry = $this->sale($admin, $client, $vendor, ['usdt_rate' => '', 'usdt_bdt' => '']);

        $this->actingAs($vendor)->get('/portal')->assertOk()->assertDontSee('Set your USDT rate');
        $this->patch("/portal/rate/{$entry->id}", ['usdt_rate' => '1.05'])->assertForbidden();
        $this->post("/admin/users/{$vendor->id}/rate-access")->assertForbidden();

        $this->actingAs($admin)->post("/admin/users/{$vendor->id}/rate-access")->assertSessionHasNoErrors();
        $this->assertTrue($vendor->fresh()->can_rate);
        $this->get("/admin/users/{$vendor->id}")->assertOk()->assertSee('Remove permission');

        $this->actingAs($other->fresh())->patch("/portal/rate/{$entry->id}", ['usdt_rate' => '9'])->assertForbidden();
        $other->forceFill(['can_rate' => true])->save();
        $this->actingAs($other)->patch("/portal/rate/{$entry->id}", ['usdt_rate' => '9'])->assertNotFound();

        $this->actingAs($vendor->fresh())->get('/portal')->assertOk()->assertSee('Set your USDT rate');
        $this->get('/portal/bills')->assertOk()->assertSee('Set your USDT rate')->assertDontSee($client->name);
        $this->patch("/portal/rate/{$entry->id}", ['usdt_rate' => '0'])->assertSessionHasErrors('usdt_rate');
        $this->patch("/portal/rate/{$entry->id}", ['usdt_rate' => '1.05'])->assertSessionHasNoErrors();
        $this->assertSame(89250, $entry->fresh()->buyUsdt());
        $this->assertNotNull($entry->fresh()->supplier_rate_at);
        // Once saved, it is not the supplier's to change.
        $this->patch("/portal/rate/{$entry->id}", ['usdt_rate' => '2'])->assertNotFound();
        $this->assertSame(89250, $entry->fresh()->buyUsdt());
    }

    private function sale(User $admin, User $client, User $vendor, array $extra = []): Entry
    {
        $this->actingAs($admin)->post('/admin/entries', $extra + [
            'entry_date' => '2026-12-22', 'client_id' => $client->id, 'vendor_id' => $vendor->id,
            'ad_account_name' => 'Demo Account', 'ad_account_id' => '1000001', 'card_number' => '4111 1111 1111 1111',
            'dollars' => '850', 'usdt_rate' => '1.04', 'usdt_bdt' => '114', 'sell_rate' => '125', 'status' => 'done',
        ])->assertSessionHasNoErrors();

        return Entry::latest('id')->first();
    }

    public function test_new_client_is_mailed_and_must_change_password(): void
    {
        Mail::fake();
        $this->actingAs($this->user('admin'))
            ->post('/admin/clients', ['name' => 'New Client', 'email' => 'new@example.com']);
        Mail::assertSent(AccountDetails::class);

        $client = User::where('email', 'new@example.com')->first();
        $this->actingAs($client)->get('/portal')->assertRedirect('/password');
    }

    public function test_client_sees_only_last_four_and_selling_side(): void
    {
        $client = $this->user('client');
        $entry = $this->sale($this->user('admin'), $client, $this->user('vendor', ['name' => 'Secret Supplier']));

        $this->assertStringNotContainsString(self::CARD, DB::table('entries')->value('card_number'));
        $this->actingAs($client)->get('/portal/funds')->assertOk()
            ->assertSee('•••• 1111')->assertSee('৳106,250.00')
            ->assertDontSee(self::CARD)->assertDontSee('4111 1111 1111 1111')
            ->assertDontSee('USDT')->assertDontSee('Secret Supplier');
        $this->assertArrayNotHasKey('card_number', $entry->toArray());
    }

    public function test_vendor_sees_own_full_card_and_due(): void
    {
        $admin = $this->user('admin');
        $vendor = $this->user('vendor');
        $other = $this->user('vendor');
        $this->sale($admin, $this->user('client', ['name' => 'Hidden Client']), $vendor);

        $this->actingAs($admin)->post("/admin/users/{$vendor->id}/payments",
            ['paid_on' => '2026-12-22', 'amount' => '210', 'method' => 'Binance']);

        $this->actingAs($vendor)->get('/portal')->assertOk()
            ->assertSee('4111 1111 1111 1111')->assertSee('884.00 USDT')->assertSee('674.00 USDT')
            ->assertDontSee('125.00')->assertDontSee('Hidden Client');
        $this->actingAs($vendor)->get('/portal/funds')->assertOk()->assertSee('4111 1111 1111 1111')
            ->assertDontSee('125.00')->assertDontSee('Hidden Client');
        $this->actingAs($vendor)->get('/portal/payments')->assertOk()->assertSee('210.00 USDT')->assertDontSee('Hidden Client');
        $this->actingAs($vendor)->get('/portal/bills')->assertOk()->assertDontSee('Hidden Client');
        $this->actingAs($other)->get('/portal')->assertDontSee('4111 1111 1111 1111');
    }

    public function test_buying_rate_can_be_added_later(): void
    {
        $admin = $this->user('admin');
        $vendor = $this->user('vendor');
        $entry = $this->sale($admin, $this->user('client'), $vendor, ['usdt_rate' => '', 'usdt_bdt' => '']);
        $this->assertSame(1, $vendor->totals()['unrated']);
        $this->assertSame(0, $vendor->totals()['due']);

        $this->actingAs($admin)->patch("/admin/entries/{$entry->id}/rate", ['usdt_rate' => '1.04', 'usdt_bdt' => '114']);
        $this->assertSame(88400, $vendor->totals()['due']);
    }

    public function test_portal_users_cannot_open_admin_pages(): void
    {
        foreach (['client', 'vendor'] as $role) {
            $this->actingAs($this->user($role))->get('/admin/entries')->assertForbidden();
        }
    }

    public function test_admin_pages_render(): void
    {
        $admin = $this->user('admin');
        $client = $this->user('client');
        $this->sale($admin, $client, $this->user('vendor'), ['entry_date' => today()->toDateString()]);

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('$850.00')->assertSee('৳106,250.00');
        $entry = Entry::latest('id')->first();
        $card = Entry::cardKey(self::CARD);
        foreach (['/admin/entries', '/admin/entries?add=1', "/admin/entries?add=1&usecard=$card", '/admin/entries?vendor=1',
            "/admin/entries?open={$entry->id}", "/admin/entries?edit={$entry->id}", "/admin/entries?card=$card",
            '/admin/entries?tab=norate&period=last&q=1111&bm=x', '/admin/entries/report', "/admin/entries/{$entry->id}/pdf",
            '/admin/clients', '/admin/vendors', '/admin/payments', '/admin/payments?role=vendor', "/admin/users/{$client->id}"] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_vendor_can_be_added_without_an_email(): void
    {
        Mail::fake();
        $this->actingAs($this->user('admin'))->postJson('/admin/vendors', ['name' => 'Cash Vendor'])
            ->assertOk()->assertJsonPath('name', 'Cash Vendor');
        $this->assertFalse(User::where('name', 'Cash Vendor')->first()->hasLogin());
        Mail::assertNothingSent();
    }

    public function test_dashboard_shows_no_profit(): void
    {
        $this->actingAs($this->user('admin'))->get('/admin')->assertOk()->assertDontSee('Profit on dollars')->assertDontSee('Final result');
    }

    public function test_client_and_vendor_get_separate_mails(): void
    {
        Mail::fake();
        $client = $this->user('client', ['name' => 'Hidden Client']);
        $vendor = $this->user('vendor', ['name' => 'Secret Supplier']);
        $this->sale($this->user('admin'), $client, $vendor);

        Mail::assertSent(TopupNotice::class, 2);
        Mail::assertSent(TopupNotice::class, function (TopupNotice $mail) use ($client) {
            if (! $mail->hasTo($client->email)) {
                return false;
            }
            $html = $mail->render();

            return str_contains($html, '125.00') && str_contains($html, '1000001')
                && ! str_contains($html, 'USDT') && ! str_contains($html, 'Secret Supplier') && ! str_contains($html, '1111');
        });
        Mail::assertSent(TopupNotice::class, function (TopupNotice $mail) use ($vendor) {
            if (! $mail->hasTo($vendor->email)) {
                return false;
            }
            $html = $mail->render();

            return str_contains($html, '1111') && str_contains($html, '884.00 USDT') && ! str_contains($html, self::CARD)
                && ! str_contains($html, '125.00') && ! str_contains($html, '৳') && ! str_contains($html, 'Hidden Client');
        });
    }

    public function test_one_payment_comes_off_the_total_of_all_ad_accounts(): void
    {
        $admin = $this->user('admin');
        $client = $this->user('client');
        $vendor = $this->user('vendor');
        foreach (['2000001', '2000002', '2000003'] as $account) {
            $this->sale($admin, $client, $vendor, ['ad_account_id' => $account, 'dollars' => '100']);
        }
        $this->actingAs($admin)->post("/admin/users/{$client->id}/payments",
            ['paid_on' => '2026-12-22', 'amount' => '20000', 'method' => 'bKash']);

        $this->assertSame(1750000, $client->totals()['due']);
        $this->actingAs($client)->get('/portal/funds')->assertSee('2000003');
        $this->actingAs($client)->get('/portal')->assertSee('৳17,500.00');
    }

    public function test_each_login_page_only_lets_in_its_own_role(): void
    {
        $pages = ['admin' => '/admin/login', 'client' => '/login', 'vendor' => '/supplier/login'];
        foreach (array_keys($pages) as $role) {
            $user = $this->user($role);
            foreach ($pages as $pageRole => $url) {
                $this->get($url)->assertOk()->assertSee('Sign in');
                $this->post($url, ['email' => $user->email, 'password' => 'secret-pass-1']);
                if ($pageRole === $role) {
                    $this->assertAuthenticatedAs($user);
                    $this->post('/logout')->assertRedirect($url);
                }
                $this->assertGuest();
            }
        }
        $this->get('/admin/entries')->assertRedirect('/admin/login');
        $this->get('/portal')->assertRedirect('/login');
    }

    public function test_forgotten_password_link_goes_only_to_the_right_page(): void
    {
        Notification::fake();
        $vendor = $this->user('vendor');
        $this->post('/admin/forgot-password', ['email' => $vendor->email]);
        Notification::assertNothingSent();
        $this->post('/supplier/forgot-password', ['email' => $vendor->email]);
        Notification::assertSentTo($vendor, ResetPassword::class, function (ResetPassword $note) use ($vendor) {
            $this->get("/reset-password/{$note->token}?email={$vendor->email}")->assertOk();
            $this->post('/reset-password', [
                'token' => $note->token, 'email' => $vendor->email,
                'password' => 'another-pass-2', 'password_confirmation' => 'another-pass-2',
            ])->assertRedirect('/supplier/login');

            return true;
        });
    }

    public function test_live_chat_stays_between_one_person_and_the_admin(): void
    {
        $admin = $this->user('admin');
        $client = $this->user('client');
        $other = $this->user('client');

        $this->actingAs($client)->postJson('/chat/messages', ['body' => 'When is my fund?'])->assertOk();
        $this->actingAs($admin)->getJson('/admin/chat/unread')->assertJson(['unread' => 1]);
        $this->actingAs($admin)->get("/admin/chat?user={$client->id}")->assertOk()->assertSee($client->name);
        $this->actingAs($admin)->getJson("/admin/chat/{$client->id}/messages")->assertJsonPath('messages.0.body', 'When is my fund?');
        $this->actingAs($admin)->getJson('/admin/chat/unread')->assertJson(['unread' => 0]);
        $this->actingAs($admin)->postJson("/admin/chat/{$client->id}/messages", ['body' => 'Today'])->assertOk();

        $this->actingAs($client)->getJson('/chat/messages')->assertJsonPath('unread', 1)->assertJsonCount(2, 'messages');
        $this->actingAs($other)->getJson('/chat/messages')->assertJsonCount(0, 'messages');
        $this->actingAs($client)->getJson("/admin/chat/{$other->id}/messages")->assertForbidden();
    }

    public function test_portal_shows_due_bill_and_what_the_supplier_will_receive(): void
    {
        $client = $this->user('client');
        $vendor = $this->user('vendor');
        $this->sale($this->user('admin'), $client, $vendor);

        $this->actingAs($client)->get('/portal')->assertSee('Your due bill')->assertSee('৳106,250.00')->assertSee('Live chat');
        $this->actingAs($vendor)->get('/portal')->assertSee('You will receive')->assertSee('884.00 USDT')->assertSee('Live chat');
    }

    public function test_dashboard_and_payments_show_due_and_paid(): void
    {
        $admin = $this->user('admin');
        $client = $this->user('client');
        $vendor = $this->user('vendor');
        $this->sale($admin, $client, $vendor);
        $this->actingAs($admin)->post("/admin/users/{$vendor->id}/payments",
            ['paid_on' => '2026-12-22', 'amount' => '210', 'method' => 'Binance']);

        $this->actingAs($admin)->get('/admin')->assertSee('Customer due')->assertSee('৳106,250.00')
            ->assertSee('Supplier due')->assertSee('674.00 USDT')->assertSee('210.00 USDT')->assertDontSee('৳5,474.00');
        $this->actingAs($admin)->get('/admin/payments?role=vendor')->assertSee('Money paid')->assertSee('674.00 USDT');
    }

    public function test_client_asks_for_funds_and_admin_fills_the_request(): void
    {
        $admin = $this->user('admin');
        $client = $this->user('client');
        $other = $this->user('client');
        $vendor = $this->user('vendor');
        $this->sale($admin, $client, $vendor);

        // Another customer's ad account cannot be picked from the list.
        $this->actingAs($other)->post('/fund-requests', ['account' => '1000001', 'dollars' => '50'])->assertStatus(422);
        $this->actingAs($vendor)->post('/fund-requests', ['account' => '1000001', 'dollars' => '50'])->assertForbidden();

        $this->actingAs($client)->post('/fund-requests', ['account' => '1000001', 'dollars' => '200'])->assertSessionHasNoErrors();
        $asked = FundRequest::sole();
        $this->actingAs($client)->get('/portal/requests')->assertSee('My requests')->assertSee('$200.00')->assertSee('waiting');
        $this->actingAs($admin)->get('/admin/requests')->assertOk()->assertSee($client->name)->assertSee('$200.00');
        $this->actingAs($admin)->get("/admin/entries?add=1&request={$asked->id}")->assertOk()->assertSee('name="request_id"', false);

        $entry = $this->sale($admin, $client, $vendor, ['dollars' => '200', 'request_id' => $asked->id]);
        $this->assertSame('done', $asked->fresh()->status);
        $this->assertSame($entry->id, (int) $asked->fresh()->entry_id);
    }

    public function test_admin_can_reject_a_fund_request(): void
    {
        $client = $this->user('client');
        $this->actingAs($client)->post('/fund-requests', ['account' => 'new', 'ad_account_id' => '555', 'ad_account_name' => 'Fresh', 'dollars' => '10']);

        $this->actingAs($this->user('admin'))->post('/admin/requests/' . FundRequest::sole()->id . '/reject', ['reason' => 'Clear the due first']);
        $this->actingAs($client)->get('/portal/requests')->assertSee('rejected')->assertSee('Clear the due first');
    }

    private function bank(): BankAccount
    {
        return BankAccount::create(['bank_name' => 'Test Bank', 'account_name' => 'PayyFor', 'account_number' => 'TEST-ACCOUNT']);
    }

    public function test_customer_payment_counts_only_after_approval_and_settles_the_chosen_bill(): void
    {
        Storage::fake('local');
        $admin = $this->user('admin');
        $client = $this->user('client');
        $other = $this->user('client');
        $vendor = $this->user('vendor');
        $first = $this->sale($admin, $client, $vendor, ['dollars' => '100']);
        $second = $this->sale($admin, $client, $vendor, ['dollars' => '200']);
        $bank = $this->bank();

        $this->actingAs($client)->post('/pay', [
            'bank_account_id' => $bank->id, 'amount' => '25000', 'entry_ids' => [$second->id],
            'screenshot' => UploadedFile::fake()->create('paid.png', 20, 'image/png'),
        ])->assertSessionHasNoErrors();
        $proof = PaymentProof::sole();
        $this->assertSame(0, $client->totals()['paid']);
        $this->actingAs($client)->get('/portal/payments')->assertSee('Test Bank')->assertSee('waiting');
        $this->actingAs($client)->get('/portal/bills')->assertSee('payment being checked')->assertSee('Test Bank');
        $this->actingAs($client)->get("/proofs/{$proof->id}")->assertOk();
        $this->actingAs($other)->get("/proofs/{$proof->id}")->assertNotFound();
        $this->actingAs($client)->post("/admin/approvals/{$proof->id}/approve", ['amount' => '25000'])->assertForbidden();

        $this->actingAs($admin)->get('/admin/approvals')->assertOk()->assertSee($client->name)->assertSee('৳25,000.00');
        $this->actingAs($admin)->post("/admin/approvals/{$proof->id}/approve", ['amount' => '25000'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post("/admin/approvals/{$proof->id}/approve", ['amount' => '25000'])->assertNotFound();

        $this->assertSame(2500000, $client->totals()['paid']);
        $bills = Billing::bills($client)->keyBy(fn ($b) => $b['entry']->id);
        $this->assertSame('paid', $bills[$second->id]['status']);
        $this->assertSame('due', $bills[$first->id]['status']);
        $this->assertSame(10000, Billing::dueDollars($bills));
    }

    public function test_admin_marks_bills_paid_and_the_oldest_goes_first(): void
    {
        $admin = $this->user('admin');
        $client = $this->user('client');
        $vendor = $this->user('vendor');
        $first = $this->sale($admin, $client, $vendor, ['dollars' => '100']);
        $this->sale($admin, $client, $vendor, ['dollars' => '100']);
        $bank = $this->bank();

        $this->actingAs($admin)->post("/admin/users/{$client->id}/payments", [
            'paid_on' => '2026-12-22', 'amount' => '15000', 'method' => 'Bank', 'bank_account_id' => $bank->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame(['paid', 'partial'], Billing::bills($client)->pluck('status')->all());
        $this->assertSame($first->id, Billing::bills($client)->first()['entry']->id);
        $this->actingAs($admin)->get("/admin/users/{$client->id}")->assertOk()->assertDontSee('Mark paid')->assertSee('% paid')->assertSee('partial');
        $this->actingAs($admin)->get('/admin/banks')->assertOk()->assertSee('Test Bank');
        $this->actingAs($admin)->get('/admin/payments')->assertSee('Test Bank');
    }

    public function test_password_change_lives_in_the_profile(): void
    {
        $client = $this->user('client');
        $this->actingAs($client)->get('/password')->assertOk()->assertSee('Current password');
        $this->actingAs($client)->get('/profile')->assertOk()->assertSee('Change password')->assertSee('Log out');
        $this->actingAs($client)->get('/portal')->assertSee('Request funds')->assertSee('class="tabbar"', false);
        $this->actingAs($client)->put('/profile', ['name' => 'New Name', 'email' => 'x@example.com', 'role' => 'admin']);

        $client->refresh();
        $this->assertSame('New Name', $client->name);
        $this->assertSame('client', $client->role);
        $this->assertNotSame('x@example.com', $client->email);
    }

    public function test_every_transaction_has_an_invoice_only_its_owner_can_open(): void
    {
        $admin = $this->user('admin');
        $client = $this->user('client');
        $other = $this->user('client');
        $vendor = $this->user('vendor', ['name' => 'Hidden Supplier']);
        $entry = $this->sale($admin, $client, $vendor);
        $this->actingAs($admin)->post("/admin/users/{$client->id}/payments", ['paid_on' => '2026-12-22', 'amount' => '6250', 'method' => 'Cash']);
        $payment = $client->payments()->sole();

        $this->actingAs($client)->get('/portal/funds')->assertSee("/invoices/topup/{$entry->id}")->assertDontSee('Hidden Supplier');
        $this->actingAs($client)->get('/portal/payments')->assertSee("/invoices/payment/{$payment->id}")->assertSee('৳100,000.00');
        foreach (['requests'] as $page) {
            $this->actingAs($vendor)->get("/portal/$page")->assertForbidden();
        }
        $this->actingAs($client)->get("/invoices/topup/{$entry->id}")->assertOk()
            ->assertSee('৳106,250.00')->assertSee('৳100,000.00')->assertSee('•••• 1111')
            ->assertDontSee('Hidden Supplier')->assertDontSee('USDT')->assertDontSee('4111 1111');
        $this->actingAs($client)->get("/invoices/payment/{$payment->id}")->assertOk()->assertSee('৳6,250.00');

        $this->actingAs($other)->get("/invoices/topup/{$entry->id}")->assertNotFound();
        $this->actingAs($other)->get("/invoices/payment/{$payment->id}")->assertNotFound();
        $this->actingAs($vendor)->get("/invoices/topup/{$entry->id}")->assertForbidden();
    }

    public function test_supplier_is_billed_in_usdt_and_report_shows_profit(): void
    {
        $admin = $this->user('admin');
        $client = $this->user('client');
        $vendor = $this->user('vendor');
        // Sells 850 x 125 = 106,250; costs 850 x 1.04 = 884 USDT x 114 = 100,776.
        $this->sale($admin, $client, $vendor);
        $this->sale($admin, $client, $vendor, ['usdt_bdt' => '', 'ad_account_id' => '1000002']);

        $this->assertSame(176800, $vendor->totals()['due']);
        // Inside Treasury: closed until the PIN is given.
        $this->actingAs($admin)->get('/admin/report')->assertRedirect('/admin/treasury');
        $this->actingAs($admin)->get('/admin')->assertDontSee('</svg>Profit &amp; report', false)->assertSee('Treasury');
        $this->withSession(['treasury_open_at' => now()->timestamp]);
        $this->actingAs($admin)->get('/admin/report/details?from=2026-12-01&to=2026-12-31')->assertOk()
            ->assertSee('৳100,776.00')->assertSee('৳5,474.00')->assertSee('1 top-up(s) have no cost rate');

        foreach ([['expense', 'Office rent', '1000'], ['salary', 'Staff', '2000'], ['income', 'Cashback', '100']] as [$type, $title, $amount]) {
            $this->actingAs($admin)->post('/admin/report/items', ['type' => $type, 'title' => $title, 'amount' => $amount, 'spent_on' => '2026-12-10'])
                ->assertSessionHasNoErrors();
        }
        // 5,474 + 100 - 3,000
        $this->actingAs($admin)->get('/admin/report?month=2026-12')->assertOk()->assertSee('৳2,574.00')->assertSee('Office rent')->assertSee('Not checked yet');
        $this->actingAs($admin)->post('/admin/report/check', ['month' => '2026-12']);
        $this->actingAs($admin)->get('/admin/report?month=2026-12')->assertDontSee('Not checked yet');
        $this->actingAs($client)->post('/admin/report/items', ['type' => 'income', 'title' => 'x', 'amount' => '1', 'spent_on' => '2026-12-10'])->assertForbidden();
        $this->actingAs($client)->get('/admin/report')->assertForbidden();
        $this->actingAs($vendor)->get('/admin/report')->assertForbidden();
        $this->actingAs($vendor)->get('/portal/funds')->assertSee('884.00 USDT')->assertDontSee('৳');
    }

    public function test_treasury_is_pin_locked_and_adds_up(): void
    {
        $admin = $this->user('admin');
        // A finished month: 850 dollars sold last month for a profit of 5,474.
        $this->sale($admin, $this->user('client'), $this->user('vendor'), ['entry_date' => today()->startOfMonth()->subDay()->toDateString()]);
        $day = today()->startOfMonth()->subDay()->toDateString();

        $this->actingAs($admin)->get('/admin/treasury')->assertOk()->assertSee('Set your PIN');
        $this->actingAs($admin)->post('/admin/treasury/moves', ['type' => 'add', 'amount' => '1', 'moved_on' => $day])->assertForbidden();
        $this->actingAs($admin)->post('/admin/treasury/pin', ['password' => 'secret-pass-1', 'pin' => '2468', 'pin_confirmation' => '2468'])
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/admin/treasury/lock');
        $this->actingAs($admin)->get('/admin/treasury')->assertSee('Enter your PIN');
        $this->actingAs($admin)->post('/admin/treasury/open', ['pin' => '0000'])->assertSessionHasErrors('pin');
        $this->actingAs($admin)->post('/admin/treasury/open', ['pin' => '2468']);

        foreach ([['start', '100000'], ['add', '1000'], ['withdraw', '500']] as [$type, $amount]) {
            $this->actingAs($admin)->post('/admin/treasury/moves', ['type' => $type, 'amount' => $amount, 'moved_on' => $day])
                ->assertSessionHasNoErrors();
        }
        // 100,000 + 5,474 + 1,000 - 500
        $this->actingAs($admin)->get('/admin/treasury')->assertOk()->assertSee('৳105,974.00')->assertSee('Needs attention');
        $this->actingAs($this->user('client'))->get('/admin/treasury')->assertForbidden();
    }

    public function test_each_account_type_has_its_own_installable_app(): void
    {
        foreach (['/app' => 'client', '/admin/app' => 'admin', '/supplier/app' => 'supplier'] as $path => $app) {
            $this->get($path)->assertOk()->assertSee("app-$app.webmanifest");
            $manifest = json_decode(file_get_contents(public_path("app-$app.webmanifest")), true);
            $this->assertSame('standalone', $manifest['display']);
            foreach ($manifest['icons'] as $icon) {
                $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
            }
        }
        $this->get('/supplier/login')->assertSee('app-supplier.webmanifest')->assertSee('supplier/app');
        $this->actingAs($this->user('admin'))->get('/profile')->assertSee('app-admin.webmanifest');
    }

    public function test_visitor_sees_the_front_page_and_can_open_an_account(): void
    {
        $this->get('/')->assertOk()->assertSee('USA ACH fund')->assertSee('Create account')
            ->assertDontSee('supplier')->assertDontSee('Supplier')->assertDontSee('/admin');
        $this->get('/login')->assertDontSee('Supplier')->assertDontSee('/admin');
        $this->get('/supplier')->assertRedirect(route('vendor.login'));
        $this->get('/supplier/login')->assertSee('Card fund')->assertSee('ACH fund');
        $this->get('/register')->assertOk();

        $form = ['name' => 'Web Client', 'email' => 'web@example.com', 'phone' => '01700000000',
            'password' => 'my-own-pass-1', 'password_confirmation' => 'my-own-pass-1'];
        $this->post('/register', $form + ['website' => 'spam'])->assertStatus(422);
        // Whatever the form says, a sign-up is only ever a customer.
        $this->post('/register', $form + ['role' => 'admin'])->assertRedirect(route('home'));

        $user = User::where('email', 'web@example.com')->firstOrFail();
        $this->assertSame('client', $user->role);
        $this->assertFalse($user->must_change_password);
        $this->get('/portal')->assertOk();

        $this->post('/logout');
        $this->post('/register', $form)->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'web@example.com', 'password' => 'my-own-pass-1'])->assertRedirect(route('home'));
    }

    public function test_bill_link_opens_without_login_and_shows_only_that_side(): void
    {
        $admin = $this->user('admin');
        $client = $this->user('client');
        $vendor = $this->user('vendor');
        $this->sale($admin, $client, $vendor);

        $this->actingAs($admin)->post("/admin/users/{$client->id}/bill-link");
        $this->actingAs($admin)->post("/admin/users/{$vendor->id}/bill-link");
        $this->actingAs($admin)->get("/admin/users/{$client->id}")->assertSee($client->fresh()->bill_token);
        $clientLink = '/bill/' . $client->fresh()->bill_token;
        $vendorLink = '/bill/' . $vendor->fresh()->bill_token;
        $this->actingAs($client)->post("/admin/users/{$client->id}/bill-link")->assertForbidden();
        auth()->logout();

        $this->get($clientLink)->assertOk()->assertSee('৳106,250.00')->assertDontSee('USDT')->assertDontSee('1111');
        // The supplier's link: USDT only, last four digits only, nothing about the customer's price.
        $this->get($vendorLink)->assertOk()->assertSee('884.00 USDT')->assertSee('1111')
            ->assertDontSee('4111 1111')->assertDontSee('106,250')->assertDontSee($client->name);
        $this->get('/bill/nothing-here')->assertNotFound();

        $this->actingAs($admin)->delete("/admin/users/{$client->id}/bill-link");
        auth()->logout();
        $this->get($clientLink)->assertNotFound();
    }

    public function test_team_member_only_gets_what_the_owner_gave(): void
    {
        Mail::fake();
        $owner = $this->user('admin');
        $client = $this->user('client');
        $vendor = $this->user('vendor');
        $entry = $this->sale($owner, $client, $vendor);

        $this->actingAs($owner)->post('/admin/team', ['name' => 'Helper', 'email' => 'helper@example.com', 'permissions' => ['clients', 'entries']])
            ->assertSessionHasNoErrors();
        $member = User::where('email', 'helper@example.com')->firstOrFail();
        $this->assertFalse($member->isOwner());
        $member->update(['must_change_password' => false]);

        $this->actingAs($member)->get('/admin')->assertRedirect(route('admin.entries.index'));
        $this->get('/admin/clients')->assertOk();
        $this->get('/admin/entries')->assertOk()->assertDontSee('4111111111111111')->assertDontSee('4111 1111 1111 1111');
        $this->get("/admin/entries?edit={$entry->id}")->assertOk()->assertDontSee('4111 1111 1111 1111');
        foreach (['/admin/vendors', "/admin/users/{$vendor->id}", '/admin/report', '/admin/treasury', '/admin/payments', '/admin/banks', '/admin/chat', '/admin/team'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/admin/team', ['name' => 'X', 'email' => 'x@example.com'])->assertForbidden();
        $this->put("/admin/team/{$member->id}", ['permissions' => ['report']])->assertForbidden();
        $this->post("/admin/users/{$owner->id}/toggle")->assertForbidden();

        $this->actingAs($owner)->put("/admin/team/{$member->id}", ['permissions' => ['report']]);
        $this->actingAs($member->fresh())->get('/admin/report')->assertOk();
        $this->get('/admin/clients')->assertForbidden();

        // Nothing ticked is still a team member, never an owner.
        $this->actingAs($owner)->put("/admin/team/{$member->id}", []);
        $this->assertFalse($member->fresh()->isOwner());
        $this->actingAs($member->fresh())->get('/admin')->assertOk()->assertSee('No access yet');
        $this->actingAs($owner)->put("/admin/team/{$owner->id}", [])->assertNotFound();
    }

    public function test_owner_can_put_their_own_logos(): void
    {
        // A folder of its own, so the real pictures are never touched.
        config(['app.brand_dir' => 'brand-test']);
        $owner = $this->user('admin');
        // A real 16 x 16 PNG, so the size check does not depend on any PHP extension.
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAABAAAAAQCAIAAACQkWg2AAAAFklEQVR42mO4a6NKEmIY1TCqYfhqAABIwi0fW65c1gAAAABJRU5ErkJggg==');
        $file = fn () => \Illuminate\Http\UploadedFile::fake()->createWithContent('my logo.png', $png);

        $this->actingAs($owner)->get('/admin/settings')->assertOk()->assertSee('Support icon');
        $this->post('/admin/settings/logo', ['picture' => $file()])->assertSessionHasNoErrors();
        $this->assertFileExists(public_path('brand-test/logo.png'));
        $this->get('/')->assertSee('brand-test/logo.png');
        $this->post('/admin/settings/appicon', ['picture' => $file()])->assertSessionHasErrors('picture');
        $this->post('/admin/settings/logo', ['picture' => \Illuminate\Http\UploadedFile::fake()->createWithContent('x.svg', '<svg/>')])
            ->assertSessionHasErrors('picture');
        $this->get('/manifest/app-client.webmanifest')->assertOk()->assertJsonPath('display', 'standalone');

        $member = $this->user('admin');
        $member->permissions = ['dashboard'];
        $member->save();
        $this->actingAs($member)->get('/admin/settings')->assertForbidden();

        $this->actingAs($owner)->delete('/admin/settings/logo');
        $this->assertFileDoesNotExist(public_path('brand-test/logo.png'));
        $this->get('/admin/settings')->assertSee('brand-default/logo.png');
        @rmdir(public_path('brand-test'));
    }

    public function test_team_member_gets_a_password_by_mail_and_sets_their_own(): void
    {
        Mail::fake();
        $this->actingAs($this->user('admin'))
            ->post('/admin/team', ['name' => 'Helper', 'email' => 'helper@example.com', 'permissions' => ['clients']]);
        $password = null;
        Mail::assertSent(AccountDetails::class, function (AccountDetails $mail) use (&$password) {
            $password = $mail->password;

            return $mail->hasTo('helper@example.com');
        });
        $this->post('/logout');

        $this->post('/admin/login', ['email' => 'helper@example.com', 'password' => $password])->assertSessionHasNoErrors();
        $this->get('/admin/clients')->assertRedirect(route('password.edit'));
        $this->followingRedirects()->get(route('password.edit'))->assertOk();
        $this->followingRedirects()->put('/password', [
            'password' => 'their-own-pass-1', 'password_confirmation' => 'their-own-pass-1',
        ])->assertOk();
        $this->assertFalse(User::where('email', 'helper@example.com')->first()->must_change_password);

        $this->get('/admin/clients')->assertOk();
        $this->get('/profile')->assertOk()->assertDontSee('Open settings');
        $this->post('/logout')->assertRedirect(route('admin.login'));
    }

    public function test_owner_sets_the_mail_account_on_the_site_and_sends_a_test(): void
    {
        Mail::fake();
        $admin = $this->user('admin');
        $this->actingAs($admin)->post('/admin/email-settings', [
            'mail_from_name' => 'PayyFor', 'mail_from_address' => 'no-reply@example.com', 'mail_host' => 'mail.example.com',
            'mail_port' => 587, 'mail_security' => 'tls', 'mail_username' => 'no-reply@example.com', 'mail_password' => 'mail-test-value',
        ])->assertSessionHasNoErrors();

        $stored = DB::table('settings')->where('key', 'mail_password')->value('value');
        $this->assertNotSame('mail-test-value', $stored);
        $this->actingAs($admin)->get('/admin/settings')->assertOk()->assertSee('leave empty to keep')->assertDontSee('mail-test-value');
        $this->actingAs($admin)->post('/admin/email-settings/test')->assertSessionHas('ok');
        Mail::assertSent(\App\Mail\TestEmail::class);
        $this->assertSame('mail.example.com', config('mail.mailers.smtp.host'));
        $this->actingAs($this->user('client'))->post('/admin/email-settings', [])->assertForbidden();
    }

    public function test_menu_notices_photo_and_top_messages(): void
    {
        config(['app.photo_dir' => 'photos-test']);
        $admin = $this->user('admin');
        $client = $this->user('client');
        $this->actingAs($admin)->post('/admin/top-messages', ['messages' => ['Recharge open all day', '']]);
        FundRequest::create(['client_id' => $client->id, 'ad_account_id' => '1', 'ad_account_name' => 'Shop', 'dollar_cents' => 2205]);

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('requested funds of $22.05')->assertSee('Mark all read')->assertSee('Team access');
        $this->actingAs($admin)->get('/notifications')->assertOk()->assertSee('$22.05');
        $this->actingAs($client)->get('/portal')->assertOk()->assertSee('Recharge open all day')->assertDontSee('Team access');
        $this->actingAs($admin)->post('/notifications/read');
        $this->assertNotNull($admin->fresh()->notified_at);

        $this->actingAs($client)->post('/profile/photo', ['photo' => UploadedFile::fake()->image('me.png', 100, 100)])->assertSessionHasNoErrors();
        $this->assertNotNull($client->fresh()->photoUrl());
        $this->actingAs($client)->delete('/profile/photo');
        $this->assertNull($client->fresh()->photo);
        @rmdir(public_path('photos-test'));
    }

    public function test_the_owner_sees_every_email_design(): void
    {
        $this->actingAs($this->user('admin'))->get('/admin/email-design')->assertOk()
            ->assertSee('Top-up added (client)')->assertSee('Team member login details');
        $this->actingAs($this->user('client'))->get('/admin/email-design')->assertForbidden();
    }

    public function test_a_wrong_team_email_can_be_corrected(): void
    {
        Mail::fake();
        $owner = $this->user('admin');
        $this->actingAs($owner)->post('/admin/team', ['name' => 'Helper', 'email' => 'wrong@example.com']);
        $member = \App\Models\User::where('email', 'wrong@example.com')->firstOrFail();
        $old = $member->password;
        $this->get('/admin/team')->assertOk()->assertSee('Edit name / email');

        $this->put("/admin/team/{$member->id}/details", ['name' => 'Helper Two', 'email' => 'wrong@example.com']);
        $this->assertSame($old, $member->fresh()->password);

        $this->put("/admin/team/{$member->id}/details", ['name' => 'Helper Two', 'email' => 'right@example.com'])->assertSessionHasNoErrors();
        $this->assertNotSame($old, $member->fresh()->password);
        $this->assertSame('right@example.com', $member->fresh()->email);
        Mail::assertSent(AccountDetails::class, fn (AccountDetails $mail) => $mail->hasTo('right@example.com'));

        $this->put("/admin/team/{$member->id}/details", ['name' => 'X', 'email' => $owner->email])->assertSessionHasErrorsIn('member' . $member->id, ['email']);
        $this->put("/admin/team/{$owner->id}/details", ['name' => 'X', 'email' => 'x@example.com'])->assertNotFound();
    }

    public function test_a_wrong_supplier_email_can_be_corrected(): void
    {
        Mail::fake();
        $owner = $this->user('admin');
        $this->actingAs($owner)->post('/admin/vendors', ['name' => 'Supp', 'email' => 'wrong@example.com']);
        $vendor = \App\Models\User::where('email', 'wrong@example.com')->firstOrFail();
        $old = $vendor->password;
        $this->get("/admin/users/{$vendor->id}")->assertOk()->assertSee('Edit details');

        $this->put("/admin/users/{$vendor->id}/details", ['name' => 'Supp', 'email' => 'right@example.com'])->assertSessionHasNoErrors();
        $this->assertNotSame($old, $vendor->fresh()->password);
        $this->assertTrue((bool) $vendor->fresh()->must_change_password);
        Mail::assertSent(AccountDetails::class, fn (AccountDetails $mail) => $mail->hasTo('right@example.com'));

        // A supplier without a login can be given one later.
        $this->post('/admin/vendors', ['name' => 'Silent']);
        $silent = \App\Models\User::where('name', 'Silent')->firstOrFail();
        $this->put("/admin/users/{$silent->id}/details", ['name' => 'Silent', 'email' => ''])->assertSessionHasNoErrors();
        $this->assertFalse($silent->fresh()->hasLogin());
        $this->put("/admin/users/{$silent->id}/details", ['name' => 'Silent', 'email' => 'later@example.com']);
        Mail::assertSent(AccountDetails::class, fn (AccountDetails $mail) => $mail->hasTo('later@example.com'));

        $helper = $this->user('admin');
        $helper->forceFill(['permissions' => ['vendors']])->save();
        $this->actingAs($helper)->put("/admin/users/{$vendor->id}/details", ['name' => 'Supp', 'email' => 'thief@example.com'])->assertForbidden();
    }
}
