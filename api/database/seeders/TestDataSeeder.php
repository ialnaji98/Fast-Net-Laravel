<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\CardBatch;
use App\Models\CardPurchase;
use App\Models\CardSale;
use App\Models\Department;
use App\Models\Distributor;
use App\Models\Expense;
use App\Models\GeneralPurchase;
use App\Models\GeneralSale;
use App\Models\InventoryItem;
use App\Models\IspCard;
use App\Models\Leave;
use App\Models\Role;
use App\Models\Salary;
use App\Models\Subscriber;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TestDataSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('distributors')->count() > 0) {
            $this->command->info('Test data already exists — skipping TestDataSeeder.');
            return;
        }

        $now     = (int)(microtime(true) * 1000);
        $adminId = DB::table('users')->where('role', 'admin')->value('id');

        // ── 1. Departments (6) ───────────────────────────────────────
        Department::factory()->count(6)->create();
        $deptIds = Department::orderBy('id')->pluck('id')->toArray();
        $this->command->info('✓ Departments: ' . count($deptIds));

        // ── 2. Roles (5) ─────────────────────────────────────────────
        Role::factory()->count(5)->create();
        $roleIds = Role::pluck('id')->toArray();
        $this->command->info('✓ Roles: ' . count($roleIds));

        // ── 3. Employees (25) ────────────────────────────────────────
        User::factory()->count(25)->employee()->state(function () use ($deptIds, $roleIds) {
            return [
                'department_id' => $deptIds[array_rand($deptIds)],
                'role_id'       => $roleIds[array_rand($roleIds)],
            ];
        })->create();
        $empIds = User::where('role', 'employee')->pluck('id')->toArray();
        $this->command->info('✓ Employees: ' . count($empIds));

        // ── 4. Distributors (8) ──────────────────────────────────────
        Distributor::factory()->count(8)->create();
        $distIds = Distributor::pluck('id')->toArray();
        $this->command->info('✓ Distributors: ' . count($distIds));

        // ── 5. Card purchases — fixed qty to control stock ───────────
        // Load categories from SettingsSeeder
        $cats = DB::table('card_categories')->orderBy('id')->get(['id', 'price', 'sheet_size'])->toArray();
        if (empty($cats)) {
            $this->command->warn('No card categories — skipping card data.');
        } else {
            $stockQty = [];  // catId => remaining qty

            // Allocations per category: [purchaseQty, saleSheets × perSale, numberOfSales, sheetPriceRange]
            $alloc = [
                0 => ['purchaseQty' => 300, 'saleSheets' => 1,   'nSales' => 15, 'priceRange' => [105, 115]],
                1 => ['purchaseQty' => 150, 'saleSheets' => 1,   'nSales' => 8,  'priceRange' => [260, 290]],
                2 => ['purchaseQty' => 100, 'saleSheets' => 1,   'nSales' => 6,  'priceRange' => [240, 260]],
                3 => ['purchaseQty' => 50,  'saleSheets' => 1,   'nSales' => 4,  'priceRange' => [380, 420]],
            ];

            $allPurchaseRows = [];
            $allSaleRows     = [];
            $stockMovements  = [];

            foreach ($cats as $i => $cat) {
                $a         = $alloc[$i] ?? ['purchaseQty' => 60, 'saleSheets' => 1, 'nSales' => 3, 'priceRange' => [100, 120]];
                $catId     = $cat->id;
                $faceValue = (float)$cat->price;
                $sheetSize = max(1, (int)$cat->sheet_size);
                $pct       = 40.0;

                // --- Purchases: 4 purchases per category ---
                $totalPurchased = 0;
                for ($p = 0; $p < 4; $p++) {
                    $qty    = $a['purchaseQty'];
                    $unit   = round($faceValue * 0.6, 2);
                    $dAgo   = rand(10, 90);
                    $row    = CardPurchase::factory()
                        ->forCategory($catId, $qty, $unit)
                        ->make()
                        ->getAttributes();
                    $row['day']        = date('Y-m-d', time() - $dAgo * 86400);
                    $row['created_at'] = (int)((time() - $dAgo * 86400 + rand(-3600, 0)) * 1000);
                    $allPurchaseRows[] = $row;
                    $totalPurchased   += $qty;
                }

                // --- Sales: nSales per category ---
                $totalSold = 0;
                for ($s = 0; $s < $a['nSales']; $s++) {
                    $sheets     = $a['saleSheets'] + (rand(0, 1) ? 0.5 : 0);
                    $qty        = (int)ceil($sheets * $sheetSize);
                    $sheetPrice = rand($a['priceRange'][0] * 100, $a['priceRange'][1] * 100) / 100;
                    $net        = round($sheets * $sheetPrice, 2);
                    $cost       = round($qty * $faceValue * $pct / 100, 2);
                    $profit     = round($net - $cost, 2);
                    $dAgo       = rand(1, 85);
                    $distId     = $distIds[array_rand($distIds)];

                    $allSaleRows[] = [
                        'user_id'            => $adminId,
                        'category_id'        => $catId,
                        'distributor_id'     => $distId,
                        'day'                => date('Y-m-d', time() - $dAgo * 86400),
                        'qty'                => $qty,
                        'sheets'             => $sheets,
                        'sheet_price'        => $sheetPrice,
                        'face_value'         => $faceValue,
                        'provider_share_pct' => $pct,
                        'net'                => $net,
                        'provider_cost'      => $cost,
                        'gross_profit'       => $profit,
                        'note'               => '',
                        'created_at'         => (int)((time() - $dAgo * 86400 + rand(-3600, 0)) * 1000),
                    ];
                    $totalSold += $qty;
                }

                $stockQty[$catId] = max(0, $totalPurchased - $totalSold);
            }

            // Bulk insert purchases
            DB::table('card_purchases')->insert($allPurchaseRows);
            $purchaseIds = DB::table('card_purchases')->orderBy('id')->pluck('id', 'id')->toArray();
            $this->command->info('✓ Card purchases: ' . count($purchaseIds));

            // Bulk insert sales
            DB::table('card_sales')->insert($allSaleRows);
            $saleIds = DB::table('card_sales')->orderBy('id')->pluck('id', 'id')->toArray();
            $this->command->info('✓ Card sales: ' . count($saleIds));

            // Set card stock
            foreach ($stockQty as $catId => $qty) {
                DB::table('card_stock')->upsert(
                    [['category_id' => $catId, 'qty' => $qty]],
                    ['category_id'], ['qty']
                );
            }

            // Stock movements: one per purchase + one per sale
            foreach (DB::table('card_purchases')->get(['id', 'category_id', 'qty', 'created_at']) as $p) {
                $stockMovements[] = ['category_id' => $p->category_id, 'kind' => 'in',  'qty' => $p->qty, 'ref_type' => 'purchase', 'ref_id' => $p->id, 'note' => 'شراء كروت', 'created_at' => $p->created_at];
            }
            foreach (DB::table('card_sales')->get(['id', 'category_id', 'qty', 'created_at']) as $s) {
                $stockMovements[] = ['category_id' => $s->category_id, 'kind' => 'out', 'qty' => $s->qty, 'ref_type' => 'sale',     'ref_id' => $s->id, 'note' => 'بيع',        'created_at' => $s->created_at];
            }
            DB::table('card_stock_movements')->insert($stockMovements);
            $this->command->info('✓ Stock movements: ' . count($stockMovements));

            // ── 6. ISP Card batches (3 batches × 80 cards) ──────────
            foreach ($cats as $i => $cat) {
                if ($i >= 3) break;
                $batchId = DB::table('card_batches')->insertGetId([
                    'file_name'          => 'batch_' . date('Ymd') . '_' . ($i + 1) . '.xlsx',
                    'category_id'        => $cat->id,
                    'imported_by'        => $adminId,
                    'card_count'         => 80,
                    'provider_share_pct' => 40.00,
                    'note'               => 'دفعة رقم ' . ($i + 1),
                    'created_at'         => $now - (($i + 1) * 20 * 86400000),
                ]);
                $ispRows = IspCard::factory()->count(80)->state([
                    'batch_id'    => $batchId,
                    'category_id' => $cat->id,
                ])->make()->map->getAttributes()->toArray();
                foreach (array_chunk($ispRows, 200) as $chunk) {
                    DB::table('isp_cards')->insert($chunk);
                }
            }
            $this->command->info('✓ ISP cards: ' . DB::table('isp_cards')->count());
        }

        // ── 7. Payment accounts (5) ─────────────────────────────────
        $payAccounts = [
            ['name' => 'جوال - الحساب الرئيسي', 'type' => 'jawwal', 'account_number' => '0599000001', 'holder_name' => 'فاست نت',          'notes' => '', 'active' => 1, 'created_at' => $now],
            ['name' => 'بنك فلسطين الرئيسي',    'type' => 'bank',   'account_number' => 'IL123456789', 'holder_name' => 'فاست نت للاتصالات','notes' => '', 'active' => 1, 'created_at' => $now],
            ['name' => 'واتساب بي - الدفع',      'type' => 'jawwal', 'account_number' => '0599000002', 'holder_name' => 'أحمد علي',          'notes' => '', 'active' => 1, 'created_at' => $now],
            ['name' => 'بنك القدس',              'type' => 'bank',   'account_number' => 'IL987654321', 'holder_name' => 'فاست نت',          'notes' => '', 'active' => 1, 'created_at' => $now],
            ['name' => 'نقدي - الصندوق',         'type' => 'cash',   'account_number' => '',            'holder_name' => '',                  'notes' => '', 'active' => 1, 'created_at' => $now],
        ];
        DB::table('payment_accounts')->insert($payAccounts);
        $this->command->info('✓ Payment accounts: ' . count($payAccounts));

        // ── 8. Subscribers (20) + 2 payments each ───────────────────
        Subscriber::factory()->count(20)->create();
        $subIds = Subscriber::pluck('id')->toArray();
        $subPayments = [];
        foreach ($subIds as $subId) {
            for ($m = 0; $m < 2; $m++) {
                $dAgo = rand($m * 25 + 1, $m * 25 + 25);
                $subPayments[] = [
                    'subscriber_id' => $subId,
                    'amount'        => fake()->randomElement([100, 150, 200, 250, 300, 350]),
                    'day'           => date('Y-m-d', time() - $dAgo * 86400),
                    'note'          => 'دفعة ' . ($m === 0 ? 'الشهر الحالي' : 'الشهر الماضي'),
                    'created_at'    => (int)((time() - $dAgo * 86400) * 1000),
                ];
            }
        }
        DB::table('subscriber_payments')->insert($subPayments);
        $this->command->info('✓ Subscribers: ' . count($subIds) . ' | Payments: ' . count($subPayments));

        // ── 9. Inventory items (12) ──────────────────────────────────
        InventoryItem::factory()->count(12)->create();
        $this->command->info('✓ Inventory items: 12');

        // ── 10. Attendance — 25 working days × all employees ────────
        // Collect Mon–Fri days for the past 7 weeks
        $workDays = [];
        $cursor   = strtotime('-49 days');
        while (count($workDays) < 25) {
            $dow = (int)date('N', $cursor);
            if ($dow <= 5) {
                $workDays[] = date('Y-m-d', $cursor);
            }
            $cursor += 86400;
        }

        $attendRows = [];
        foreach ($empIds as $empId) {
            foreach ($workDays as $day) {
                $base         = strtotime($day . ' 08:00:00') * 1000;
                $attendRows[] = [
                    'user_id'   => $empId,
                    'day'       => $day,
                    'check_in'  => $base + rand(0, 1800) * 1000,
                    'check_out' => $base + rand(28800, 36000) * 1000,
                    'note'      => '',
                    'edited'    => 0,
                ];
            }
        }
        foreach (array_chunk($attendRows, 500) as $chunk) {
            DB::table('attendance')->insert($chunk);
        }
        $this->command->info('✓ Attendance: ' . count($attendRows));

        // ── 11. Tasks (60) ───────────────────────────────────────────
        $taskRows = Task::factory()->count(60)->state(function () use ($empIds) {
            return ['user_id' => $empIds[array_rand($empIds)]];
        })->make()->map->getAttributes()->toArray();
        DB::table('tasks')->insert($taskRows);
        $this->command->info('✓ Tasks: ' . count($taskRows));

        // ── 12. Expenses (40) ────────────────────────────────────────
        Expense::factory()->count(40)->create();
        $this->command->info('✓ Expenses: 40');

        // ── 13. General sales (20) + purchases (15) ──────────────────
        GeneralSale::factory()->count(20)->create();
        GeneralPurchase::factory()->count(15)->create();
        $this->command->info('✓ General sales: 20 | purchases: 15');

        // ── 14. Leaves (25) ──────────────────────────────────────────
        $leaveRows = Leave::factory()->count(25)->state(function () use ($empIds) {
            return ['user_id' => $empIds[array_rand($empIds)]];
        })->make()->map->getAttributes()->toArray();
        DB::table('leaves')->insert($leaveRows);
        $this->command->info('✓ Leaves: ' . count($leaveRows));

        // ── 15. Salaries — 3 months × all employees ─────────────────
        $salaryRows = [];
        $months     = [
            date('Y-m', strtotime('-3 months')),
            date('Y-m', strtotime('-2 months')),
            date('Y-m', strtotime('-1 month')),
        ];
        foreach ($empIds as $empId) {
            $base = DB::table('users')->where('id', $empId)->value('base_salary') ?? 2000;
            foreach ($months as $month) {
                $row              = Salary::factory()->make()->getAttributes();
                $row['user_id']   = $empId;
                $row['month']     = $month;
                $row['base']      = (float)$base;
                $row['net']       = (float)$base + $row['overtime_pay'] + $row['bonus'] - $row['deductions'];
                $salaryRows[]     = $row;
            }
        }
        DB::table('salaries')->insert($salaryRows);
        $this->command->info('✓ Salaries: ' . count($salaryRows));

        // ── 16. Broadband subscribers (12) ──────────────────────────
        $bbSubs = [
            ['name'=>'أحمد محمد الكرمي',   'phone'=>'0599100001','address'=>'غزة - الرمال',          'package'=>'20 ميغا', 'price'=>150,'ip_address'=>'192.168.1.10','router_name'=>'Huawei HG8245H','router_username'=>'admin','router_password'=>'Admin@1234', 'wifi_ssid'=>'FastNet-Karmi',    'wifi_password'=>'karmi2024!',  'username'=>'ahmed.karmi',   'password'=>'ak@2024'],
            ['name'=>'محمد علي شبير',       'phone'=>'0599100002','address'=>'غزة - الشجاعية',        'package'=>'10 ميغا', 'price'=>100,'ip_address'=>'192.168.1.11','router_name'=>'TP-Link Archer','router_username'=>'admin','router_password'=>'tplink123',   'wifi_ssid'=>'Shabir-WiFi',     'wifi_password'=>'shabir1234',  'username'=>'moh.shabir',    'password'=>'ms#1234'],
            ['name'=>'سمير حسن أبو عمرو',  'phone'=>'0598200001','address'=>'غزة - تل الهوا',         'package'=>'50 ميغا', 'price'=>250,'ip_address'=>'192.168.1.12','router_name'=>'ZTE F660',      'router_username'=>'root',  'router_password'=>'zte@2024',    'wifi_ssid'=>'AbuAmro-Net',     'wifi_password'=>'amro@net24',  'username'=>'samir.amro',    'password'=>'sa2024$'],
            ['name'=>'خالد يوسف الغول',     'phone'=>'0599300002','address'=>'خانيونس - المنطقة الوسطى','package'=>'20 ميغا', 'price'=>150,'ip_address'=>'192.168.1.13','router_name'=>'Huawei B315',   'router_username'=>'admin','router_password'=>'ghoul123',   'wifi_ssid'=>'Ghoul-WiFi',      'wifi_password'=>'ghoul2024',   'username'=>'kh.ghoul',      'password'=>'kg@24'],
            ['name'=>'فاطمة إبراهيم حمدان', 'phone'=>'0597400003','address'=>'رفح - حي السلام',       'package'=>'10 ميغا', 'price'=>100,'ip_address'=>'192.168.1.14','router_name'=>'D-Link DIR-825','router_username'=>'admin','router_password'=>'dlink@2024', 'wifi_ssid'=>'Hamdan-Home',     'wifi_password'=>'hamdan2024',  'username'=>'f.hamdan',      'password'=>'fh2024!'],
            ['name'=>'عمر نصر المصري',      'phone'=>'0599500004','address'=>'غزة - النصر',            'package'=>'100 ميغا','price'=>400,'ip_address'=>'192.168.1.15','router_name'=>'Mikrotik RB750','router_username'=>'admin','router_password'=>'mikro!2024', 'wifi_ssid'=>'Masri-NET',       'wifi_password'=>'masri@2024',  'username'=>'omar.masri',    'password'=>'om@fast'],
            ['name'=>'رامي عبد الله سالم',  'phone'=>'0598600005','address'=>'غزة - الزيتون',          'package'=>'20 ميغا', 'price'=>150,'ip_address'=>'192.168.1.16','router_name'=>'Huawei HG8245H','router_username'=>'admin','router_password'=>'salem!123',  'wifi_ssid'=>'Salem-WiFi',      'wifi_password'=>'salem2024',   'username'=>'rami.salem',    'password'=>'rs#2024'],
            ['name'=>'نور أحمد العمري',     'phone'=>'0599700006','address'=>'غزة - المدينة',          'package'=>'10 ميغا', 'price'=>100,'ip_address'=>'192.168.1.17','router_name'=>'TP-Link WR940N','router_username'=>'admin','router_password'=>'tp!2024',   'wifi_ssid'=>'Omari-Home',      'wifi_password'=>'omari2024',   'username'=>'nour.omari',    'password'=>'no@2024'],
            ['name'=>'يوسف حمدي البلبيسي',  'phone'=>'0597800007','address'=>'خانيونس - الشوكة',       'package'=>'30 ميغا', 'price'=>200,'ip_address'=>'192.168.1.18','router_name'=>'ZTE ZXHN H108N','router_username'=>'admin','router_password'=>'balb@2024', 'wifi_ssid'=>'Balbisi-Net',     'wifi_password'=>'balbisi!24',  'username'=>'y.balbisi',     'password'=>'yb2024'],
            ['name'=>'مريم سعيد القاسم',    'phone'=>'0599900008','address'=>'دير البلح - المنصورة',   'package'=>'50 ميغا', 'price'=>250,'ip_address'=>'192.168.1.19','router_name'=>'Huawei B612',   'router_username'=>'admin','router_password'=>'qasim2024', 'wifi_ssid'=>'Qasim-WiFi',      'wifi_password'=>'qasim@24',    'username'=>'mariam.qasim',  'password'=>'mq@fast'],
            ['name'=>'إبراهيم محمد عودة',   'phone'=>'0598000009','address'=>'غزة - البريج',           'package'=>'20 ميغا', 'price'=>150,'ip_address'=>'192.168.1.20','router_name'=>'Mikrotik hAP',  'router_username'=>'admin','router_password'=>'odeh@2024', 'wifi_ssid'=>'Odeh-Network',    'wifi_password'=>'odeh2024!',   'username'=>'ibrahim.odeh',  'password'=>'io#2024'],
            ['name'=>'سارة وليد الحلبي',    'phone'=>'0599100010','address'=>'خانيونس - عبسان',        'package'=>'10 ميغا', 'price'=>100,'ip_address'=>'192.168.1.21','router_name'=>'D-Link DSL-224','router_username'=>'admin','router_password'=>'halabi123', 'wifi_ssid'=>'Halabi-WiFi',     'wifi_password'=>'halabi2024',  'username'=>'sara.halabi',   'password'=>'sh@24'],
        ];

        $today   = date('Y-m-d');
        $nowMs   = (int)(microtime(true) * 1000);
        $bbSubIds = [];

        foreach ($bbSubs as $i => $s) {
            $start   = date('Y-m-d', strtotime('-' . rand(3, 18) . ' months'));
            $expires = date('Y-m-d', strtotime($start . ' +' . rand(1, 6) . ' months'));
            $active  = $expires >= $today ? 1 : (rand(0, 3) > 0 ? 0 : 1);

            $bbSubIds[] = DB::table('bb_subscribers')->insertGetId([
                'name'            => $s['name'],
                'phone'           => $s['phone'],
                'address'         => $s['address'],
                'username'        => $s['username'],
                'password'        => $s['password'],
                'package'         => $s['package'],
                'price'           => $s['price'],
                'kind'            => 'broadband',
                'period'          => 'month',
                'start_date'      => $start,
                'expires_on'      => $expires,
                'ip_address'      => $s['ip_address'],
                'router_name'     => $s['router_name'],
                'router_username' => $s['router_username'],
                'router_password' => $s['router_password'],
                'wifi_ssid'       => $s['wifi_ssid'],
                'wifi_password'   => $s['wifi_password'],
                'notes'           => '',
                'active'          => $active,
                'created_at'      => $nowMs - ($i * 86400000),
            ]);
        }

        // Add 1–3 payments per subscriber
        $bbPayments = [];
        foreach ($bbSubIds as $j => $subId) {
            $sub = DB::table('bb_subscribers')->where('id', $subId)->first();
            $payCount = rand(1, 3);
            $cursor   = $sub->start_date;
            for ($p = 0; $p < $payCount; $p++) {
                $prev    = $cursor;
                $next    = date('Y-m-d', strtotime($cursor . ' +1 month'));
                $cursor  = $next;
                $payDay  = date('Y-m-d', strtotime($prev . ' -3 days'));
                $bbPayments[] = [
                    'subscriber_id' => $subId,
                    'amount'        => $sub->price,
                    'method'        => ['cash','jawwal','bank'][rand(0,2)],
                    'months'        => 1,
                    'period'        => 'month',
                    'prev_expires'  => $prev,
                    'new_expires'   => $next,
                    'day'           => $payDay,
                    'note'          => '',
                    'created_at'    => $nowMs - (($j + 1) * 86400000),
                ];
            }
        }
        DB::table('bb_payments')->insert($bbPayments);
        $this->command->info('✓ BB subscribers: ' . count($bbSubIds) . ' | payments: ' . count($bbPayments));

        $total = DB::table('users')->count()
            + DB::table('departments')->count()
            + DB::table('distributors')->count()
            + DB::table('card_sales')->count()
            + DB::table('attendance')->count()
            + DB::table('subscribers')->count()
            + DB::table('isp_cards')->count()
            + DB::table('salaries')->count();

        $this->command->info("✓ Test data seeded successfully. Total key records: {$total}+");
    }
}
