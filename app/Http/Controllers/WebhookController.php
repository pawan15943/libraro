<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\NotificationLog;
use App\Models\LibraryTransaction;
use App\Services\LibraryPaymentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    /**
     * Razorpay "order.paid" webhook for library subscription payments.
     *
     * The app/web marks a payment paid only when the client calls the verify
     * endpoint after checkout. If the app is closed in between, the money is
     * captured but the library_transactions row stays is_paid = 0 and the owner
     * would be sent to plan selection and could pay twice. This webhook
     * finalizes such a transaction server-side. It is idempotent: a
     * transaction that is already paid (by verify or an earlier delivery) is
     * left untouched.
     */
    public function razorpay(Request $request, LibraryPaymentService $service)
    {
        $secret = config('services.razorpay.webhook_secret');
        $signature = (string) $request->header('X-Razorpay-Signature', '');
        $expected = $secret ? hash_hmac('sha256', $request->getContent(), $secret) : null;

        if (!$expected || !hash_equals($expected, $signature)) {
            Log::warning('Razorpay webhook rejected: invalid signature or webhook secret not configured');

            return response()->json(['status' => false, 'message' => 'Invalid signature'], 400);
        }

        if ($request->input('event') !== 'order.paid') {
            return response()->json(['status' => true, 'message' => 'Ignored']);
        }

        $order = (array) $request->input('payload.order.entity', []);
        $payment = (array) $request->input('payload.payment.entity', []);
        $receipt = (string) ($order['receipt'] ?? '');

        // Library subscription orders use receipt "TXN_<library_transactions.id>"
        // (LibraryPaymentService / LibraryController). Anything else is not ours.
        if (!preg_match('/^TXN_(\d+)$/', $receipt, $m) || empty($payment['id'])) {
            return response()->json(['status' => true, 'message' => 'Ignored']);
        }

        $result = DB::transaction(function () use ($m, $order, $payment, $service) {
            $transaction = LibraryTransaction::withoutGlobalScopes()
                ->whereKey((int) $m[1])
                ->lockForUpdate()
                ->first();

            if (!$transaction) {
                return 'transaction not found';
            }

            if ((int) $transaction->is_paid === 1) {
                return 'already paid';
            }

            // Order amount is (int)(paid_amount * 100); allow 1 rupee of rounding.
            $expectedPaise = (int) round((float) $transaction->paid_amount * 100);
            $paidPaise = (int) ($order['amount_paid'] ?? 0);
            if (abs($paidPaise - $expectedPaise) > 100) {
                return 'amount mismatch';
            }

            $service->finalize($transaction, (string) $payment['id'], json_encode($payment));

            return 'finalized';
        });

        Log::info('Razorpay webhook order.paid', [
            'receipt' => $receipt,
            'payment_id' => $payment['id'],
            'result' => $result,
        ]);

        // 200 for every handled case so Razorpay does not keep retrying.
        return response()->json(['status' => true, 'message' => $result]);
    }

    public function waba(Request $request)
    {
        $providerId = $request->input('message_id');
        $status = $request->input('status');

        $log = NotificationLog::where('unique_id', $providerId)->first();
        if(!$log) {
            return response('ok');
        }

        $log->delivery_status = json_encode($request->all());
        if($status == 'delivered') $log->message_status = 'delivered';
        elseif($status == 'failed') $log->message_status = 'failed';
        $log->save();

        return response('ok');
    }

    public function sms(Request $request)
    {
        // similar handling for sms providers
        return response('ok');
    }

    public function email(Request $request)
    {
        // similar handling for email providers
        return response('ok');
    }
}
