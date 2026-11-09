<?php

use App\Models\SalesOrder;
use App\Models\SalesReturn;
use App\Models\Store;
use App\Models\User;
use PhpOffice\PhpSpreadsheet\IOFactory;

test('order spreadsheet includes returned value, net amount, outstanding balance and refunds', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $order = SalesOrder::factory()->create([
        'store_id' => $store->id,
        'status' => 'paid',
        'total_amount' => 10000,
        'paid_amount' => 10000,
        'returned_amount' => 5000,
    ]);
    SalesReturn::factory()->create([
        'store_id' => $store->id,
        'sales_order_id' => $order->id,
        'processed_by' => $user->id,
        'total_amount' => 5000,
        'cash_refund_amount' => 3000,
        'credit_issued_amount' => 2000,
    ]);

    $response = $this->actingAs($user)->get('/exports/orders/xlsx');

    $response->assertDownload('orders-'.now()->format('Y-m-d').'.xlsx');
    $rows = IOFactory::load($response->baseResponse->getFile()->getPathname())
        ->getActiveSheet()
        ->toArray();

    expect($rows[0])->toBe([
        'Référence',
        'Client',
        'Source',
        'Statut',
        'Montant initial',
        'Montant retourné',
        'Montant net',
        'Solde dû',
        'Remboursements espèces',
        'Avoirs émis',
        'Date',
    ])->and(array_slice($rows[1], 4, 6))->toBe(['10000', '5000', '5000', '0', '3000', '2000']);
});
