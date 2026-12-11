<?php

namespace App\Http\Controllers\Payment;

use App\Exceptions\CouponException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\ChooseGatewayRequest;
use App\Models\Course;
use App\Services\Payments\CheckoutService;
use App\Services\Payments\GatewayException;
use App\Services\Payments\GatewayManager;
use App\Services\PricingService;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly PricingService $pricing,
        private readonly CheckoutService $checkout,
        private readonly GatewayManager $gateways,
    ) {}

    public function show(Request $request, Course $course)
    {
        abort_unless($course->is_published, 404);

        if ($this->checkout->hasActiveEnrollment($request->user(), $course)) {
            return redirect()->route('dashboard.course', $course)->with('info', 'You already have premium access to this course.');
        }

        $quote = $this->quote($request, $course);

        return view('checkout.show', [
            'course' => $course->loadMissing(['modules']),
            'quote' => $quote,
            'couponCode' => $quote->coupon?->code,
            'discountActive' => $this->pricing->isDiscountActive($course),
            'discountPercent' => $this->pricing->discountPercent($course),
            'gateways' => $this->gateways->available(),
            'manager' => $this->gateways,
        ]);
    }

    public function applyCoupon(Request $request, Course $course)
    {
        abort_unless($course->is_published, 404);
        $key = $this->sessionKey($course);

        if ($request->boolean('remove')) {
            $request->session()->forget($key);

            return redirect()->route('checkout.show', $course)->with('info', 'Coupon removed.');
        }

        $data = $request->validate(['code' => ['required', 'string', 'max:40']]);

        try {
            $coupon = $this->pricing->validateCoupon($data['code'], $course, $request->user());
        } catch (CouponException $e) {
            return redirect()->route('checkout.show', $course)->withErrors(['code' => $e->getMessage()])->withInput();
        }

        $request->session()->put($key, $coupon->code);

        return redirect()->route('checkout.show', $course)->with('success', 'Coupon applied.');
    }

    public function store(ChooseGatewayRequest $request, Course $course)
    {
        abort_unless($course->is_published, 404);
        $user = $request->user();

        if ($this->checkout->hasActiveEnrollment($user, $course)) {
            return redirect()->route('dashboard.course', $course)->with('info', 'You already have premium access to this course.');
        }

        // Amounts are always recomputed here; nothing price-related is read from the request.
        $quote = $this->quote($request, $course);
        $order = $this->checkout->createOrder($user, $course, $quote);

        if ($quote->isFree()) {
            $this->checkout->completeFree($order);
            $request->session()->forget($this->sessionKey($course));

            return redirect()->route('orders.show', $order);
        }

        $gateway = $request->gateway();
        if (! $gateway) {
            return redirect()->route('checkout.show', $course)->withErrors(['gateway' => 'Choose a payment method.']);
        }

        try {
            $url = $this->checkout->beginPayment($order, $gateway);
        } catch (GatewayException $e) {
            return redirect()->route('orders.show', $order)->with('error', $this->safeMessage($e));
        }

        return redirect()->away($url);
    }

    private function quote(Request $request, Course $course)
    {
        $key = $this->sessionKey($course);
        try {
            return $this->pricing->quote($course, $request->session()->get($key), $request->user());
        } catch (CouponException $e) {
            $request->session()->forget($key);
            $request->session()->flash('error', $e->getMessage());

            return $this->pricing->quote($course);
        }
    }

    private function sessionKey(Course $course): string
    {
        return 'checkout.coupon.'.$course->id;
    }

    private function safeMessage(GatewayException $e): string
    {
        return 'We could not start that payment. Please try again or choose another method.';
    }
}
