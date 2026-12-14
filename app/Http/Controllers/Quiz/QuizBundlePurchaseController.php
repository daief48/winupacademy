<?php

namespace App\Http\Controllers\Quiz;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\QuizBundle;
use App\Models\Setting;
use App\Models\User;
use App\Services\AccessService;
use App\Services\Payments\GatewayManager;
use App\Services\Payments\ManualPaymentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Buy a quiz bundle (package): several paid quizzes for one price. Same manual-payment, no-login flow
 * as a single paid quiz (QuizPurchaseController) — a guest creates an inactive account, submits a
 * TrxID, and the admin's approval activates the account and unlocks EVERY quiz in the bundle.
 */
class QuizBundlePurchaseController extends Controller
{
    public function __construct(
        private readonly AccessService $access,
        private readonly GatewayManager $gateways,
        private readonly ManualPaymentService $manual,
    ) {}

    public function show(Request $request, QuizBundle $bundle)
    {
        abort_unless($bundle->is_published || $request->user()?->isAdmin(), 404);
        $bundle->load('quizzes:id,slug,title');
        abort_if($bundle->quizzes->isEmpty(), 404);

        $user = $request->user();
        if ($user && $this->ownsWholeBundle($user, $bundle)) {
            return redirect()->route('quizzes.index')->with('info', 'You already have access to every quiz in this package.');
        }

        return view('quizzes.bundle-buy', [
            'bundle' => $bundle,
            'isGuest' => ! $user,
            'methods' => $this->availableMethods(),
            'instructions' => Setting::get('payment.manual.instructions'),
        ]);
    }

    public function store(Request $request, QuizBundle $bundle)
    {
        abort_unless($bundle->is_published, 404);
        $bundle->load('quizzes:id');
        abort_if($bundle->quizzes->isEmpty(), 404);

        $user = $request->user();
        if ($user && $this->ownsWholeBundle($user, $bundle)) {
            return redirect()->route('quizzes.index')->with('info', 'You already have access to every quiz in this package.');
        }

        $methods = $this->availableMethods();
        abort_if($methods === [], 404);

        $rules = [
            'method' => ['required', Rule::in(array_keys($methods))],
            'sender_number' => ['required', 'string', 'max:20'],
            'trx_id' => ['required', 'string', 'max:30'],
        ];
        if (! $user) {
            $rules['name'] = ['required', 'string', 'max:120'];
            $rules['email'] = ['required', 'email', 'max:190'];
            $rules['phone'] = ['required', 'string', 'max:20', 'regex:/^(?:\+?88)?01[3-9]\d{8}$/'];
            $rules['password'] = ['required', 'string', 'min:6', 'max:255'];
        }
        $data = $request->validate($rules, ['phone.regex' => 'Enter a valid Bangladeshi mobile number, e.g. 01712345678.']);

        $gateway = $this->gateways->manualFromMethod($data['method']);
        abort_unless($gateway && $this->gateways->isAvailable($gateway), 404);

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
            'quiz_bundle_id' => $bundle->id,
            'course_id' => null,
            'quiz_id' => null,
            'buyer_phone' => $user ? null : $data['phone'],
            'subtotal' => $bundle->price,
            'discount' => 0,
            'total' => $bundle->price,
            'currency' => 'BDT',
            'status' => OrderStatus::Pending,
        ]);

        try {
            $this->manual->submit($order, $gateway, $data['sender_number'], $data['trx_id']);
        } catch (InvalidArgumentException $e) {
            $order->forceFill(['status' => OrderStatus::Cancelled])->save();

            return back()->withInput()->withErrors(['trx_id' => $e->getMessage()]);
        }

        return redirect()->route('quizzes.buy.pending', $order->order_number)
            ->with('success', 'Thank you! We received your payment details and will verify them shortly.');
    }

    /** True when the buyer already has access to every quiz in the bundle (so there is nothing to buy). */
    private function ownsWholeBundle(User $user, QuizBundle $bundle): bool
    {
        if ($user->isAdmin()) {
            return true;
        }
        if ($bundle->quizzes->isEmpty()) {
            return false;
        }
        foreach ($bundle->quizzes as $quiz) {
            if (! $this->access->hasQuizAccess($user, $quiz)) {
                return false;
            }
        }

        return true;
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
