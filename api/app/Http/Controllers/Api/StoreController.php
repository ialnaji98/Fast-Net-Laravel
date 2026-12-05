<?php

namespace App\Http\Controllers\Api;

use App\Helpers\DateHelper as D;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class StoreController extends BaseApiController
{
    // GET /store/catalog
    public function catalog()
    {
        $cats = DB::table('card_categories')
            ->where('active', 1)
            ->where('store_enabled', 1)
            ->whereNotNull('store_price')
            ->get(['id', 'name', 'store_price']);

        $catIds = $cats->pluck('id')->all();
        $stocks = $catIds
            ? DB::table('isp_cards')
                ->whereIn('category_id', $catIds)
                ->where('status', 'available')
                ->selectRaw('category_id, count(*) as qty')
                ->groupBy('category_id')
                ->pluck('qty', 'category_id')
            : collect();

        $result = $cats->map(fn($c) => [
            'id'          => $c->id,
            'name'        => $c->name,
            'store_price' => (float) $c->store_price,
            'available'   => (int) ($stocks[$c->id] ?? 0),
        ])->filter(fn($c) => $c['available'] > 0)->values();

        return response()->json(['items' => $result]);
    }

    // GET /store/palpay/catalog
    public function palPayCatalog()
    {
        $batchIds = DB::table('card_batches')
            ->where('destination', 'palpay_store')
            ->pluck('id');

        if ($batchIds->isEmpty()) {
            return response()->json(['items' => [], 'theme' => 'purple']);
        }

        $rows = DB::table('isp_cards as ic')
            ->join('card_categories as cc', 'cc.id', '=', 'ic.category_id')
            ->whereIn('ic.batch_id', $batchIds)
            ->where('ic.status', 'available')
            ->where('cc.active', 1)
            ->where('cc.palpay_enabled', 1)
            ->selectRaw('cc.id, cc.name, COALESCE(cc.store_price, cc.price) as store_price, cc.speed, count(*) as qty')
            ->groupBy('cc.id', 'cc.name', 'cc.store_price', 'cc.price', 'cc.speed')
            ->orderBy('cc.name')
            ->get();

        $result = $rows->map(fn($r) => [
            'id'          => $r->id,
            'name'        => $r->name,
            'speed'       => $r->speed,
            'store_price' => $r->store_price !== null ? (float) $r->store_price : null,
            'available'   => (int) $r->qty,
        ])->values();

        $theme = DB::table('settings')->where('key', 'palpay_theme')->value('value') ?? 'purple';

        return response()->json(['items' => $result, 'theme' => $theme]);
    }

    // POST /store/palpay/orders
    public function palPayCreateOrder(Request $request)
    {
        $request->validate([
            'mobile'         => 'required|string|min:8|max:15',
            'items'          => 'required|array|min:1',
            'items.*.cat_id' => 'required|integer',
            'items.*.qty'    => 'required|integer|min:1|max:5',
        ]);

        $mobile   = preg_replace('/\s+/', '', $this->str($request->mobile, 15));
        $batchIds = DB::table('card_batches')->where('destination', 'palpay_store')->pluck('id');

        if ($batchIds->isEmpty()) {
            return response()->json(['error' => 'لا توجد بطاقات متاحة.'], 422);
        }

        $orderItems = [];
        $total = 0.0;

        foreach ($request->items as $item) {
            $cat = DB::table('card_categories')
                ->where('id', (int) $item['cat_id'])
                ->where('active', 1)
                ->first(['id', 'name', 'price', 'store_price']);

            if (!$cat) {
                return response()->json(['error' => 'فئة بطاقة غير صالحة.'], 422);
            }

            $qty = (int) $item['qty'];
            $available = DB::table('isp_cards')
                ->where('category_id', $cat->id)
                ->whereIn('batch_id', $batchIds)
                ->where('status', 'available')
                ->count();

            if ($available < $qty) {
                return response()->json([
                    'error' => "الكمية المطلوبة من \"{$cat->name}\" غير متوفرة. المتاح: {$available}"
                ], 422);
            }

            $unitPrice = (float) ($cat->store_price ?? $cat->price ?? 0);
            $orderItems[] = ['cat_id' => $cat->id, 'cat_name' => $cat->name, 'qty' => $qty, 'unit_price' => $unitPrice];
            $total += $qty * $unitPrice;
        }

        $otp   = str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT);
        $token = Str::random(48);
        $now   = D::now();
        $ref   = 'ORD-' . date('Ymd') . date('His') . '-' . strtoupper(substr($token, 0, 4));

        $orderId = DB::table('store_orders')->insertGetId([
            'token'          => $token,
            'source'         => 'palpay',
            'mobile'         => $mobile,
            'otp'            => hash('sha256', $otp),
            'otp_expires_at' => $now + 600000,
            'otp_attempts'   => 0,
            'status'         => 'pending_otp',
            'total'          => $total,
            'created_at'     => $now,
            'completed_at'   => null,
        ]);

        foreach ($orderItems as $oi) {
            DB::table('store_order_items')->insert([
                'order_id'    => $orderId,
                'card_cat_id' => $oi['cat_id'],
                'cat_name'    => $oi['cat_name'],
                'quantity'    => $oi['qty'],
                'unit_price'  => $oi['unit_price'],
            ]);
        }

        $this->sendOtp($mobile, $otp);

        return response()->json([
            'token'         => $token,
            'order_ref'     => $ref,
            'expires_at'    => $now + 600000,
            'total'         => $total,
            'mobile_masked' => substr($mobile, 0, 4) . '***' . substr($mobile, -2),
        ]);
    }

    // POST /store/palpay/orders/{token}/verify
    public function palPayVerifyOtp(Request $request, string $token)
    {
        $request->validate(['otp' => 'required|string|size:5']);

        $order = DB::table('store_orders')->where('token', $token)->first();
        if (!$order) return response()->json(['error' => 'طلب غير موجود.'], 404);
        if ($order->status === 'completed') return response()->json(['error' => 'هذا الطلب مكتمل بالفعل.'], 422);
        if ($order->status !== 'pending_otp') return response()->json(['error' => 'انتهت صلاحية هذا الطلب.'], 422);
        if (D::now() > $order->otp_expires_at) {
            DB::table('store_orders')->where('id', $order->id)->update(['status' => 'expired']);
            return response()->json(['error' => 'انتهت صلاحية رمز التحقق. أنشئ طلباً جديداً.'], 422);
        }
        if ($order->otp_attempts >= 5) {
            DB::table('store_orders')->where('id', $order->id)->update(['status' => 'failed']);
            return response()->json(['error' => 'تجاوزت الحد الأقصى للمحاولات.'], 422);
        }
        if (!hash_equals($order->otp, hash('sha256', trim($request->otp)))) {
            DB::table('store_orders')->where('id', $order->id)
                ->update(['otp_attempts' => $order->otp_attempts + 1]);
            return response()->json([
                'error' => 'رمز التحقق غير صحيح. المحاولات المتبقية: ' . (5 - $order->otp_attempts - 1)
            ], 422);
        }

        $batchIds = DB::table('card_batches')->where('destination', 'palpay_store')->pluck('id');

        try {
            $cards = DB::transaction(function () use ($order, $batchIds) {
                $items    = DB::table('store_order_items')->where('order_id', $order->id)->get();
                $allCards = [];

                foreach ($items as $item) {
                    $picked = DB::table('isp_cards')
                        ->where('category_id', $item->card_cat_id)
                        ->whereIn('batch_id', $batchIds)
                        ->where('status', 'available')
                        ->limit($item->quantity)
                        ->lockForUpdate()
                        ->get(['id', 'username', 'password']);

                    if ($picked->count() < $item->quantity) {
                        throw new \RuntimeException("نفذت الكمية من {$item->cat_name}. تواصل مع الدعم.");
                    }

                    foreach ($picked as $card) {
                        DB::table('isp_cards')->where('id', $card->id)->update(['status' => 'used']);
                        DB::table('store_order_cards')->insert([
                            'order_id' => $order->id,
                            'card_id'  => $card->id,
                            'cat_name' => $item->cat_name,
                            'username' => $card->username,
                            'password' => $card->password,
                        ]);
                        $allCards[] = ['cat_name' => $item->cat_name, 'username' => $card->username, 'password' => $card->password];
                    }
                }

                DB::table('store_orders')->where('id', $order->id)->update([
                    'status'       => 'completed',
                    'completed_at' => D::now(),
                ]);

                return $allCards;
            });
        } catch (\RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        // Check stock thresholds and notify after transaction
        $items = DB::table('store_order_items')->where('order_id', $order->id)->get();
        $this->checkPalPayStockAlerts($items, $batchIds);

        return response()->json(['cards' => $cards, 'total' => (float) $order->total]);
    }

    // POST /store/palpay/lookup
    public function palPayLookup(Request $request)
    {
        $request->validate([
            'mobile' => 'required|string|min:8|max:15',
            'otp'    => 'required|string|min:4|max:12',
        ]);

        $mobile = preg_replace('/\s+/', '', $this->str($request->mobile, 15));
        $otp    = trim($request->otp);

        $orders = DB::table('store_orders')
            ->where('mobile', $mobile)
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        $found = null;
        foreach ($orders as $ord) {
            if ($ord->otp && hash_equals($ord->otp, hash('sha256', $otp))) {
                $found = $ord;
                break;
            }
        }

        if (!$found) {
            return response()->json(['error' => 'لم يتم العثور على طلب مطابق. تحقق من رقم الجوال والرمز.'], 404);
        }

        $data = [
            'status' => $found->status,
            'total'  => (float) $found->total,
            'mobile' => substr($found->mobile, 0, 4) . '***' . substr($found->mobile, -2),
        ];

        if ($found->status === 'completed') {
            $data['cards'] = DB::table('store_order_cards')
                ->where('order_id', $found->id)
                ->get(['cat_name', 'username', 'password']);
        }

        return response()->json($data);
    }

    // POST /store/palpay/orders/{token}/resend
    public function palPayResendOtp(string $token)
    {
        $order = DB::table('store_orders')->where('token', $token)->first();
        if (!$order || $order->status !== 'pending_otp') {
            return response()->json(['error' => 'غير متاح.'], 422);
        }

        $otp = str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT);
        $exp = D::now() + 600000;
        DB::table('store_orders')->where('id', $order->id)->update([
            'otp'            => hash('sha256', $otp),
            'otp_expires_at' => $exp,
            'otp_attempts'   => 0,
        ]);

        $this->sendOtp($order->mobile, $otp);
        return response()->json(['expires_at' => $exp]);
    }

    // POST /store/orders
    public function createOrder(Request $request)
    {
        $request->validate([
            'mobile'           => 'required|string|min:8|max:15',
            'items'            => 'required|array|min:1|max:10',
            'items.*.cat_id'   => 'required|integer',
            'items.*.qty'      => 'required|integer|min:1|max:200',
        ]);

        $mobile = preg_replace('/\s+/', '', $this->str($request->mobile, 15));
        $items  = $request->items;

        $orderItems = [];
        $total = 0.0;

        foreach ($items as $item) {
            $cat = DB::table('card_categories')
                ->where('id', (int) $item['cat_id'])
                ->where('active', 1)
                ->where('store_enabled', 1)
                ->whereNotNull('store_price')
                ->first();

            if (!$cat) {
                return response()->json(['error' => 'فئة بطاقة غير صالحة.'], 422);
            }

            $qty = (int) $item['qty'];
            $available = DB::table('isp_cards')
                ->where('category_id', $cat->id)
                ->where('status', 'available')
                ->count();

            if ($available < $qty) {
                return response()->json([
                    'error' => "الكمية المطلوبة من \"{$cat->name}\" غير متوفرة. المتاح: {$available}"
                ], 422);
            }

            $orderItems[] = [
                'cat_id'     => $cat->id,
                'cat_name'   => $cat->name,
                'qty'        => $qty,
                'unit_price' => (float) $cat->store_price,
            ];
            $total += $qty * (float) $cat->store_price;
        }

        $otp     = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $token   = Str::random(48);
        $expires = D::now() + 600000; // 10 minutes
        $now     = D::now();

        $orderId = DB::table('store_orders')->insertGetId([
            'token'          => $token,
            'mobile'         => $mobile,
            'otp'            => hash('sha256', $otp),
            'otp_expires_at' => $expires,
            'otp_attempts'   => 0,
            'status'         => 'pending_otp',
            'total'          => $total,
            'created_at'     => $now,
            'completed_at'   => null,
        ]);

        foreach ($orderItems as $oi) {
            DB::table('store_order_items')->insert([
                'order_id'    => $orderId,
                'card_cat_id' => $oi['cat_id'],
                'cat_name'    => $oi['cat_name'],
                'quantity'    => $oi['qty'],
                'unit_price'  => $oi['unit_price'],
            ]);
        }

        $this->sendOtp($mobile, $otp);

        return response()->json([
            'token'      => $token,
            'expires_at' => $expires,
            'total'      => $total,
        ]);
    }

    // POST /store/orders/{token}/verify
    public function verifyOtp(Request $request, string $token)
    {
        $request->validate(['otp' => 'required|string|size:6']);

        $order = DB::table('store_orders')->where('token', $token)->first();

        if (!$order) {
            return response()->json(['error' => 'طلب غير موجود.'], 404);
        }
        if ($order->status === 'completed') {
            return response()->json(['error' => 'هذا الطلب مكتمل بالفعل.'], 422);
        }
        if ($order->status !== 'pending_otp') {
            return response()->json(['error' => 'انتهت صلاحية هذا الطلب. أنشئ طلباً جديداً.'], 422);
        }
        if (D::now() > $order->otp_expires_at) {
            DB::table('store_orders')->where('id', $order->id)->update(['status' => 'expired']);
            return response()->json(['error' => 'انتهت صلاحية رمز التحقق. أنشئ طلباً جديداً.'], 422);
        }
        if ($order->otp_attempts >= 5) {
            DB::table('store_orders')->where('id', $order->id)->update(['status' => 'failed']);
            return response()->json(['error' => 'تجاوزت الحد الأقصى للمحاولات.'], 422);
        }
        if (!hash_equals($order->otp, hash('sha256', trim($request->otp)))) {
            DB::table('store_orders')->where('id', $order->id)
                ->update(['otp_attempts' => $order->otp_attempts + 1]);
            $remaining = 5 - $order->otp_attempts - 1;
            return response()->json([
                'error' => "رمز التحقق غير صحيح. المحاولات المتبقية: {$remaining}"
            ], 422);
        }

        try {
            $cards = DB::transaction(function () use ($order) {
                $items = DB::table('store_order_items')->where('order_id', $order->id)->get();
                $allCards = [];

                foreach ($items as $item) {
                    $picked = DB::table('isp_cards')
                        ->where('category_id', $item->card_cat_id)
                        ->where('status', 'available')
                        ->limit($item->quantity)
                        ->lockForUpdate()
                        ->get(['id', 'username', 'password']);

                    if ($picked->count() < $item->quantity) {
                        throw new \RuntimeException("نفذت الكمية من {$item->cat_name}. تواصل مع الدعم.");
                    }

                    foreach ($picked as $card) {
                        DB::table('isp_cards')->where('id', $card->id)->update(['status' => 'used']);
                        DB::table('store_order_cards')->insert([
                            'order_id' => $order->id,
                            'card_id'  => $card->id,
                            'cat_name' => $item->cat_name,
                            'username' => $card->username,
                            'password' => $card->password,
                        ]);
                        $allCards[] = [
                            'cat_name' => $item->cat_name,
                            'username' => $card->username,
                            'password' => $card->password,
                        ];
                    }
                }

                DB::table('store_orders')->where('id', $order->id)->update([
                    'status'       => 'completed',
                    'completed_at' => D::now(),
                ]);

                return $allCards;
            });
        } catch (\RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json(['cards' => $cards, 'total' => (float) $order->total]);
    }

    // POST /store/orders/{token}/resend
    public function resendOtp(string $token)
    {
        $order = DB::table('store_orders')->where('token', $token)->first();
        if (!$order || $order->status !== 'pending_otp') {
            return response()->json(['error' => 'غير متاح.'], 422);
        }

        $otp     = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expires = D::now() + 600000;

        DB::table('store_orders')->where('id', $order->id)->update([
            'otp'            => hash('sha256', $otp),
            'otp_expires_at' => $expires,
            'otp_attempts'   => 0,
        ]);

        $this->sendOtp($order->mobile, $otp);
        return response()->json(['expires_at' => $expires]);
    }

    // GET /store/orders/{token}
    public function getOrder(string $token)
    {
        $order = DB::table('store_orders')->where('token', $token)->first();
        if (!$order) return response()->json(['error' => 'غير موجود.'], 404);

        $data = [
            'status'  => $order->status,
            'total'   => (float) $order->total,
            'mobile'  => substr($order->mobile, 0, 4) . '***' . substr($order->mobile, -2),
        ];

        if ($order->status === 'completed') {
            $data['cards'] = DB::table('store_order_cards')
                ->where('order_id', $order->id)
                ->get(['cat_name', 'username', 'password']);
        }

        return response()->json($data);
    }

    // GET /admin/store-orders  (admin only) — Jawwal store
    public function adminOrders(Request $request)
    {
        $this->requireAdmin();
        $page  = max(1, (int) $request->query('page', 1));
        $limit = 30;

        $q = DB::table('store_orders')->where(function ($q) {
            $q->where('source', 'jawwal')->orWhereNull('source');
        });
        if ($request->query('status')) $q->where('status', $request->query('status'));
        if ($request->query('q'))      $q->where('mobile', 'like', '%' . $request->query('q') . '%');

        $total = $q->count();
        $rows  = $q->orderByDesc('id')->offset(($page - 1) * $limit)->limit($limit)->get();

        $ids = $rows->pluck('id')->all();
        $itemsByOrder = $ids
            ? DB::table('store_order_items')->whereIn('order_id', $ids)
                ->get()->groupBy('order_id')
            : collect();

        $rows = $rows->map(fn($r) => array_merge((array) $r, [
            'items' => $itemsByOrder[$r->id] ?? [],
        ]));

        return response()->json(['rows' => $rows, 'total' => $total]);
    }

    // GET /admin/palpay-orders  (admin only)
    public function palPayAdminOrders(Request $request)
    {
        $this->requireAdmin();
        $page  = max(1, (int) $request->query('page', 1));
        $limit = 30;

        $q = DB::table('store_orders')->where('source', 'palpay');
        if ($request->query('status')) $q->where('status', $request->query('status'));
        if ($request->query('q'))      $q->where('mobile', 'like', '%' . $request->query('q') . '%');

        $total = $q->count();

        // Stats
        $stats = DB::table('store_orders')->where('source', 'palpay')
            ->selectRaw("count(*) as total_orders, sum(case when status='completed' then 1 else 0 end) as completed, sum(case when status='pending_otp' then 1 else 0 end) as pending, sum(case when status='completed' then total else 0 end) as revenue")
            ->first();

        $rows = (clone $q)->orderByDesc('id')->offset(($page - 1) * $limit)->limit($limit)->get();

        $ids = $rows->pluck('id')->all();
        $itemsByOrder = $ids
            ? DB::table('store_order_items')->whereIn('order_id', $ids)->get()->groupBy('order_id')
            : collect();
        $cardsByOrder = $ids
            ? DB::table('store_order_cards')->whereIn('order_id', $ids)->get()->groupBy('order_id')
            : collect();

        $rows = $rows->map(fn($r) => array_merge((array) $r, [
            'items' => ($itemsByOrder[$r->id] ?? collect())->values(),
            'cards' => ($cardsByOrder[$r->id] ?? collect())->values(),
        ]));

        return response()->json(['rows' => $rows, 'total' => $total, 'stats' => $stats]);
    }

    // GET /admin/palpay-catalog  — stock + enabled status
    public function palPayAdminCatalog()
    {
        $this->requireAdmin();

        $batchIds = DB::table('card_batches')->where('destination', 'palpay_store')->pluck('id');

        // All categories that ever had palpay_store cards
        $cats = DB::table('card_categories as cc')
            ->where('cc.active', 1)
            ->orderBy('cc.name')
            ->get(['cc.id', 'cc.name', 'cc.speed', 'cc.price', 'cc.store_price', 'cc.palpay_enabled']);

        $stocks = $batchIds->isNotEmpty()
            ? DB::table('isp_cards')
                ->whereIn('batch_id', $batchIds)
                ->where('status', 'available')
                ->selectRaw('category_id, count(*) as qty')
                ->groupBy('category_id')
                ->pluck('qty', 'category_id')
            : collect();

        $result = $cats
            ->filter(fn($c) => isset($stocks[$c->id]))   // only categories with palpay stock
            ->map(fn($c) => [
                'id'             => $c->id,
                'name'           => $c->name,
                'speed'          => $c->speed,
                'store_price'    => $c->store_price !== null ? (float) $c->store_price : (float) $c->price,
                'palpay_enabled' => (bool) ($c->palpay_enabled ?? true),
                'stock'          => (int) ($stocks[$c->id] ?? 0),
                'low_stock'      => ($stocks[$c->id] ?? 0) <= 200,
                'warn_stock'     => ($stocks[$c->id] ?? 0) > 200 && ($stocks[$c->id] ?? 0) <= 500,
            ])->values();

        $theme = DB::table('settings')->where('key', 'palpay_theme')->value('value') ?? 'purple';

        return response()->json(['items' => $result, 'theme' => $theme]);
    }

    // PATCH /admin/palpay-catalog/{id}/toggle
    public function palPayToggleCategory(int $id)
    {
        $this->requireAdmin();
        $cat = DB::table('card_categories')->where('id', $id)->first(['id', 'palpay_enabled']);
        if (!$cat) return response()->json(['error' => 'not found'], 404);
        $new = $cat->palpay_enabled ? 0 : 1;
        DB::table('card_categories')->where('id', $id)->update(['palpay_enabled' => $new]);
        return response()->json(['palpay_enabled' => (bool) $new]);
    }

    private function checkPalPayStockAlerts($items, $batchIds): void
    {
        $s      = DB::table('settings')->pluck('value', 'key');
        $token  = $s['telegram_bot_token']     ?? '';
        $chatId = $s['telegram_store_chat_id'] ?? $s['telegram_finance_chat_id'] ?? '';

        if (!$token || !$chatId) return;

        $tg = app(TelegramService::class);

        foreach ($items as $item) {
            $remaining = DB::table('isp_cards')
                ->where('category_id', $item->card_cat_id)
                ->whereIn('batch_id', $batchIds)
                ->where('status', 'available')
                ->count();

            $prevStock = $remaining + $item->quantity;

            // Critical: crossed 200
            if ($prevStock > 200 && $remaining <= 200) {
                $msg = "🔴 تحذير حرج — مخزون PalPay\n"
                     . "الفئة: {$item->cat_name}\n"
                     . "المتبقي: {$remaining} بطاقة\n"
                     . "⚠️ المخزون وصل إلى مستوى الخطر (≤200)";
                $tg->send($token, $chatId, $msg);
            }
            // Warning: crossed 500 (but not already in critical zone)
            elseif ($prevStock > 500 && $remaining <= 500) {
                $msg = "🟡 تنبيه مخزون — PalPay\n"
                     . "الفئة: {$item->cat_name}\n"
                     . "المتبقي: {$remaining} بطاقة\n"
                     . "المخزون وصل إلى مستوى التحذير (≤500)";
                $tg->send($token, $chatId, $msg);
            }
        }
    }

    private function sendOtp(string $mobile, string $otp): void
    {
        $msg = "رمز تحقق طلبك: {$otp} — صالح 10 دقائق. Fast Net Store";
        Log::info("[STORE OTP] {$mobile} → {$otp}");

        $url = config('services.sms_gateway.url');
        $key = config('services.sms_gateway.key');
        if (!$url) return;

        try {
            Http::timeout(8)->post($url, ['api_key' => $key, 'to' => $mobile, 'message' => $msg]);
        } catch (\Throwable $e) {
            Log::error("[STORE OTP] SMS failed: " . $e->getMessage());
        }
    }
}
