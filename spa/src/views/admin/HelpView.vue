<template>
  <div class="page">
    <div class="page-h">
      <h1>دليل الاستخدام</h1>
      <small>Fast Net — شرح شامل لجميع أقسام البرنامج</small>
    </div>

    <!-- Search -->
    <div style="position:relative;max-width:420px;margin-bottom:24px">
      <span style="position:absolute;inset-inline-start:13px;top:50%;transform:translateY(-50%);color:var(--muted);pointer-events:none" v-html="searchIcon" />
      <input v-model="q" placeholder="ابحث في الدليل…" style="padding-inline-start:40px" />
    </div>

    <!-- TOC + Content layout -->
    <div class="help-wrap">
      <!-- TOC sidebar -->
      <aside class="help-toc">
        <div class="toc-inner">
          <p class="toc-title">الأقسام</p>
          <a v-for="sec in visibleSections" :key="sec.id"
             :class="['toc-link', { on: activeSec === sec.id }]"
             href="#" @click.prevent="scrollTo(sec.id)">
            <span :style="`background:${sec.color}`" class="toc-dot" />
            {{ sec.title }}
          </a>
        </div>
      </aside>

      <!-- Main content -->
      <div class="help-content" ref="contentEl" @scroll.passive="onScroll">
        <div v-if="visibleSections.length === 0" class="empty">
          <b>لا نتائج</b>
          <span>جرّب كلمة بحث مختلفة</span>
        </div>

        <section v-for="sec in visibleSections" :key="sec.id" :id="sec.id" class="help-sec">
          <div class="help-sec-hd" :style="`--sc:${sec.color}`">
            <span class="help-sec-ic" v-html="sec.icon" />
            <div>
              <h2>{{ sec.title }}</h2>
              <p v-if="sec.desc">{{ sec.desc }}</p>
            </div>
          </div>

          <div class="help-body">
            <div v-for="(block, bi) in sec.blocks" :key="bi" class="help-block">
              <h3 v-if="block.h">{{ block.h }}</h3>
              <p  v-if="block.p">{{ block.p }}</p>
              <ul v-if="block.list">
                <li v-for="(item, li) in block.list" :key="li" v-html="item" />
              </ul>
              <div v-if="block.steps" class="help-steps">
                <div v-for="(step, si) in block.steps" :key="si" class="help-step">
                  <span class="step-num">{{ si + 1 }}</span>
                  <span v-html="step" />
                </div>
              </div>
              <div v-if="block.note" class="help-note">
                <span v-html="infoIcon" style="flex:none;color:var(--info)" />
                <span v-html="block.note" />
              </div>
              <div v-if="block.warn" class="help-note warn">
                <span v-html="warnIcon" style="flex:none;color:var(--accent)" />
                <span v-html="block.warn" />
              </div>
              <div v-if="block.table" class="help-table-wrap">
                <table class="help-table">
                  <thead><tr><th v-for="col in block.table.cols" :key="col">{{ col }}</th></tr></thead>
                  <tbody>
                    <tr v-for="(row, ri) in block.table.rows" :key="ri">
                      <td v-for="(cell, ci) in row" :key="ci" v-html="cell" />
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </section>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import { icon } from '../../composables/icons'

const q = ref('')
const activeSec = ref('intro')
const contentEl = ref(null)

const searchIcon = icon('search', 18)
const infoIcon   = icon('info',   16)
const warnIcon   = icon('warn',   16)

const SECTIONS = [
  {
    id: 'intro', title: 'مقدمة', color: '#1381c2',
    icon: icon('home', 22),
    desc: 'نظرة عامة على البرنامج وكيفية البدء',
    blocks: [
      { p: 'Fast Net هو نظام متكامل لإدارة شركات الإنترنت (ISP). يغطي إدارة الموظفين والحضور والمهام ومبيعات البطاقات والمشتركين والمالية.' },
      {
        h: 'أول دخول للنظام',
        steps: [
          'افتح الرابط في المتصفح — ستظهر شاشة الإعداد الأولي',
          'أدخل اسمك ورقم هاتفك (سيكون اسم المستخدم) وكلمة المرور',
          'اضغط <b>إنشاء الحساب</b> — سيتم تسجيل دخولك تلقائياً',
          'ستنتقل إلى لوحة التحكم الرئيسية',
        ],
      },
      {
        h: 'نوعا الحسابات',
        table: {
          cols: ['النوع', 'الوصول'],
          rows: [
            ['<b>مدير</b>', 'جميع الأقسام والإعدادات'],
            ['<b>موظف</b>', 'الحضور، المهام، الإجازات، الرواتب والسلف، المخزون، سجل الحضور'],
          ],
        },
      },
      { note: 'تغيير كلمة المرور متاح من <b>حسابي</b> في أسفل القائمة الجانبية.' },
    ],
  },
  {
    id: 'dashboard', title: 'لوحة التحكم', color: '#3fa96b',
    icon: icon('dashboard', 22),
    desc: 'ملخص يومي شامل للعمليات',
    blocks: [
      {
        h: 'ما يظهر في لوحة التحكم',
        list: [
          'عدد الموظفين الحاضرين اليوم والغائبين',
          'المهام المفتوحة والمسلّمة',
          'مبيعات البطاقات وإيرادات اليوم',
          'المصاريف والتدفق النقدي',
          'مخزون البطاقات الحالي لكل فئة',
        ],
      },
      { note: 'تُحدَّث البيانات عند كل زيارة. لا توجد تحديثات تلقائية — اضغط F5 أو أعد فتح الصفحة للتحديث.' },
    ],
  },
  {
    id: 'attendance', title: 'الحضور والانصراف', color: '#5b54d1',
    icon: icon('clock', 22),
    desc: 'تسجيل الدوام اليومي وإدارة الخروج المؤقت',
    blocks: [
      {
        h: 'من جانب الموظف',
        steps: [
          'افتح الصفحة الرئيسية — ستجد ساعة الدوام',
          'اضغط <b>تسجيل دخول</b> عند بداية الدوام',
          'لتسجيل خروج مؤقت: اضغط <b>خروج مؤقت</b> وحدد النوع (شخصي / عمل) <b>وأدخل سبب الخروج (إجباري)</b>',
          'عند العودة اضغط <b>رجعت</b>',
          'اضغط <b>انتهاء الدوام</b> عند نهاية اليوم',
        ],
      },
      {
        h: 'سجل الحضور (للموظف)',
        p: 'يستطيع كل موظف عرض سجل حضوره الشهري من صفحة <b>سجل الحضور</b>. يظهر تحت كل يوم قائمة بالخروجات المؤقتة (النوع، وقت الخروج والعودة، المدة المتوقعة، السبب).',
      },
      {
        h: 'من جانب الإدارة',
        list: [
          'عرض حضور جميع الموظفين لأي يوم',
          'معرفة من غاب ومن في إجازة',
          'الموافقة أو الرفض على طلبات الخروج المؤقت',
          '<b>إضافة سجل حضور</b> يدوياً لأي موظف بأي يوم',
          '<b>تعديل أوقات الحضور والانصراف</b> لأي سجل موجود',
          '<b>حذف سجل حضور</b> (يحذف الخروجات المرتبطة به تلقائياً)',
          'إضافة خروج مؤقت لأي موظف من جانب الإدارة',
        ],
      },
      { warn: 'لا يمكن للموظف تسجيل دخولين في نفس الوقت — يجب إغلاق الوردية الحالية أولاً.' },
      { note: 'سبب الخروج المؤقت <b>إجباري</b> — لا يمكن تسجيل الخروج بدون إدخال سبب، سواء من الموظف أو المدير.' },
    ],
  },
  {
    id: 'tasks', title: 'المهام', color: '#d8902a',
    icon: icon('tasks', 22),
    desc: 'إسناد المهام ومتابعة تنفيذها',
    blocks: [
      {
        h: 'دورة حياة المهمة',
        steps: [
          'المدير ينشئ المهمة ويسندها لموظف',
          'تظهر في قائمة مهام الموظف بحالة <b>مفتوحة</b>',
          'الموظف ينجز العمل ويضغط <b>تسليم</b>',
          'تتغير الحالة إلى <b>مسلّمة</b> وتظهر للمدير',
          'المدير يضغط <b>إغلاق</b> لإنهائها',
        ],
      },
      {
        h: 'المهام الإضافية',
        p: 'الموظف يستطيع إضافة مهام إضافية من تلقاء نفسه (مثل عمل خارج الدوام) — تظهر للمدير كمهام بدل.',
      },
      {
        h: 'إغلاق جماعي',
        p: 'يمكن للمدير إغلاق جميع المهام المسلّمة دفعة واحدة بزر "إغلاق الكل".',
      },
      {
        h: 'الإشعارات التلقائية',
        p: 'عند كل تغيير مهم في المهمة يصل إشعار تلقائي للطرف المعني:',
        table: {
          cols: ['الحدث', 'من يتلقى الإشعار'],
          rows: [
            ['تعيين مهمة جديدة', 'الموظف المُسنَدة له المهمة'],
            ['تسليم المهمة أو إضافة مهمة إضافية', 'جميع المديرين'],
            ['إغلاق المهمة', 'الموظف'],
            ['إعادة فتح المهمة', 'الموظف'],
          ],
        },
      },
      { note: 'الإشعارات تظهر في أيقونة الجرس في الشريط الجانبي — راجع قسم <b>الإشعارات</b> لمزيد من التفاصيل.' },
    ],
  },
  {
    id: 'notifications', title: 'الإشعارات', color: '#d8902a',
    icon: icon('bell', 22),
    desc: 'متابعة أحداث النظام في الوقت الفعلي',
    blocks: [
      {
        h: 'أيقونة الجرس',
        p: 'في أسفل الشريط الجانبي تجد أيقونة الجرس 🔔. إذا كان هناك إشعارات غير مقروءة يظهر عددها على شكل شارة حمراء فوق الأيقونة.',
      },
      {
        h: 'لوحة الإشعارات',
        steps: [
          'اضغط على أيقونة الجرس لفتح لوحة الإشعارات',
          'تظهر جميع الإشعارات مرتبةً من الأحدث للأقدم',
          'الإشعارات غير المقروءة تظهر بنقطة زرقاء على يسارها',
          'اضغط على الإشعار للانتقال إلى الصفحة المرتبطة وتعليمه مقروءاً',
          'اضغط <b>قراءة الكل</b> لتعليم جميع الإشعارات مقروءة دفعة واحدة',
        ],
      },
      {
        h: 'أنواع الإشعارات',
        table: {
          cols: ['النوع', 'المعنى', 'من يتلقاه'],
          rows: [
            ['<b>مهمة جديدة</b>', 'تم تعيين مهمة لك', 'الموظف'],
            ['<b>تسليم مهمة</b>', 'سلّم موظف مهمته أو أضاف مهمة إضافية', 'المديرون'],
            ['<b>إغلاق مهمة</b>', 'أغلق المدير مهمتك', 'الموظف'],
            ['<b>إعادة فتح</b>', 'أُعيد فتح مهمة كانت مغلقة', 'الموظف'],
          ],
        },
      },
      { note: 'تتحقق الإشعارات تلقائياً كل دقيقة، وأيضاً عند العودة للتبويب بعد الابتعاد عنه.' },
    ],
  },
  {
    id: 'leaves', title: 'الإجازات', color: '#16a3a3',
    icon: icon('calendar', 22),
    desc: 'طلبات الإجازة وقرارات الإدارة',
    blocks: [
      {
        h: 'تقديم طلب إجازة (الموظف)',
        steps: [
          'اذهب إلى <b>إجازاتي</b>',
          'اضغط <b>طلب إجازة</b>',
          'حدد تاريخ البدء والانتهاء وأدخل السبب',
          'اضغط إرسال — ستبقى الحالة <b>قيد الانتظار</b>',
        ],
      },
      {
        h: 'قرار الإدارة',
        list: [
          'تظهر الطلبات في صفحة الإجازات (جانب الإدارة)',
          'الموافقة تضع الموظف في قائمة "في إجازة" في صفحة الحضور',
          'يمكن إضافة ملاحظة مع كل قرار',
          'يمكن للمدير أيضاً إضافة إجازة مباشرةً لأي موظف بدون طلب مسبق',
        ],
      },
      { warn: 'لا يمكن تسجيل إجازتين متداخلتين لنفس الموظف. سيظهر خطأ إذا كانت الفترة الجديدة تتعارض مع إجازة موجودة.' },
    ],
  },
  {
    id: 'salaries', title: 'الرواتب', color: '#2f9a5e',
    icon: icon('money', 22),
    desc: 'صرف الرواتب ومتابعة المدفوعات',
    blocks: [
      {
        h: 'صرف راتب',
        steps: [
          'اذهب إلى المالية ← الرواتب',
          'اضغط <b>اقتراح</b> لتوليد رواتب الشهر الحالي تلقائياً',
          'راجع المبالغ وعدّل إن لزم ثم احفظ',
          'بعد الصرف يستطيع الموظف تأكيد الاستلام من صفحته',
        ],
      },
      { note: 'تأكيد الاستلام من الموظف اختياري — الراتب يُسجَّل بغض النظر.' },
    ],
  },
  {
    id: 'isp-cards', title: 'بطاقات المزود (ISP)', color: '#cf4436',
    icon: icon('card', 22),
    desc: 'استيراد البطاقات من Excel وإدارتها',
    blocks: [
      {
        h: 'استيراد بطاقات من Excel',
        steps: [
          'اذهب إلى <b>بطاقات المزود</b>',
          'اضغط <b>استيراد</b>',
          'اختر ملف Excel — يجب أن يحتوي عمودين: <b>username</b> و <b>password</b>',
          'اختر نوع البطاقة (فئة) إن أردت',
          'أدخل اسماً للدفعة (أو اتركه فارغاً ليأخذ اسم الملف)',
          'اختر قالب اختصار إن أردت (اختياري)',
          'اضغط <b>استيراد</b> — ستُضاف البطاقات للمخزون فوراً',
        ],
      },
      { note: 'صف العناوين (<b>username / password</b>) يُتجاهل تلقائياً سواء ظهر في أول الملف أو تكرّر داخله.' },
      {
        h: 'إدارة الدفعات',
        list: [
          'كل ملف مستورد يصبح "دفعة" يمكن الرجوع إليها',
          'يمكن تصفية البطاقات حسب الدفعة',
          'تطبيق قالب اختصار على دفعة كاملة بضغطة واحدة',
          'حذف الدفعة يُزيل بطاقاتها ويعكس أثرها على المخزون تلقائياً',
        ],
      },
      {
        h: 'الصفحات والتنقل',
        p: 'تُعرض البطاقات بصفحات (50 بطاقة افتراضياً). يمكن تغيير عدد البطاقات في الصفحة من القائمة أسفل القائمة. أرقام الصفحات تظهر في شريط التنقل.',
      },
      {
        h: 'حالات البطاقة',
        table: {
          cols: ['الحالة', 'المعنى'],
          rows: [
            ['<span class="pill ok">متاحة</span>', 'لم تُستخدم بعد'],
            ['<span class="pill warn">مستخدمة</span>', 'تم بيعها أو استخدامها'],
            ['<span class="pill bad">محظورة</span>', 'موقوفة عن الاستخدام'],
          ],
        },
      },
      {
        h: 'تصدير وطباعة',
        list: [
          '<b>تصدير CSV</b>: لتنزيل البطاقات المرئية كملف Excel',
          '<b>طباعة</b>: لطباعة البطاقات كبطاقات مرتبة، مع دعم قالب صورة وباركود QR',
        ],
      },
    ],
  },
  {
    id: 'card-templates', title: 'قوالب الاختصار', color: '#5b54d1',
    icon: icon('settings', 22),
    desc: 'تحديد كيفية اختصار أسماء المستخدمين وكلمات المرور',
    blocks: [
      {
        p: 'القوالب تتيح تحويل أسماء المستخدمين وكلمات المرور إلى شكل مختصر مناسب للعرض أو الطباعة.',
      },
      {
        h: 'مكونات القالب (لاسم المستخدم وكلمة المرور كل منهما)',
        table: {
          cols: ['الحقل', 'الوصف'],
          rows: [
            ['<b>بادئة</b>', 'نص يُضاف قبل القيمة'],
            ['<b>لاحقة</b>', 'نص يُضاف بعد القيمة'],
            ['<b>الطول</b>', 'الحد الأقصى للأحرف (0 = بدون تقليص)'],
            ['<b>نوع الأحرف</b>', 'أرقام فقط / حروف صغيرة / حروف كبيرة / مختلط / الكل'],
          ],
        },
      },
      { note: 'يوجد معاينة حية في نافذة التعديل تُظهر نتيجة القالب على قيم نموذجية.' },
    ],
  },
  {
    id: 'card-cats', title: 'أنواع البطاقات', color: '#d8902a',
    icon: icon('card', 22),
    desc: 'تحديد فئات البطاقات وأسعارها وسرعاتها',
    blocks: [
      {
        h: 'حقول الفئة',
        table: {
          cols: ['الحقل', 'الوصف'],
          rows: [
            ['<b>الاسم</b>', 'مثل: كرت ساعتين، كرت يوم…'],
            ['<b>سعر البيع للمستخدم (₪)</b>', 'القيمة الاسمية للبطاقة — تُستخدم لحساب تكلفة المزود'],
            ['<b>السرعة</b>', 'سرعة البطاقة (مثال: 1MB أو 512K) — اختياري'],
          ],
        },
      },
      { note: 'عند تغيير سعر البطاقة، لا يتأثر حساب الصفقات القديمة لأن السعر يُحفظ مع كل سجل بيع.' },
    ],
  },
  {
    id: 'card-stock', title: 'مخزون البطاقات', color: '#d8902a',
    icon: icon('inbox', 22),
    desc: 'متابعة كميات البطاقات المتاحة وحركاتها',
    blocks: [
      {
        h: 'مصادر تحديث المخزون',
        list: [
          '<b>استيراد ISP</b>: كل بطاقة مستوردة تزيد المخزون فوراً',
          '<b>شراء بطاقات</b>: تسجيل شراء من مورد يزيد المخزون',
          '<b>بيع بطاقات</b>: كل عملية بيع تخصم من المخزون',
          '<b>إضافة يدوية</b>: تعديل يدوي من صفحة المخزون',
        ],
      },
      {
        h: 'سجل الحركات',
        p: 'كل تغيير في المخزون يُسجَّل في سجل الحركات مع المصدر (استيراد / شراء / بيع / يدوي) والمرجع والتاريخ.',
      },
      { warn: 'حذف حركة يعكس أثرها على المخزون تلقائياً. انتبه عند حذف حركات قديمة.' },
    ],
  },
  {
    id: 'card-sales', title: 'بيع البطاقات', color: '#1381c2',
    icon: icon('card', 22),
    desc: 'تسجيل مبيعات البطاقات للموزعين بحساب تلقائي للأرباح',
    blocks: [
      {
        h: 'تسجيل عملية بيع',
        steps: [
          'اذهب إلى <b>بيع البطاقات</b> واضغط <b>بيعة</b>',
          'اختر <b>نوع البطاقة</b> — تُملأ بطاقات الورقة تلقائياً',
          'اختر <b>الموزع</b> — يُملأ سعر الورقة تلقائياً من إعداداته',
          'عدّل <b>عدد الورقات</b> أو <b>عدد البطاقات</b> (كلٌّ منهما يحسب الآخر)',
          'تظهر <b>معاينة الربح</b> فوراً: الإيراد، تكلفة المزود، صافي الربح',
          'اضغط <b>حفظ</b> — تُخصم البطاقات من المخزون تلقائياً',
        ],
      },
      {
        h: 'معاينة الربح',
        p: 'تظهر في نموذج البيع قبل الحفظ وتحتوي على:',
        table: {
          cols: ['البند', 'طريقة الحساب'],
          rows: [
            ['<b>الإيراد</b>', 'عدد الورقات × سعر الورقة'],
            ['<b>تكلفة المزود</b>', 'عدد البطاقات × سعر البطاقة × نسبة المزود%'],
            ['<b>صافي الربح</b>', 'الإيراد − تكلفة المزود'],
          ],
        },
      },
      {
        h: 'ملخص الأسبوع',
        p: 'شريط الأرقام في أعلى الصفحة يعرض إجماليات الأسبوع المحدد: عدد البطاقات، الورقات، الإيراد، تكلفة المزود، صافي الربح.',
      },
      { note: 'حذف عملية بيع يُعيد الكمية للمخزون ويُلغي أثرها على الحركات تلقائياً.' },
    ],
  },
  {
    id: 'profit-calc', title: 'حساب الأرباح والتكاليف', color: '#2f9a5e',
    icon: icon('chart', 22),
    desc: 'كيف يحسب النظام الربح من كل بيعة',
    blocks: [
      {
        h: 'نسبة المزود',
        p: 'المزود (شركة الإنترنت) يأخذ نسبة ثابتة من القيمة الاسمية لكل بطاقة. تُضبط هذه النسبة من <b>الإعدادات ← نسبة حصة المزود</b>.',
      },
      {
        h: 'تخزين النسبة مع كل دفعة',
        p: 'عند استيراد دفعة بطاقات، تُحفظ النسبة الحالية <b>داخل سجل الدفعة</b>. إذا تغيّرت النسبة لاحقاً، تبقى الدفعات السابقة بنسبتها الأصلية — لا يوجد أثر رجعي.',
        note: 'مثال: استوردت دفعة بنسبة 40%، ثم غيّرتها لـ 42% — الدفعة القديمة تبقى مسجّلة بـ 40%.',
      },
      {
        h: 'سعر الورقة لكل موزع',
        p: 'لكل موزع سعر ورقة افتراضي يُضبط من صفحة الموزعين. عند اختياره في نموذج البيع يُملأ السعر تلقائياً، ويمكن تعديله يدوياً لكل بيعة.',
      },
      {
        h: 'مثال عملي',
        table: {
          cols: ['البند', 'القيمة'],
          rows: [
            ['نوع البطاقة', 'كرت ساعتين (₪2 للبطاقة)'],
            ['بطاقات الورقة', '60 بطاقة'],
            ['عدد الورقات', '1'],
            ['سعر الورقة (الموزع)', '₪110'],
            ['نسبة المزود', '40%'],
            ['<b>الإيراد</b>', '<b>60 × 1 × — = ₪110</b>'],
            ['<b>تكلفة المزود</b>', '<b>60 × ₪2 × 40% = ₪48</b>'],
            ['<b>صافي الربح</b>', '<b>₪110 − ₪48 = ₪62</b>'],
          ],
        },
      },
      {
        h: 'أين تجد الأرقام؟',
        list: [
          '<b>بيع البطاقات</b>: معاينة حية قبل الحفظ + شريط ملخص الأسبوع',
          '<b>لوحة التحكم</b>: إجماليات المبيعات والأرباح لليوم',
          '<b>تقرير المالية</b>: تفصيل كامل للإيرادات والتكاليف',
        ],
      },
    ],
  },
  {
    id: 'distributors', title: 'الموزعون', color: '#3fa96b',
    icon: icon('users', 22),
    desc: 'إدارة حسابات الموزعين والمدفوعات',
    blocks: [
      {
        h: 'بيانات الموزع',
        list: [
          'الاسم ورقم الهاتف والرصيد الابتدائي',
          '<b>سعر الورقة الافتراضي</b>: يُملأ تلقائياً في نموذج البيع عند اختيار هذا الموزع',
          'تاريخ كشف الحساب والتوريدات',
          'سجل المدفوعات المستلمة',
        ],
      },
      {
        h: 'صفحة تفاصيل الموزع',
        p: 'تعرض الرصيد الحالي (ما عليه) وجميع حركاته من توريدات ومدفوعات مع إمكانية الإضافة والحذف.',
      },
    ],
  },
  {
    id: 'subscribers', title: 'مشتركو الـ AP (Access Point)', color: '#16a3a3',
    icon: icon('wifi', 22),
    desc: 'إدارة مشتركي نقاط الوصول اللاسلكية مع بيانات الاتصال',
    blocks: [
      {
        h: 'بيانات المشترك',
        list: [
          'الاسم ورقم الهاتف والملاحظات',
          '<b>جهاز الشبكة (AP)</b>: الجهاز المغذّي الذي يخدم المشترك',
          'الحالة (نشط / موقوف)',
          'سجل المدفوعات',
        ],
      },
      {
        h: 'بيانات الاتصال',
        p: 'لكل مشترك تبويب <b>بيانات الاتصال</b> يحتوي على:',
        table: {
          cols: ['البيانات', 'الوصف'],
          rows: [
            ['<b>اسم مستخدم الراوتر</b>', 'بيانات الدخول لإعدادات الراوتر'],
            ['<b>كلمة مرور الراوتر</b>', 'قابلة للإخفاء والظهور بضغطة واحدة'],
            ['<b>اسم شبكة الواي فاي (SSID)</b>', 'اسم الشبكة اللاسلكية'],
            ['<b>كلمة مرور الواي فاي</b>', 'قابلة للإخفاء والظهور بضغطة واحدة'],
          ],
        },
      },
      {
        h: 'نسخ البيانات',
        p: 'بجانب كل حقل اتصال زر نسخ فوري (📋) — يسهّل نقل البيانات للعميل أو المهندس الميداني.',
      },
      {
        h: 'إضافة مشترك جديد',
        steps: [
          'اضغط <b>إضافة مشترك</b>',
          'أدخل الاسم والهاتف واختر جهاز الشبكة',
          'أدخل بيانات الراوتر والواي فاي (اختياري)',
          'اضغط <b>حفظ</b>',
        ],
      },
    ],
  },
  {
    id: 'broadband', title: 'مشتركو البرودباند', color: '#5b54d1',
    icon: icon('wifi', 22),
    desc: 'إدارة مشتركي الإنترنت السلكي وبيانات اتصالهم',
    blocks: [
      {
        h: 'بيانات المشترك',
        list: [
          'الاسم ورقم الهاتف والعنوان',
          '<b>جهاز المغذي</b>: الجهاز الذي يصله الكابل',
          'السعر الشهري وتاريخ الاشتراك',
          'الحالة (نشط / موقوف)',
        ],
      },
      {
        h: 'بيانات الاتصال',
        p: 'لكل مشترك تبويب <b>بيانات الاتصال</b> يحتوي على:',
        table: {
          cols: ['البيانات', 'الوصف'],
          rows: [
            ['<b>بيانات البرودباند</b>', 'اسم مستخدم وكلمة مرور اتصال الإنترنت (PPPoE أو IP)'],
            ['<b>اسم مستخدم الراوتر</b>', 'بيانات الدخول لإعدادات الراوتر'],
            ['<b>كلمة مرور الراوتر</b>', 'قابلة للإخفاء والظهور'],
            ['<b>اسم شبكة الواي فاي (SSID)</b>', 'اسم الشبكة اللاسلكية'],
            ['<b>كلمة مرور الواي فاي</b>', 'قابلة للإخفاء والظهور'],
          ],
        },
      },
      {
        h: 'الدفعات والحساب',
        list: [
          'تسجيل دفعات الاشتراك الشهري',
          'كشف حساب لكل مشترك (ما دفع وما عليه)',
          'تعديل السعر الشهري لكل مشترك بشكل مستقل',
        ],
      },
      {
        h: 'الاشتراك المجاني',
        p: 'يمكن تصنيف أي مشترك كـ <b>مجاني</b> (لا يُطلب منه تسديد) من خلال تفعيل خيار <b>اشتراك مجاني</b> في نموذج الإضافة أو التعديل.',
        list: [
          'يظهر شارة <b>مجاني</b> بدلاً من السعر في عرض المشترك',
          'يُستثنى من الإجماليات في التقرير الشهري',
          'يظهر في قسم منفصل "<b>اشتراكات مجانية</b>" في أسفل التقرير الشهري',
        ],
      },
      { note: 'جميع كلمات المرور قابلة للإخفاء والظهور بضغطة واحدة، وبجانبها زر نسخ فوري.' },
    ],
  },
  {
    id: 'inventory', title: 'المستودع', color: '#d8902a',
    icon: icon('inbox', 22),
    desc: 'إدارة مواد العمل وسحب الموظفين',
    blocks: [
      {
        h: 'الموظف — طلب سحب مادة',
        steps: [
          'اذهب إلى <b>المخزون</b>',
          'اختر المادة وأدخل الكمية والملاحظة',
          'اضغط سحب — يظهر الطلب للمدير',
        ],
      },
      {
        h: 'الإدارة — إدارة المستودع',
        list: [
          'إضافة أصناف جديدة بالكمية والسعر',
          'إعادة تعبئة الصنف عند الشراء',
          'عرض جميع سحوبات الموظفين',
          'حذف سحب خاطئ',
        ],
      },
    ],
  },
  {
    id: 'finance', title: 'المالية والحسابات', color: '#2f9a5e',
    icon: icon('wallet', 22),
    desc: 'المصاريف والمبيعات العامة وحسابات الحوالات',
    blocks: [
      {
        h: 'تقرير المالية اليومي',
        list: [
          'صافي الإيرادات (مبيعات البطاقات + المبيعات العامة)',
          'إجمالي المصاريف',
          'الربح الصافي لأي فترة',
        ],
      },
      {
        h: 'المبيعات والمشتريات العامة',
        p: 'لتسجيل أي إيراد أو مصروف خارج نطاق البطاقات (صيانة، إيجار، خدمات...).',
      },
      {
        h: 'حسابات الحوالات',
        p: 'إدارة حسابات الدفع (بنك، JawwalPay، PayPal...) وعرض جميع المعاملات المرتبطة بكل حساب.',
      },
    ],
  },
  {
    id: 'employees', title: 'إدارة الموظفين', color: '#cf4436',
    icon: icon('users', 22),
    desc: 'إضافة الموظفين وإدارة بياناتهم',
    blocks: [
      {
        h: 'بيانات الموظف',
        list: [
          'الاسم ورقم الهاتف (اسم المستخدم) وكلمة المرور',
          'المسمى الوظيفي والقسم',
          'الراتب الأساسي',
          'صورة الملف الشخصي',
          'تفعيل/تعطيل الحساب',
        ],
      },
      {
        h: 'صفحة الموظف التفصيلية',
        p: 'تعرض سجل الحضور الشهري، الرواتب السابقة، الإجازات، المهام، والسحوبات من المستودع.',
      },
      { note: 'تعطيل الحساب يمنع الموظف من تسجيل الدخول مع الحفاظ على جميع سجلاته.' },
    ],
  },
  {
    id: 'roles', title: 'الأدوار والصلاحيات', color: '#5b54d1',
    icon: icon('lock', 22),
    desc: 'تحكم دقيق في ما يراه ويفعله كل دور',
    blocks: [
      {
        h: 'إنشاء دور',
        steps: [
          'اذهب إلى <b>الأدوار والصلاحيات</b>',
          'اضغط <b>دور جديد</b>',
          'أدخل اسم الدور واختر لوناً مميزاً له',
          'في مصفوفة الصلاحيات حدد ما يملكه هذا الدور',
          'اضغط حفظ',
        ],
      },
      {
        h: 'مصفوفة الصلاحيات',
        p: 'تحتوي 14 وحدة (الحضور، المهام، البطاقات...) × 4 عمليات (عرض / إضافة / تعديل / حذف). يمكن تحديد عمود كامل أو صف كامل بضغطة واحدة.',
      },
      { warn: 'الأدوار المُصنَّفة "نظام" لا يمكن حذفها لضمان استمرارية عمل النظام.' },
    ],
  },
  {
    id: 'settings', title: 'الإعدادات', color: '#8b99a5',
    icon: icon('settings', 22),
    desc: 'إعدادات عامة للنظام',
    blocks: [
      {
        h: 'الإعدادات المتاحة',
        table: {
          cols: ['الإعداد', 'الوصف'],
          rows: [
            ['<b>اسم الشبكة</b>', 'يظهر في الشريط الجانبي وعنوان المتصفح'],
            ['<b>ساعات الدوام</b>', 'الساعات المعيارية لليوم لحساب نسبة الحضور'],
            ['<b>معدل الأوفرتايم</b>', 'سعر الساعة الإضافية (₪/ساعة)'],
            ['<b>نسبة حصة المزود (%)</b>', 'تُطبَّق على كل بيعة لحساب التكلفة — تُحفظ مع كل دفعة استيراد'],
            ['<b>قالب طباعة البطاقة</b>', 'صورة خلفية لبطاقة الطباعة'],
            ['<b>بادئة QR</b>', 'نص يُضاف قبل القيمة في باركود البطاقة'],
          ],
        },
      },
    ],
  },
]

// Filter by search query
const visibleSections = computed(() => {
  const kw = q.value.trim().toLowerCase()
  if (!kw) return SECTIONS
  return SECTIONS.filter(sec => {
    if (sec.title.includes(kw) || (sec.desc || '').includes(kw)) return true
    return sec.blocks.some(b => {
      const str = JSON.stringify(b).toLowerCase()
      return str.includes(kw)
    })
  })
})

function scrollTo(id) {
  const el = contentEl.value?.querySelector('#' + id)
  if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' })
  activeSec.value = id
}

function onScroll() {
  const container = contentEl.value
  if (!container) return
  const sections = container.querySelectorAll('section[id]')
  let current = ''
  for (const sec of sections) {
    const rect = sec.getBoundingClientRect()
    const parentRect = container.getBoundingClientRect()
    if (rect.top - parentRect.top <= 60) current = sec.id
  }
  if (current) activeSec.value = current
}
</script>

<style scoped>
.help-wrap {
  display: grid;
  grid-template-columns: 220px 1fr;
  gap: 24px;
  align-items: start;
}
@media (max-width: 860px) {
  .help-wrap { grid-template-columns: 1fr; }
  .help-toc  { display: none; }
}

/* TOC */
.help-toc { position: sticky; top: 22px; }
.toc-inner { background: var(--surface); border: 1px solid var(--line); border-radius: 16px; padding: 12px 10px; }
.toc-title { margin: 0 0 8px; padding: 0 6px; font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--muted); opacity: .7; }
.toc-link { display: flex; align-items: center; gap: 9px; padding: 8px 10px; border-radius: 10px; font-size: 13.5px; font-weight: 500; color: var(--muted); cursor: pointer; }
.toc-link:hover { background: var(--surface-2); color: var(--ink); }
.toc-link.on { background: var(--primary-soft); color: var(--primary); font-weight: 600; }
.toc-dot { width: 8px; height: 8px; border-radius: 50%; flex: none; opacity: .9; }
.toc-link.on .toc-dot { opacity: 1; }

/* Content */
.help-content { display: grid; gap: 24px; }

/* Section */
.help-sec { background: var(--surface); border: 1px solid var(--line); border-radius: 20px; overflow: hidden; }
.help-sec-hd { display: flex; align-items: center; gap: 14px; padding: 18px 20px; background: color-mix(in srgb, var(--sc, var(--primary)) 8%, var(--surface)); border-bottom: 1px solid var(--line); }
.help-sec-ic { width: 44px; height: 44px; border-radius: 14px; display: grid; place-items: center; background: color-mix(in srgb, var(--sc, var(--primary)) 15%, transparent); color: var(--sc, var(--primary)); flex: none; }
.help-sec-hd h2 { font-size: 17px; font-weight: 700; margin-bottom: 2px; }
.help-sec-hd p { margin: 0; font-size: 13.5px; color: var(--muted); }

/* Body */
.help-body { padding: 18px 20px; display: grid; gap: 20px; }
.help-block h3 { font-size: 14px; font-weight: 700; margin: 0 0 8px; color: var(--ink); }
.help-block p  { margin: 0; font-size: 14.5px; line-height: 1.7; color: var(--muted); }
.help-block ul { margin: 0; padding-inline-start: 20px; display: grid; gap: 6px; }
.help-block li { font-size: 14.5px; line-height: 1.6; color: var(--muted); }
.help-block li b { color: var(--ink); }

/* Steps */
.help-steps { display: grid; gap: 10px; }
.help-step { display: flex; align-items: baseline; gap: 12px; }
.step-num { flex: none; width: 24px; height: 24px; border-radius: 50%; background: var(--primary-soft); color: var(--primary); font-size: 12px; font-weight: 700; display: grid; place-items: center; }
.help-step span { font-size: 14.5px; line-height: 1.6; color: var(--muted); }
.help-step span b { color: var(--ink); }

/* Note / Warn */
.help-note { display: flex; align-items: flex-start; gap: 10px; padding: 10px 14px; border-radius: 10px; background: var(--info-soft); font-size: 13.5px; line-height: 1.6; color: var(--muted); }
.help-note.warn { background: var(--accent-soft); }
.help-note span:last-child b { color: var(--ink); }

/* Table */
.help-table-wrap { overflow-x: auto; border-radius: 12px; border: 1px solid var(--line); }
.help-table { width: 100%; border-collapse: collapse; font-size: 14px; }
.help-table th { background: var(--surface-2); padding: 10px 14px; text-align: start; font-weight: 600; font-size: 13px; color: var(--muted); border-bottom: 1px solid var(--line); }
.help-table td { padding: 10px 14px; border-top: 1px solid var(--line); line-height: 1.6; color: var(--muted); vertical-align: middle; }
.help-table tr:first-child td { border-top: 0; }
.help-table td b { color: var(--ink); font-weight: 600; }
</style>
