<?php

namespace App\Support;

use App\Mail\AccountDetails;
use App\Mail\TestEmail;
use App\Mail\TopupNotice;
use App\Models\Entry;
use App\Models\User;
use Illuminate\Mail\Mailable;

/** Every email the site sends, filled with made-up details. Nothing here is saved. */
class MailSamples
{
    public const KINDS = [
        'client-account' => 'Client login details',
        'client-topup' => 'Top-up added (client)',
        'supplier-account' => 'Supplier login details',
        'supplier-topup' => 'Card used (supplier)',
        'team-account' => 'Team member login details',
        'test' => 'Test email',
    ];

    public static function make(string $kind): Mailable
    {
        return match ($kind) {
            'client-account' => new AccountDetails(self::person('client', 'Rahim Traders'), 'Temp-4821-Qa'),
            'supplier-account' => new AccountDetails(self::person('vendor', 'Sample Supplier'), 'Temp-4821-Qa'),
            'team-account' => new AccountDetails(self::person('admin', 'Sadia'), 'Temp-4821-Qa'),
            'client-topup' => new TopupNotice(self::entry(), 'client'),
            'supplier-topup' => new TopupNotice(self::entry(), 'vendor'),
            'test' => new TestEmail,
        };
    }

    private static function person(string $role, string $name): User
    {
        // The sample client shows a made-up total instead of reading the database.
        $user = new class extends User {
            protected $table = 'users';

            public function totals(): array
            {
                return ['dollars' => 0, 'billed' => 0, 'paid' => 0, 'due' => 2450000, 'unrated' => 0];
            }
        };

        return $user->forceFill(['name' => $name, 'email' => 'sample@example.com', 'role' => $role]);
    }

    private static function entry(): Entry
    {
        $entry = (new Entry)->forceFill([
            'entry_date' => today(), 'reference' => 'SAMPLE-001', 'ad_account_name' => 'Fashion BD - Meta',
            'ad_account_id' => 'act_1042', 'dollar_cents' => 20000, 'sell_rate' => 12500, 'usdt_rate' => 10200,
            'card_number' => '4000000000005004', 'card_last4' => '5004',
        ]);

        return $entry->setRelation('client', self::person('client', 'Rahim Traders'))
            ->setRelation('vendor', self::person('vendor', 'Sample Supplier'));
    }
}
