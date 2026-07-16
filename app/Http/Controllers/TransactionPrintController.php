<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Clean, printable single-transaction voucher (browser print → PDF). The
 * queued, letterheaded PDF engine arrives in Phase 9.
 */
class TransactionPrintController extends Controller
{
    public function __invoke(Request $request, Transaction $transaction): View
    {
        abort_unless($request->user()?->can('view', $transaction) ?? false, 403);

        $transaction->load(['lines.account', 'account.owner', 'initiatedBy', 'approvedBy']);

        return view('transactions.print', ['transaction' => $transaction]);
    }
}
