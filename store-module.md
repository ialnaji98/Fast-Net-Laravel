# Store Module — وحدة المتجر

## نظرة عامة

متجر عام يتيح للعملاء شراء بطاقات الإنترنت مباشرة بدون تسجيل دخول.
التحقق من الهوية يتم عبر OTP على رقم الجوال.
المتجر مستقل تماماً عن لوحة التحكم ولا يتطلب Sanctum token.

---

## المسار في النظام

```
spa/src/views/StoreView.vue               ← واجهة العميل (عامة)
spa/src/views/admin/StoreOrdersView.vue   ← لوحة إدارة الطلبات
api/app/Http/Controllers/Api/StoreController.php
```

---

## جداول قاعدة البيانات

### `store_orders`
| عمود | النوع | الوصف |
|------|-------|-------|
| id | bigint PK | |
| token | string(64) unique | رمز التتبع المرسل للعميل |
| mobile | string(20) | رقم جوال العميل |
| otp | string(64) | hash('sha256', $otp) — لا يُخزّن OTP نصياً |
| otp_expires_at | bigint | timestamp بالمللي ثانية (D::now() + 600000) |
| otp_attempts | tinyint | max 5 محاولات |
| status | string(20) | `pending_otp` \| `completed` \| `failed` \| `expired` |
| total | decimal(10,2) | إجمالي الطلب |
| created_at | bigint | timestamp |
| completed_at | bigint\|null | timestamp |

### `store_order_items`
| عمود | النوع | الوصف |
|------|-------|-------|
| id | bigint PK | |
| order_id | bigint | FK → store_orders |
| card_cat_id | bigint\|null | FK → card_categories |
| cat_name | string(100) | نسخة من اسم الفئة وقت الطلب |
| quantity | smallint | عدد البطاقات المطلوبة |
| unit_price | decimal(8,2) | السعر وقت الطلب |

### `store_order_cards`
| عمود | النوع | الوصف |
|------|-------|-------|
| id | bigint PK | |
| order_id | bigint | FK → store_orders |
| card_id | bigint\|null | FK → isp_cards |
| cat_name | string(100) | نسخة من اسم الفئة |
| username | string(100) | اسم مستخدم البطاقة |
| password | string(100) | كلمة مرور البطاقة |

---

## API Endpoints

جميعها **بدون مصادقة** (عامة) عدا admin endpoint:

| Method | URI | الوظيفة | Throttle |
|--------|-----|---------|----------|
| GET | `/api/store/catalog` | قائمة الفئات المتاحة في المتجر | — |
| POST | `/api/store/orders` | إنشاء طلب + إرسال OTP | 10/10 min |
| POST | `/api/store/orders/{token}/verify` | التحقق من OTP + تسليم البطاقات | 15/5 min |
| POST | `/api/store/orders/{token}/resend` | إعادة إرسال OTP | 5/10 min |
| GET | `/api/store/orders/{token}` | عرض حالة طلب | — |
| GET | `/api/admin/store-orders` | قائمة الطلبات (admin) | Sanctum |

---

## تفاصيل كل Endpoint

### GET /store/catalog
يُرجع فقط الفئات التي:
- `active = 1` AND `store_enabled = 1` AND `store_price IS NOT NULL`
- متاح منها على الأقل بطاقة واحدة (`isp_cards.status = 'available'`)

```json
{
  "items": [
    { "id": 1, "name": "باقة شهرية", "store_price": 25.00, "available": 143 }
  ]
}
```

### POST /store/orders
**Body:**
```json
{
  "mobile": "0599123456",
  "items": [
    { "cat_id": 1, "qty": 2 }
  ]
}
```
**Validation:** mobile(8-15)، items array(1-10)، qty(1-200)
يتحقق من توفر الكمية قبل الإنشاء.

**Response:**
```json
{ "token": "<48 char random>", "expires_at": 1234567890000, "total": 50.00 }
```

### POST /store/orders/{token}/verify
**Body:** `{ "otp": "123456" }`

داخل `DB::transaction` مع `lockForUpdate()`:
- يحجز البطاقات ويغيّر `isp_cards.status` إلى `used`
- يسجّل البطاقات في `store_order_cards`
- يحدّث الطلب إلى `completed`

**Response عند النجاح:**
```json
{
  "cards": [
    { "cat_name": "باقة شهرية", "username": "user1", "password": "pass1" }
  ],
  "total": 50.00
}
```

### GET /store/orders/{token}
إذا `status = completed` يُرجع البطاقات أيضاً.
الجوال يُعاد masked: `0599***56`

---

## منطق الـ OTP

```
OTP = random 6-digit string (zero-padded)
يُخزّن: hash('sha256', $otp)
مدة الصلاحية: 10 دقائق (600,000 ms)
max محاولات: 5
إعادة الإرسال: تُصفّر otp_attempts وتجدد otp_expires_at
إرسال SMS: config('services.sms_gateway.url/key') — اختياري (يُسجّل في Log إن لم يكن مضبوطاً)
```

**حالات فشل الـ OTP:**
- طلب غير موجود → 404
- الطلب مكتمل بالفعل → 422
- status ≠ pending_otp → 422
- انتهى وقت OTP → يُغيّر status إلى `expired` → 422
- تجاوز 5 محاولات → يُغيّر status إلى `failed` → 422
- OTP خاطئ → يزيد otp_attempts، يُرجع عدد المحاولات المتبقية → 422

---

## واجهة المتجر (StoreView.vue)

### خصائص تقنية
- **مستقلة كلياً** عن AppShell — لا تستخدم `useApi()` composable
- HTTP client خاص: `apiFetch()` بـ plain `fetch` (بدون bearer token)
- CSS مستقل — ألوان ثابتة (`#1381c2`) لا CSS variables
- RTL كامل

### مراحل الواجهة (3 steps)
```
step 1: اختيار البطاقات + إدخال الجوال
step 2: إدخال OTP (6 خانات منفصلة + timer)
step 3: عرض البطاقات المُسلَّمة + نسخ + طباعة
```

### المكونات الرئيسية
- `cart` = `ref({})` — map من cat_id إلى qty
- `cartTotal` computed من selectedItems
- OTP inputs: 6 refs منفصلة + paste handler + backspace handler
- Timer: `setInterval` يُنظَّف في `onUnmounted`
- `groupedCards` computed تجمع البطاقات بالفئة

---

## لوحة Admin (StoreOrdersView.vue)

- فلتر بـ status (pending_otp / completed / failed / expired)
- pagination بـ "تحميل المزيد" (30 صف / صفحة)
- يعرض: الجوال، التاريخ، تفاصيل الأصناف، الحالة، الإجمالي
- زر مباشر لفتح المتجر في تبويب جديد

---

## card_categories — الحقول المرتبطة بالمتجر

| الحقل | الوصف |
|-------|-------|
| `store_enabled` | boolean — هل الفئة متاحة في المتجر |
| `store_price` | decimal — سعر البيع للعميل (قد يختلف عن `price`) |

> إذا أردت تفعيل فئة في المتجر: `store_enabled = 1` + `store_price` محدد.

---

## نقاط مهمة للتطوير

1. **Race condition محمية** — `lockForUpdate()` داخل transaction يمنع تسليم بطاقة لطلبين في وقت واحد.
2. **OTP لا يُخزّن نصياً** — `hash_equals` للمقارنة الآمنة.
3. **البطاقات تُسجَّل في `store_order_cards`** — لا يمكن الرجوع إليها من `isp_cards` مباشرة بعد تغيير status إلى `used`.
4. **SMS اختياري** — النظام يعمل بدون SMS gateway (يسجّل في Log فقط).
5. **الجوال masked في GET order** — `substr(0,4) + '***' + substr(-2)`.
