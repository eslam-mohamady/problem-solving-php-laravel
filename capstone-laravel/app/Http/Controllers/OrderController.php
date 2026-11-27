<?php
// كنترولر رفيع: كل الشغل في OrderService — الكنترولر بس بيستقبل ويرد
namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Wallet;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    // POST /api/orders — الهيدر Idempotency-Key فيه مفتاح الطلب
    public function store(Request $request, OrderService $orders)
    {
        $data = $request->validate([
            'wallet_id' => 'required|integer|exists:wallets,id',
            'item' => 'required|string',
            'qty' => 'required|integer|min:1',
        ]);

        // لو العميل مبعتش الهيدر: مفتاح عشوائي لكل طلب (مفيش منع تكرار من غير مفتاح واضح)
        $key = $request->header('Idempotency-Key') ?: (string) \Illuminate\Support\Str::uuid();

        $message = $orders->placeOrder($key, $data['wallet_id'], $data['item'], $data['qty']);
        $status = str_starts_with($message, 'تم:') ? 201 : 200;

        return response()->json(['message' => $message], $status);
    }

    // GET /api/orders?after=0 — صفحة الطلبات بـ keyset pagination
    public function index(Request $request)
    {
        return Order::page($request->integer('after') ?: null, 10);
    }
}
