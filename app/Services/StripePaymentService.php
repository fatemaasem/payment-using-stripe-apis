<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Interfaces\PaymentGatewayInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class StripePaymentService extends BasePaymentService implements PaymentGatewayInterface
{
    protected mixed $api_key;

    public function __construct()
    {
        $this->base_url = env("STRIPE_BASE_URL", "https://api.stripe.com");
        $this->api_key = env("STRIPE_SECRET_KEY");
        $this->header = [
            'Accept' => 'application/json',
            'Content-Type' => 'application/x-www-form-urlencoded',
            'Authorization' => 'Bearer ' . $this->api_key,
        ];
    }

    /**
     * إنشاء جلسة الدفع بناءً على السلة الحالية
     */
    public function sendPayment(Request $request): array
    {
        $user = $request->user();

        // الحصول على سلة المستخدم
        $cart = Cart::with('items.product')->where('user_id', $user->id)->first();

        if (!$cart || $cart->items->isEmpty()) {
            return ['success' => false, 'message' => 'Cart is empty'];
        }

        // حساب المجموع الكلي
        $total = $cart->items->sum(fn($item) => $item->quantity * $item->product->price);

        // إنشاء طلب بالحالة pending
        $order = Order::create([
            'user_id' => $user->id,
            'total_amount' => $total,
            'status' => 'pending',
        ]);

        // تجهيز بيانات الدفع بناءً على السلة
        $data = $this->formatCartData($cart, $request);

        // إرسال الطلب إلى Stripe لإنشاء session
        $response = Http::withHeaders($this->header)
            ->asForm()
            ->post($this->base_url . '/v1/checkout/sessions', $data);

        if ($response->successful()) {
            $session = $response->json();

            // حفظ session id داخل الطلب
            $order->update(['payment_id' => $session['id']]);

            return [
                'success' => true,
                'url' => $session['url'],
                'order_id' => $order->id,
            ];
        }

        return ['success' => false, 'url' => route('payment.failed')];
    }

    /**
     * معالجة الرد بعد الدفع (Callback)
     */
    public function callBack(Request $request): bool
    {
        $session_id = $request->get('session_id');

        $response = Http::withHeaders($this->header)
            ->get($this->base_url . '/v1/checkout/sessions/' . $session_id);

        $session = $response->json();

        Storage::put('stripe_callback.json', json_encode([
            'callback_request' => $request->all(),
            'stripe_response' => $session,
        ]));

        $order = Order::where('payment_id', $session_id)->first();

        if (!$order) return false;

        // نستخدم transaction لضمان التكامل
        DB::beginTransaction();

        try {
            if (isset($session['payment_status']) && $session['payment_status'] === 'paid') {
                $order->update(['status' => 'paid']);

                $this->createOrderItems($order);

                // تفريغ السلة
                if ($order->user && $order->user->cart) {
                    $order->user->cart->items()->delete();
                }

                DB::commit();
                return true;
            } else {
                $order->update(['status' => 'failed']);
                DB::commit();
            }
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Payment callback failed: ' . $e->getMessage());
        }

        return false;
    }

    /**
     * تجهيز بيانات Stripe Checkout بناءً على عناصر السلة
     */
    private function formatCartData(Cart $cart, Request $request): array
    {
        $line_items = [];

        foreach ($cart->items as $item) {
            $line_items[] = [
                "price_data" => [
                    "currency" => "egp", // يمكنك تغييره لـ egp لو مدعوم في حسابك
                    "product_data" => [
                        "name" => $item->product->name,
                        "description" => $item->product->description,
                    ],
                    "unit_amount" => intval($item->product->price * 100),
                ],
                "quantity" => $item->quantity,
            ];
        }

        return [
            "success_url" => $request->getSchemeAndHttpHost() . '/api/payment/callback?session_id={CHECKOUT_SESSION_ID}',
            "cancel_url" => $request->getSchemeAndHttpHost() . '/payment/failed',
            "line_items" => $line_items,
            "mode" => "payment",
        ];
    }

    /**
     * إنشاء عناصر الطلب (order_items) من السلة
     */
    private function createOrderItems(Order $order): void
    {
        $cart = $order->user->cart()->with('items.product')->first();
Log::info("successs1");
        if (!$cart) {
            return;
        }
        Log::info("successs2");
        foreach ($cart->items as $item) {
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $item->product_id,
                'quantity' => $item->quantity,
                'unit_price' => $item->product->price,
            ]);
        }
    }
}
