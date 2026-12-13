<?php

namespace App\Http\Controllers\Course;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Order;
use App\Models\Setting;
use App\Services\Payments\GatewayManager;
use App\Services\Payments\ManualPaymentService;
use App\Services\PricingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * No-login course enrolment: a guest buys with name + phone + email only (no account), pays manually
 * and submits a TrxID. An order/tracking number is issued; after the admin verifies the payment, the
 * buyer sees the status and a receipt PDF — looked up by phone + tracking number (TrackingController).
 * Course delivery itself is handled off-site; this flow is purchase + receipt + status only.
 */
class CoursePurchaseController extends Controller
{
    public function __construct(
        private readonly GatewayManager $gateways,
        private readonly ManualPaymentService $manual,
        private readonly PricingService $pricing,
    ) {}

    public function show(Request $request, Course $course)
    {
        abort_unless($course->is_published || $request->user()?->isAdmin(), 404);

        return view('courses.enroll', [
            'course' => $course,
            'price' => $this->pricing->currentPrice($course),
            'methods' => $this->availableMethods(),
            'instructions' => Setting::get('payment.manual.instructions'),
        ]);
    }

    public function store(Request $request, Course $course)
    {
        abort_unless($course->is_published, 404);

        $methods = $this->availableMethods();
        abort_if($methods === [], 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^(?:\+?88)?01[3-9]\d{8}$/'],
            'email' => ['required', 'email', 'max:190'],
            'method' => ['required', Rule::in(array_keys($methods))],
            'sender_number' => ['required', 'string', 'max:20'],
            'trx_id' => ['required', 'string', 'max:30'],
        ]);

        $gateway = $this->gateways->manualFromMethod($data['method']);
        abort_unless($gateway && $this->gateways->isAvailable($gateway), 404);

        $price = $this->pricing->currentPrice($course);

        $order = Order::query()->forceCreate([
            'user_id' => null,
            'course_id' => $course->id,
            'quiz_id' => null,
            'quiz_bundle_id' => null,
            'buyer_name' => $data['name'],
            'buyer_phone' => $this->normalisePhone($data['phone']),
            'buyer_email' => strtolower(trim($data['email'])),
            'subtotal' => $price,
            'discount' => 0,
            'total' => $price,
            'currency' => 'BDT',
            'status' => OrderStatus::Pending,
        ]);

        try {
            $this->manual->submit($order, $gateway, $data['sender_number'], $data['trx_id']);
        } catch (InvalidArgumentException $e) {
            $order->forceFill(['status' => OrderStatus::Cancelled])->save();

            return back()->withInput()->withErrors(['trx_id' => $e->getMessage()]);
        }

        return redirect()->to($this->signedDoneUrl($order))
            ->with('success', 'Thank you! We received your payment details and will verify them shortly.');
    }

    /** Confirmation page right after enrolling (reached via a signed URL). */
    public function done(Request $request, Order $order)
    {
        abort_unless($order->isForCourse(), 404);

        return view('courses.enrolled', [
            'order' => $order->load('course'),
            'receiptUrl' => $this->signedReceiptUrl($order),
        ]);
    }

    /** Receipt PDF (reached via a signed URL from the confirmation or tracking page). */
    public function receipt(Request $request, Order $order)
    {
        abort_unless($order->isForCourse(), 404);
        $order->load('course');

        $pdf = Pdf::loadView('courses.receipt-pdf', [
            'order' => $order,
            'brandName' => Setting::get('brand.name') ?: config('app.name'),
            'paid' => $order->status === OrderStatus::Paid,
        ])->setPaper('a4');

        return $pdf->download('receipt-'.$order->order_number.'.pdf');
    }

    /** A signed link to the confirmation page, so only the person who just bought reaches it. */
    public function signedDoneUrl(Order $order): string
    {
        return URL::signedRoute('courses.enroll.done', ['order' => $order->order_number]);
    }

    /** A signed link to the receipt PDF (no login, but unforgeable). */
    public function signedReceiptUrl(Order $order): string
    {
        return URL::signedRoute('courses.receipt', ['order' => $order->order_number]);
    }

    private function normalisePhone(string $phone): string
    {
        $digits = preg_replace('/[\s\-().]/', '', $phone);

        return (string) preg_replace('/^(?:\+?880|\+?88)(?=01)/', '', $digits);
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
