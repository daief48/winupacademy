<?php

namespace App\Http\Controllers\Pdf;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Pdf;
use App\Models\Setting;
use App\Models\User;
use App\Services\AccessService;
use App\Services\Payments\GatewayManager;
use App\Services\Payments\ManualPaymentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Paid-PDF purchase, manual (bKash/Nagad) only, WITHOUT login/verification so a brand-new buyer can
 * complete it: a guest creates an INACTIVE account here, submits a TrxID, and the admin's approval
 * (EnrollmentService::fulfilOrder) activates the account and unlocks the document to read.
 * Mirrors the paid-quiz flow (App\Http\Controllers\Quiz\QuizPurchaseController).
 */
class PdfPurchaseController extends Controller
{
    public function __construct(
        private readonly AccessService $access,
        private readonly GatewayManager $gateways,
        private readonly ManualPaymentService $manual,
    ) {}

    public function show(Request $request, Pdf $pdf)
    {
        abort_unless($this->access->pdfIsLive($pdf) || $request->user()?->isAdmin(), 404);
        abort_if($pdf->isFree(), 404);

        $user = $request->user();
        if ($user && $this->access->hasPdfAccess($user, $pdf)) {
            return redirect()->route('pdfs.read', $pdf)->with('info', 'You already have access to this document.');
        }

        return view('pdfs.buy', [
            'pdf' => $pdf,
            'isGuest' => ! $user,
            'methods' => $this->availableMethods(),
            'instructions' => Setting::get('payment.manual.instructions'),
        ]);
    }

    public function store(Request $request, Pdf $pdf)
    {
        abort_unless($this->access->pdfIsLive($pdf), 404);
        abort_if($pdf->isFree(), 404);

        $user = $request->user();
        if ($user && $this->access->hasPdfAccess($user, $pdf)) {
            return redirect()->route('pdfs.read', $pdf)->with('info', 'You already have access to this document.');
        }

        $methods = $this->availableMethods();
        abort_if($methods === [], 404);

        $rules = [
            'method' => ['required', Rule::in(array_keys($methods))],
            'phone' => ['required', 'string', 'max:20', 'regex:/^(?:\+?88)?01[3-9]\d{8}$/'],
            'sender_number' => ['required', 'string', 'max:20'],
            'trx_id' => ['required', 'string', 'max:30'],
        ];
        if (! $user) {
            $rules['name'] = ['required', 'string', 'max:120'];
            $rules['email'] = ['required', 'email', 'max:190'];
            $rules['password'] = ['required', 'string', 'min:6', 'max:255'];
        }
        $data = $request->validate($rules, ['phone.regex' => 'Enter a valid Bangladeshi mobile number, e.g. 01712345678.']);

        $gateway = $this->gateways->manualFromMethod($data['method']);
        abort_unless($gateway && $this->gateways->isAvailable($gateway), 404);

        // Resolve the buyer: the signed-in user, or a (reused) inactive account for a guest.
        if ($user) {
            $buyer = $user;
        } else {
            $email = strtolower(trim($data['email']));
            $existing = User::query()->where('email', $email)->first();
            if ($existing && $existing->is_active) {
                return back()->withInput()->withErrors(['email' => 'An account with this email already exists. Please log in and buy from your account.']);
            }
            $buyer = $existing ?? new User(['email' => $email]);
            $buyer->forceFill([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'password' => $data['password'],   // hashed by the model cast
                'role' => UserRole::Student,
                'is_active' => false,              // activated only when the admin approves the payment
                'email_verified_at' => now(),      // this app does not verify emails
            ])->save();
        }

        $order = Order::query()->forceCreate([
            'user_id' => $buyer->id,
            'pdf_id' => $pdf->id,
            'course_id' => null,
            'quiz_id' => null,
            'quiz_bundle_id' => null,
            'buyer_phone' => $data['phone'],
            'subtotal' => $pdf->price,
            'discount' => 0,
            'total' => $pdf->price,
            'currency' => 'BDT',
            'status' => OrderStatus::Pending,
        ]);

        try {
            $this->manual->submit($order, $gateway, $data['sender_number'], $data['trx_id']);
        } catch (InvalidArgumentException $e) {
            $order->forceFill(['status' => OrderStatus::Cancelled])->save();

            return back()->withInput()->withErrors(['trx_id' => $e->getMessage()]);
        }

        return redirect()->route('pdfs.buy.pending', $order->order_number)
            ->with('success', 'Thank you! We received your payment details and will verify them shortly.');
    }

    /** Public confirmation page (bound by order_number); shows the verification status. */
    public function pending(Request $request, Order $order)
    {
        abort_unless($order->isForPdf(), 404);

        return view('pdfs.pending', ['order' => $order->load('pdf')]);
    }

    /** @return array<string, array{label: string, number: ?string}> */
    private function availableMethods(): array
    {
        $out = [];
        foreach (['bkash' => 'bKash', 'nagad' => 'Nagad'] as $key => $label) {
            $gw = $this->gateways->manualFromMethod($key);
            if ($gw && $this->gateways->isAvailable($gw)) {
                $out[$key] = ['label' => $label, 'number' => $this->gateways->manualNumber($gw)];
            }
        }

        return $out;
    }
}
