<?php

namespace App\Support;

/** The parts of the admin side that can be given to a team member one by one. */
class Permissions
{
    public const ALL = [
        'dashboard' => ['Dashboard', 'Customer and supplier due, sales totals'],
        'clients' => ['Clients', 'Add clients, see their bills, bill links, passwords'],
        'entries' => ['Add funds', 'Sales entries, supplier rates and cost'],
        'cards' => ['Full card numbers', 'Without this only the last 4 digits show'],
        'requests' => ['Fund requests', 'See and reject customer requests'],
        'payments' => ['Payments', 'Record and delete payments, mark bills paid'],
        'approvals' => ['Payment approvals', 'Approve customer payment screenshots'],
        'banks' => ['Bank accounts', 'Where customers pay'],
        'vendors' => ['Suppliers', 'Suppliers, their statements and links'],
        'report' => ['Profit & report', 'Profit, loss, salaries and expenses'],
        'treasury' => ['Treasury', 'Money in the business (also needs their own PIN)'],
        'chat' => ['Live chat', 'Read and answer messages'],
    ];
}
