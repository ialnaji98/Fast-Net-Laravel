<template>
  <div class="page">
    <!-- Header -->
    <div class="page-hd" style="gap:10px;flex-wrap:wrap">
      <button class="btn sm" @click="router.push({name:'abb'})" v-html="icon('arrow-right',16)" />
      <h2 style="flex:1;min-width:0">{{ sub?.name || 'تفاصيل المشترك' }}</h2>
      <template v-if="sub">
        <button class="btn sm" @click="openEdit" v-html="icon('edit',16)" />
        <button class="btn sm secondary" @click="openExtend" title="تمديد الاشتراك">
          <span v-html="icon('clock', 14)" /> تمديد
        </button>
        <button class="btn sm" :class="sub.active ? 'danger-soft' : 'primary'" @click="toggleActive">
          {{ sub.active ? 'إيقاف' : 'تفعيل' }}
        </button>
        <button class="btn danger sm" @click="del" v-html="icon('trash',15)" />
      </template>
    </div>

    <div v-if="!subId" class="empty-state">اختر مشتركاً من القائمة</div>
    <div v-else-if="loading" class="empty-state">جاري التحميل…</div>

    <template v-else-if="sub">
      <!-- Status strip -->
      <div class="status-strip">
        <div class="status-item">
          <span class="status-lbl">الحالة</span>
          <span class="badge" :class="sub.active?'green':'red'">{{ sub.active?'نشط':'موقوف' }}</span>
        </div>
        <div class="status-item" v-if="sub.sub_start">
          <span class="status-lbl">بداية الفترة</span>
          <span class="status-val" style="font-size:12px">{{ fDay(sub.sub_start) }}</span>
        </div>
        <div class="status-item">
          <span class="status-lbl">نهاية الفترة</span>
          <span class="badge" :class="expiryClass">{{ sub.expires_on ? fExpiry(sub.expires_on) : 'غير محدد' }}</span>
        </div>
        <div class="status-item">
          <span class="status-lbl">الرسوم</span>
          <span v-if="sub.is_free" class="badge amber">مجاني</span>
          <span v-else class="status-val">{{ fMoney(sub.price) }}/شهر</span>
        </div>
        <div class="status-item" @click="tab='wallet'" style="cursor:pointer" title="عرض المحفظة">
          <span class="status-lbl">رصيد المحفظة</span>
          <span class="badge" :class="(wallet?.balance??0) > 0 ? 'green' : (wallet?.balance??0) < 0 ? 'red' : 'gray'">
            {{ (wallet?.balance??0) > 0 ? '+' : '' }}{{ fMoney(wallet?.balance ?? 0) }}
          </span>
        </div>
        <div class="status-item" v-if="sub.package">
          <span class="status-lbl">الباقة</span>
          <span class="status-val">{{ sub.package }}</span>
        </div>
        <div class="status-item" v-if="sub.device_name">
          <span class="status-lbl">الجهاز المغذي</span>
          <span class="status-val">{{ sub.device_name }}</span>
        </div>
      </div>

      <!-- Tabs -->
      <nav class="tab-bar">
        <button :class="{on:tab==='info'}"     @click="tab='info'">المعلومات</button>
        <button :class="{on:tab==='creds'}"    @click="tab='creds'">بيانات الاتصال</button>
        <button :class="{on:tab==='payments'}" @click="tab='payments'">
          الدفعات
          <span v-if="payments.length" class="tab-cnt">{{ payments.length }}</span>
        </button>
        <button :class="{on:tab==='wallet'}" @click="tab='wallet'">المحفظة</button>
      </nav>

      <!-- Tab: المعلومات -->
      <div v-if="tab==='info'" class="info-grid">
        <div class="info-sec">
          <div class="info-sec-title">بيانات المشترك</div>
          <div class="info-row"><span class="info-lbl">الاسم</span><span class="info-val">{{ sub.name }}</span></div>
          <div class="info-row"><span class="info-lbl">الجوال</span><span class="info-val">{{ sub.phone || '—' }}</span></div>
          <div class="info-row"><span class="info-lbl">العنوان</span><span class="info-val">{{ sub.address || '—' }}</span></div>
          <div class="info-row"><span class="info-lbl">عنوان IP</span><span class="info-val dir-ltr">{{ sub.ip_address || '—' }}</span></div>
        </div>
        <div class="info-sec">
          <div class="info-sec-title">تفاصيل الاشتراك</div>
          <div class="info-row"><span class="info-lbl">الباقة</span><span class="info-val">{{ sub.package || '—' }}</span></div>
          <div class="info-row"><span class="info-lbl">الرسوم الشهرية</span><span class="info-val">{{ fMoney(sub.price) }}</span></div>
          <div class="info-row"><span class="info-lbl">تاريخ البدء</span><span class="info-val">{{ sub.start_date ? fDay(sub.start_date) : '—' }}</span></div>
          <div class="info-row"><span class="info-lbl">تاريخ الانتهاء</span><span class="info-val"><span class="badge sm" :class="expiryClass">{{ sub.expires_on ? fExpiry(sub.expires_on) : '—' }}</span></span></div>
          <div class="info-row"><span class="info-lbl">الجهاز المغذي</span><span class="info-val">{{ sub.device_name || '—' }}</span></div>
        </div>
        <div v-if="sub.notes" class="info-sec" style="grid-column:1/-1">
          <div class="info-sec-title">ملاحظات</div>
          <p style="margin:0;white-space:pre-line;color:var(--muted)">{{ sub.notes }}</p>
        </div>
      </div>

      <!-- Tab: بيانات الاتصال -->
      <div v-else-if="tab==='creds'" class="info-grid">
        <div class="info-sec">
          <div class="info-sec-title">البرودباند</div>
          <div class="info-row">
            <span class="info-lbl">اسم المستخدم</span>
            <div class="cred-row">
              <span class="info-val dir-ltr">{{ sub.username || '—' }}</span>
              <button v-if="sub.username" class="icon-btn xs" @click="copy(sub.username)" v-html="icon('copy',14)" title="نسخ" />
            </div>
          </div>
          <div class="info-row">
            <span class="info-lbl">كلمة المرور</span>
            <div class="cred-row">
              <span class="info-val dir-ltr">{{ showPass.bb ? (sub.password||'—') : '••••••••' }}</span>
              <button class="icon-btn xs" @click="showPass.bb=!showPass.bb" v-html="icon(showPass.bb?'eye-off':'eye',14)" :title="showPass.bb?'إخفاء':'إظهار'" />
              <button v-if="sub.password" class="icon-btn xs" @click="copy(sub.password)" v-html="icon('copy',14)" title="نسخ" />
            </div>
          </div>
        </div>

        <div class="info-sec">
          <div class="info-sec-title">الراوتر</div>
          <div class="info-row">
            <span class="info-lbl">اسم الراوتر</span>
            <div class="cred-row">
              <span class="info-val">{{ sub.router_name || '—' }}</span>
            </div>
          </div>
          <div class="info-row">
            <span class="info-lbl">اسم المستخدم</span>
            <div class="cred-row">
              <span class="info-val dir-ltr">{{ sub.router_username || '—' }}</span>
              <button v-if="sub.router_username" class="icon-btn xs" @click="copy(sub.router_username)" v-html="icon('copy',14)" title="نسخ" />
            </div>
          </div>
          <div class="info-row">
            <span class="info-lbl">كلمة المرور</span>
            <div class="cred-row">
              <span class="info-val dir-ltr">{{ showPass.router ? (sub.router_password||'—') : '••••••••' }}</span>
              <button class="icon-btn xs" @click="showPass.router=!showPass.router" v-html="icon(showPass.router?'eye-off':'eye',14)" :title="showPass.router?'إخفاء':'إظهار'" />
              <button v-if="sub.router_password" class="icon-btn xs" @click="copy(sub.router_password)" v-html="icon('copy',14)" title="نسخ" />
            </div>
          </div>
        </div>

        <div class="info-sec" style="grid-column:1/-1">
          <div class="info-sec-title">شبكة الواي فاي</div>
          <div class="info-row">
            <span class="info-lbl">اسم الشبكة (SSID)</span>
            <div class="cred-row">
              <span class="info-val dir-ltr">{{ sub.wifi_ssid || '—' }}</span>
              <button v-if="sub.wifi_ssid" class="icon-btn xs" @click="copy(sub.wifi_ssid)" v-html="icon('copy',14)" title="نسخ" />
            </div>
          </div>
          <div class="info-row">
            <span class="info-lbl">كلمة المرور</span>
            <div class="cred-row">
              <span class="info-val dir-ltr">{{ showPass.wifi ? (sub.wifi_password||'—') : '••••••••' }}</span>
              <button class="icon-btn xs" @click="showPass.wifi=!showPass.wifi" v-html="icon(showPass.wifi?'eye-off':'eye',14)" :title="showPass.wifi?'إخفاء':'إظهار'" />
              <button v-if="sub.wifi_password" class="icon-btn xs" @click="copy(sub.wifi_password)" v-html="icon('copy',14)" title="نسخ" />
            </div>
          </div>
        </div>
      </div>

      <!-- Tab: الدفعات -->
      <div v-else-if="tab==='payments'">
        <div style="display:flex;justify-content:flex-end;margin-bottom:12px">
          <button class="btn primary sm" @click="openPay"><span v-html="icon('plus',14)" /> دفعة جديدة</button>
        </div>
        <div v-if="!payments.length" class="empty-state">لا توجد دفعات</div>
        <div v-else class="list">
          <div v-for="p in payments" :key="p.id" class="list-row">
            <div class="list-info">
              <b>
                <span v-if="p.period_start" class="period-badge">{{ fDay(p.period_start) }} ← → {{ fDay(p.new_expires ? p.new_expires.slice(0,10) : '') }}</span>
                <span v-else-if="p.for_month" class="for-month-badge">{{ fMonth(p.for_month) }}</span>
              </b>
              <small>{{ fDay(p.day) }} · {{ p.months }} شهر<template v-if="p.note"> · {{ p.note }}</template></small>
            </div>
            <div style="text-align:left;font-size:12px;color:var(--muted)">
              <div>{{ fExpiry(p.prev_expires) }}</div>
              <div style="color:var(--ok)">→ {{ fExpiry(p.new_expires) }}</div>
            </div>
            <button class="icon-btn sm" @click="openEditPay(p)" v-html="icon('edit',14)" title="تعديل" />
            <button class="icon-btn sm danger" @click="delPayment(p)" v-html="icon('trash',14)" />
          </div>
        </div>
      </div>

      <!-- Tab: المحفظة -->
      <div v-else-if="tab==='wallet'">
        <div class="wallet-card">
          <div class="wallet-kpis">
            <div class="wallet-kpi">
              <span class="wallet-kpi-lbl">الرصيد الافتتاحي</span>
              <span class="wallet-kpi-val">{{ fMoney(wallet?.opening ?? 0) }}</span>
            </div>
            <div class="wallet-kpi">
              <span class="wallet-kpi-lbl">إجمالي الوارد</span>
              <span class="wallet-kpi-val txt-ok">{{ fMoney(wallet?.total_in ?? 0) }}</span>
            </div>
            <div class="wallet-kpi">
              <span class="wallet-kpi-lbl">إجمالي الصادر</span>
              <span class="wallet-kpi-val" style="color:var(--danger)">{{ fMoney(wallet?.total_out ?? 0) }}</span>
            </div>
            <div class="wallet-kpi">
              <span class="wallet-kpi-lbl">الرصيد الحالي</span>
              <span class="wallet-kpi-val" :class="balanceClass">{{ fMoney(wallet?.balance ?? 0) }}</span>
            </div>
          </div>
          <div v-if="wallet?.credit_limit" class="wallet-limit">
            الحد المسموح: <b>{{ fMoney(wallet.credit_limit) }}</b>
          </div>
        </div>

        <div style="display:flex;gap:8px;margin-bottom:12px">
          <button class="btn primary sm" @click="openWalletCredit"><span v-html="icon('plus',14)" /> دفعة واردة</button>
          <button class="btn sm" @click="openWalletDebit"><span v-html="icon('minus',14)" /> خصم / اشتراك</button>
        </div>

        <div v-if="!ledger.length" class="empty-state">لا توجد حركات</div>
        <div v-else class="ledger-list">
          <div class="ledger-head">
            <span>التاريخ</span>
            <span>البيان</span>
            <span>المبلغ</span>
            <span>الرصيد</span>
            <span></span>
          </div>
          <div v-for="e in ledger" :key="e.type+e.id" class="ledger-row">
            <span class="ledger-day">{{ fDay(e.day) }}</span>
            <span class="ledger-note">
              <span class="ledger-note-main">{{ e.note || '—' }}</span>
              <span class="ledger-badge" :class="e.type==='credit'?'badge-credit':'badge-debit'">{{ e.type==='credit'?'وارد':'صادر' }}</span>
              <template v-if="e.type==='credit'">
                <span v-if="e.pay_account_name" class="ledger-meta">{{ e.pay_account_name }}</span>
                <span v-else-if="e.method && e.method!=='cash'" class="ledger-meta">حوالة</span>
                <span v-if="e.sender_name" class="ledger-meta">من: {{ e.sender_name }}</span>
                <span v-if="e.reference_no" class="ledger-meta">مرجع: {{ e.reference_no }}</span>
              </template>
            </span>
            <span :style="{color: e.type==='credit'?'var(--ok)':'var(--danger)'}">{{ e.type==='credit'?'+':'-' }}{{ fMoney(e.amount) }}</span>
            <span :class="e.runBalance>=0?'txt-ok':(Math.abs(e.runBalance)<=(wallet?.credit_limit||0)?'txt-warn':'txt-danger')">{{ fMoney(e.runBalance) }}</span>
            <div style="display:flex;gap:2px;align-items:center">
              <a v-if="e.type==='credit' && e.receipt_path" :href="e.receipt_path" target="_blank" rel="noopener"
                 class="icon-btn xs" title="إشعار الدفع" v-html="icon('paperclip',13)" />
              <button class="icon-btn xs danger" @click="delWalletEntry(e)" v-html="icon('trash',13)" />
            </div>
          </div>
        </div>
      </div>
    </template>

    <!-- Packages datalist -->
    <datalist id="bb-packages-list-edit">
      <option v-for="p in packages" :key="p" :value="p" />
    </datalist>

    <!-- Edit modal -->
    <div v-if="showEdit" class="modal-wrap in" @click.self="showEdit=false">
      <div class="modal" style="max-width:520px">
        <header>
          <h3>تعديل بيانات المشترك</h3>
          <button class="icon-btn" @click="showEdit=false" v-html="icon('close',22)" />
        </header>
        <div class="modal-body">
          <div class="form-section">المعلومات الأساسية</div>
          <div class="form cols">
            <label>الاسم<input v-model="editForm.name" required /></label>
            <label>رقم الجوال<input v-model="editForm.phone" inputmode="tel" /></label>
            <label>الباقة
              <input v-model="editForm.package" list="bb-packages-list-edit" autocomplete="off" />
            </label>
            <label>الرسوم الشهرية (₪)<input v-model.number="editForm.price" type="number" min="0" /></label>
            <label class="span2" style="display:flex;align-items:center;gap:8px;cursor:pointer">
              <input type="checkbox" v-model="editForm.is_free" style="width:auto" />
              اشتراك مجاني (لا يُطلب منه تسديد)
            </label>
            <label>تاريخ الانضمام<input v-model="editForm.start_date" type="date" /></label>
            <label>بداية فترة الاشتراك<input v-model="editForm.sub_start" type="date" /></label>
            <label>نهاية فترة الاشتراك<input v-model="editForm.expires_on" type="date" /></label>
            <label class="span2">العنوان<input v-model="editForm.address" /></label>
            <label>IP Address<input v-model="editForm.ip_address" dir="ltr" /></label>
            <div></div>
          </div>
          <div class="form-section">بيانات البرودباند</div>
          <div class="form cols">
            <label>اسم المستخدم<input v-model="editForm.username" dir="ltr" /></label>
            <label>كلمة المرور<input v-model="editForm.password" dir="ltr" /></label>
          </div>
          <div class="form-section">بيانات الراوتر</div>
          <div class="form cols">
            <label class="span2">اسم الراوتر<input v-model="editForm.router_name" /></label>
            <label>اسم المستخدم<input v-model="editForm.router_username" dir="ltr" /></label>
            <label>كلمة المرور<input v-model="editForm.router_password" dir="ltr" /></label>
          </div>
          <div class="form-section">بيانات الواي فاي</div>
          <div class="form cols">
            <label>اسم الشبكة (SSID)<input v-model="editForm.wifi_ssid" dir="ltr" /></label>
            <label>كلمة المرور<input v-model="editForm.wifi_password" dir="ltr" /></label>
          </div>
          <div class="form-section">المحفظة</div>
          <div class="form cols">
            <label>الرصيد الافتتاحي (₪)<input v-model.number="editForm.wallet_opening" type="number" step="0.01" /></label>
            <label>الحد المسموح بالسالب (₪)<input v-model.number="editForm.credit_limit" type="number" min="0" step="0.01" /></label>
          </div>
          <div class="form" style="margin-top:4px">
            <label>ملاحظات<textarea v-model="editForm.notes" rows="2" /></label>
          </div>
        </div>
        <footer>
          <button class="btn primary" @click="saveEdit" :disabled="saving">{{ saving?'جاري…':'حفظ التعديل' }}</button>
        </footer>
      </div>
    </div>

    <!-- Pay modal -->
    <div v-if="showPayModal" class="modal-wrap in" @click.self="showPayModal=false">
      <div class="modal" style="max-width:400px">
        <header>
          <h3>دفعة جديدة</h3>
          <button class="icon-btn" @click="showPayModal=false" v-html="icon('close',22)" />
        </header>
        <div class="modal-body">
          <div v-if="wallet && wallet.balance !== 0" class="balance-hint" :class="wallet.balance > 0 ? 'credit' : 'debt'">
            <span v-html="icon(wallet.balance > 0 ? 'check' : 'warn', 13)" />
            {{ wallet.balance > 0
              ? `رصيد المحفظة: ${fMoney(wallet.balance)} — المبلغ المقترح أقل من السعر الشهري`
              : `مديونية: ${fMoney(Math.abs(wallet.balance))} — المبلغ المقترح يشمل المديونية` }}
          </div>
          <div class="form cols">
            <label>المبلغ (₪)
              <input v-model.number="payForm.amount" type="number" min="0.01" step="0.01" />
              <small v-if="suggestedAmount !== null" class="field-hint">
                مقترح: {{ fMoney(suggestedAmount) }}
                <button type="button" class="link-btn" @click="payForm.amount = suggestedAmount">تطبيق</button>
              </small>
            </label>
            <label class="span2">نوع الفترة
              <div class="type-toggle">
                <button type="button" class="toggle-btn" :class="{active: payForm.payMode==='month'}" @click="payForm.payMode='month'">شهر واحد</button>
                <button type="button" class="toggle-btn" :class="{active: payForm.payMode==='range'}" @click="payForm.payMode='range'">من تاريخ إلى تاريخ</button>
              </div>
            </label>
            <label>بداية الفترة
              <input v-model="payForm.period_start" type="date" />
            </label>
            <label v-if="payForm.payMode==='month'">نهاية الفترة
              <input :value="payPeriodEnd" type="date" disabled style="opacity:.6" />
            </label>
            <label v-else>نهاية الفترة
              <input v-model="payForm.period_end" type="date" :min="payForm.period_start" />
            </label>
            <label>طريقة الدفع
              <select v-model="payForm.paySelector">
                <option value="cash">نقداً</option>
                <option v-for="a in payAccounts" :key="a.id" :value="a.id">
                  {{ a.name }}{{ a.bank ? ' - ' + a.bank : '' }}
                </option>
              </select>
            </label>
            <label>تاريخ الدفعة<input v-model="payForm.day" type="date" /></label>
            <template v-if="payForm.paySelector !== 'cash'">
              <label>اسم المحوِّل<input v-model="payForm.sender_name" placeholder="اسم صاحب الحساب المرسِل" /></label>
              <label>الرقم المرجعي<input v-model="payForm.reference_no" placeholder="رقم الحوالة" dir="ltr" /></label>
            </template>
            <label class="span2">ملاحظة<input v-model="payForm.note" /></label>
            <label class="span2 receipt-label">
              إشعار الدفع (اختياري)
              <div class="receipt-pick">
                <label class="btn sm secondary" style="cursor:pointer;margin:0">
                  <span v-html="icon('paperclip',14)" />
                  {{ receiptFile ? receiptFile.name : 'اختر صورة أو PDF' }}
                  <input type="file" accept="image/*,application/pdf" style="display:none"
                    @change="receiptFile = $event.target.files[0] || null" />
                </label>
                <button v-if="receiptFile" class="icon-btn xs" @click="receiptFile=null" v-html="icon('close',13)" title="إزالة" />
              </div>
            </label>
          </div>
        </div>
        <footer>
          <button class="btn primary" @click="addPayment" :disabled="saving">{{ saving?'جاري…':'تسجيل الدفعة' }}</button>
        </footer>
      </div>
    </div>
    <!-- Edit Payment modal -->
    <div v-if="showEditPayModal" class="modal-wrap in" @click.self="showEditPayModal=false">
      <div class="modal" style="max-width:420px">
        <header>
          <h3>تعديل الدفعة</h3>
          <button class="icon-btn" @click="showEditPayModal=false" v-html="icon('close',22)" />
        </header>
        <div class="modal-body">
          <div class="form cols">
            <label>المبلغ (₪)<input v-model.number="editPayForm.amount" type="number" min="0.01" step="0.01" /></label>
            <label class="span2">نوع الفترة
              <div class="type-toggle">
                <button type="button" class="toggle-btn" :class="{active: editPayForm.payMode==='month'}" @click="editPayForm.payMode='month'">شهر واحد</button>
                <button type="button" class="toggle-btn" :class="{active: editPayForm.payMode==='range'}" @click="editPayForm.payMode='range'">من تاريخ إلى تاريخ</button>
              </div>
            </label>
            <label>بداية الفترة
              <input v-model="editPayForm.period_start" type="date" />
            </label>
            <label v-if="editPayForm.payMode==='month'">نهاية الفترة
              <input :value="editPayPeriodEnd" type="date" disabled style="opacity:.6" />
            </label>
            <label v-else>نهاية الفترة
              <input v-model="editPayForm.period_end" type="date" :min="editPayForm.period_start" />
            </label>
            <label>طريقة الدفع
              <select v-model="editPayForm.paySelector">
                <option value="cash">نقداً</option>
                <option v-for="a in payAccounts" :key="a.id" :value="a.id">
                  {{ a.name }}{{ a.bank ? ' - ' + a.bank : '' }}
                </option>
              </select>
            </label>
            <label>تاريخ الدفعة<input v-model="editPayForm.day" type="date" /></label>
            <template v-if="editPayForm.paySelector !== 'cash'">
              <label>اسم المحوِّل<input v-model="editPayForm.sender_name" /></label>
              <label>الرقم المرجعي<input v-model="editPayForm.reference_no" dir="ltr" /></label>
            </template>
            <label class="span2">ملاحظة<input v-model="editPayForm.note" /></label>
            <label class="span2 receipt-label">
              إشعار الدفع
              <div class="receipt-pick">
                <a v-if="editPayForm.receipt_path && !editPayFile" :href="editPayForm.receipt_path"
                   target="_blank" class="btn sm secondary" style="display:inline-flex;align-items:center;gap:5px">
                  <span v-html="icon('paperclip',13)" /> عرض الإشعار الحالي
                </a>
                <button v-if="editPayForm.receipt_path && !editPayFile" type="button"
                   class="icon-btn xs danger" @click="editPayForm.receipt_path=null;editPayForm.remove_receipt=true"
                   title="حذف الإشعار" v-html="icon('trash',13)" />
                <label class="btn sm secondary" style="cursor:pointer;margin:0">
                  <span v-html="icon('upload',13)" />
                  {{ editPayFile ? editPayFile.name : (editPayForm.receipt_path ? 'استبدال' : 'رفع إشعار') }}
                  <input type="file" accept="image/*,application/pdf" style="display:none"
                    @change="editPayFile=$event.target.files[0]||null; editPayForm.remove_receipt=false" />
                </label>
                <button v-if="editPayFile" class="icon-btn xs" @click="editPayFile=null" v-html="icon('close',13)" />
              </div>
            </label>
          </div>
        </div>
        <footer>
          <button class="btn" @click="showEditPayModal=false">إلغاء</button>
          <button class="btn primary" @click="saveEditPay" :disabled="saving">{{ saving?'جاري…':'حفظ التعديل' }}</button>
        </footer>
      </div>
    </div>

    <!-- Adjust Balance modal -->
    <div v-if="showAdjustBalance" class="modal-wrap in" @click.self="showAdjustBalance=false">
      <div class="modal" style="max-width:320px">
        <header>
          <h3>ضبط الرصيد</h3>
          <button class="icon-btn" @click="showAdjustBalance=false" v-html="icon('close',22)" />
        </header>
        <div class="modal-body">
          <p style="margin:0 0 14px;font-size:13px;color:var(--muted)">
            موجب (+) = رصيد دائن للمشترك &nbsp;·&nbsp; سالب (-) = مديونية
          </p>
          <label style="display:flex;flex-direction:column;gap:6px;font-size:13px;font-weight:600;color:var(--muted)">
            الرصيد (₪)
            <input v-model.number="adjustBalanceVal" type="number" step="0.01"
              style="border:1px solid var(--line);border-radius:8px;padding:8px 10px;background:var(--bg,#fff);color:var(--ink);font-size:16px;outline:none;width:100%;box-sizing:border-box"
              @focus="$event.target.select()" />
          </label>
        </div>
        <footer>
          <button class="btn" @click="showAdjustBalance=false">إلغاء</button>
          <button class="btn primary" @click="doAdjustBalance" :disabled="saving">
            {{ saving ? 'جاري…' : 'حفظ' }}
          </button>
        </footer>
      </div>
    </div>

    <!-- Wallet credit modal -->
    <div v-if="showWalletCreditModal" class="modal-wrap in" @click.self="showWalletCreditModal=false">
      <div class="modal" style="max-width:420px">
        <header>
          <h3>دفعة واردة</h3>
          <button class="icon-btn" @click="showWalletCreditModal=false" v-html="icon('close',22)" />
        </header>
        <div class="modal-body">
          <div class="form cols">
            <label>المبلغ (₪)<input v-model.number="walletCreditForm.amount" type="number" min="0.01" step="0.01" /></label>
            <label>تاريخ الدفعة<input v-model="walletCreditForm.day" type="date" /></label>
            <label class="span2">طريقة الدفع
              <select v-model="walletCreditForm.paySelector">
                <option value="cash">نقداً</option>
                <option v-for="a in payAccounts" :key="a.id" :value="a.id">
                  {{ a.name }}{{ a.bank ? ' - ' + a.bank : '' }}
                </option>
              </select>
            </label>
            <template v-if="walletCreditForm.paySelector !== 'cash'">
              <label>اسم المحوِّل<input v-model="walletCreditForm.sender_name" placeholder="اسم صاحب الحساب المرسِل" /></label>
              <label>الرقم المرجعي<input v-model="walletCreditForm.reference_no" dir="ltr" /></label>
            </template>
            <label class="span2">ملاحظة<input v-model="walletCreditForm.note" /></label>
            <label class="span2 receipt-label">
              إشعار الدفع (اختياري)
              <div class="receipt-pick">
                <label class="btn sm secondary" style="cursor:pointer;margin:0">
                  <span v-html="icon('paperclip',14)" />
                  {{ walletCreditFile ? walletCreditFile.name : 'اختر صورة أو PDF' }}
                  <input type="file" accept="image/*,application/pdf" style="display:none"
                    @change="walletCreditFile = $event.target.files[0] || null" />
                </label>
                <button v-if="walletCreditFile" class="icon-btn xs" @click="walletCreditFile=null" v-html="icon('close',13)" title="إزالة" />
              </div>
            </label>
          </div>
        </div>
        <footer>
          <button class="btn" @click="showWalletCreditModal=false">إلغاء</button>
          <button class="btn primary" @click="addWalletCredit" :disabled="saving">{{ saving?'جاري…':'تسجيل' }}</button>
        </footer>
      </div>
    </div>

    <!-- Wallet debit modal -->
    <div v-if="showWalletDebitModal" class="modal-wrap in" @click.self="showWalletDebitModal=false">
      <div class="modal" style="max-width:340px">
        <header>
          <h3>خصم / اشتراك</h3>
          <button class="icon-btn" @click="showWalletDebitModal=false" v-html="icon('close',22)" />
        </header>
        <div class="modal-body">
          <div class="form cols">
            <label>المبلغ (₪)<input v-model.number="walletDebitForm.amount" type="number" min="0.01" step="0.01" /></label>
            <label>التاريخ<input v-model="walletDebitForm.day" type="date" /></label>
            <label class="span2">ملاحظة<input v-model="walletDebitForm.note" /></label>
          </div>
        </div>
        <footer>
          <button class="btn" @click="showWalletDebitModal=false">إلغاء</button>
          <button class="btn primary" @click="addWalletDebit" :disabled="saving">{{ saving?'جاري…':'خصم' }}</button>
        </footer>
      </div>
    </div>

    <!-- Extend modal -->
    <div v-if="showExtend" class="modal-wrap in" @click.self="showExtend=false">
      <div class="modal" style="max-width:340px">
        <header>
          <h3>تمديد الاشتراك</h3>
          <button class="icon-btn" @click="showExtend=false" v-html="icon('close',22)" />
        </header>
        <div class="modal-body">
          <p style="margin:0 0 14px;font-size:13px;color:var(--muted)">
            تاريخ الانتهاء الحالي:
            <b style="color:var(--ink)">{{ sub?.expires_on ? fExpiry(sub.expires_on) : '—' }}</b>
          </p>
          <label style="display:flex;flex-direction:column;gap:6px;font-size:13px;font-weight:600;color:var(--muted)">
            عدد أيام التمديد
            <input v-model.number="extendDays" type="number" min="1" max="30"
              style="border:1px solid var(--line);border-radius:8px;padding:8px 10px;background:var(--bg,#fff);color:var(--ink);font-size:16px;outline:none;width:100%;box-sizing:border-box"
              @focus="$event.target.select()" />
          </label>
        </div>
        <footer>
          <button class="btn" @click="showExtend=false">إلغاء</button>
          <button class="btn primary" @click="doExtend" :disabled="saving || extendDays < 1">
            {{ saving ? 'جاري…' : 'تمديد' }}
          </button>
        </footer>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useApi } from '../../composables/useApi'
import { icon } from '../../composables/icons'
import { fMoney, fDay, fExpiry, fMonth } from '../../composables/format'
import { toast, fail } from '../../composables/toast'

const route  = useRoute()
const router = useRouter()
const { api } = useApi()

const loading      = ref(false)
const saving       = ref(false)
const sub          = ref(null)
const payments     = ref([])
const credits      = ref([])
const charges      = ref([])
const wallet       = ref(null)
const packages     = ref([])
const payAccounts  = ref([])
const tab          = ref('info')
const showWalletCreditModal = ref(false)
const showWalletDebitModal  = ref(false)
const walletCreditForm = ref({ amount: 0, day: '', paySelector: 'cash', sender_name: '', reference_no: '', note: '' })
const walletDebitForm  = ref({ amount: 0, day: '', note: '' })
const walletCreditFile = ref(null)
const showEdit     = ref(false)
const showPayModal   = ref(false)

function calcPeriodEnd(start, months = 1) {
  if (!start) return ''
  const [y, m, d] = start.split('-').map(Number)
  const em = m - 1 + parseInt(months)
  const ey = y + Math.floor(em / 12)
  const nm = em % 12
  const lastDay = new Date(ey, nm + 1, 0).getDate()
  const td = Math.min(d, lastDay)
  const t = new Date(ey, nm, td)
  t.setDate(t.getDate() - 1)
  const ty = t.getFullYear()
  const tm = String(t.getMonth() + 1).padStart(2, '0')
  const tdd = String(t.getDate()).padStart(2, '0')
  return `${ty}-${tm}-${tdd}`
}

const payPeriodEnd     = computed(() => calcPeriodEnd(payForm.value.period_start, 1))
const editPayPeriodEnd = computed(() => calcPeriodEnd(editPayForm.value.period_start, 1))
const showExtend         = ref(false)
const extendDays         = ref(3)
const showAdjustBalance  = ref(false)
const adjustBalanceVal   = ref(0)
const showEditPayModal   = ref(false)
const editPayForm        = ref({})
const editPayFile        = ref(null)
const editPayId          = ref(null)
const showPass     = ref({ bb: false, router: false, wifi: false })
const editForm     = ref({})
const payForm      = ref({ amount: 0, payMode: 'month', period_start: '', period_end: '', paySelector: 'cash', day: new Date().toISOString().slice(0,10), note: '', sender_name: '', reference_no: '' })
const receiptFile  = ref(null)

const subId = computed(() => Number(route.params.id) || null)
const today = new Date().toISOString().slice(0, 10)

const expiryClass = computed(() => {
  if (!sub.value?.expires_on) return ''
  const diff = (new Date(sub.value.expires_on.slice(0, 10) + 'T12:00:00Z') - new Date(today + 'T12:00:00Z')) / 86400000
  if (diff < 0) return 'red'
  if (diff <= 7) return 'amber'
  return 'green'
})

const suggestedAmount = computed(() => {
  if (!sub.value?.price) return null
  const walletBal = wallet.value?.balance ?? 0
  const due = sub.value.price - walletBal
  return Math.max(0, Math.round(due * 100) / 100)
})

function paymentLabel(p) {
  if (p.pay_account_name) return p.pay_account_name
  return { cash:'نقداً', bank:'بنك', jawwal:'جوال', transfer:'حوالة' }[p.method] || p.method || ''
}

async function copy(val) {
  try { await navigator.clipboard.writeText(val); toast('تم النسخ') } catch {}
}

async function load() {
  if (!subId.value) return
  loading.value = true
  try {
    const r = await api(`/admin/broadband/${subId.value}`)
    sub.value      = r.subscriber
    payments.value = r.payments || []
    credits.value  = r.credits  || []
    charges.value  = r.charges  || []
    wallet.value   = r.wallet   || null
  } catch(e) { fail(e) } finally { loading.value = false }
}

async function loadPackages() {
  try { packages.value = (await api('/admin/broadband/packages')).packages || [] }
  catch(e) { /* silent */ }
}

async function loadPayAccounts() {
  try { payAccounts.value = ((await api('/admin/pay-accounts')).rows || []).filter(a => a.active) }
  catch(e) { /* silent */ }
}

function openEdit() {
  editForm.value = { ...sub.value }
  if (editForm.value.start_date?.length  > 10) editForm.value.start_date  = editForm.value.start_date.slice(0,10)
  if (editForm.value.sub_start?.length   > 10) editForm.value.sub_start   = editForm.value.sub_start.slice(0,10)
  if (editForm.value.expires_on?.length  > 10) editForm.value.expires_on  = editForm.value.expires_on.slice(0,10)
  showEdit.value = true
}

function openExtend() {
  extendDays.value = 3
  showExtend.value = true
}

async function doExtend() {
  if (extendDays.value < 1) return
  saving.value = true
  try {
    const r = await api(`/admin/broadband/${subId.value}/extend`, { method: 'POST', data: { days: extendDays.value } })
    toast(`تم التمديد حتى ${fExpiry(r.expires_on)}`)
    showExtend.value = false
    load()
  } catch(e) { fail(e) } finally { saving.value = false }
}

function openAdjustBalance() {
  adjustBalanceVal.value = sub.value?.balance ?? 0
  showAdjustBalance.value = true
}

async function doAdjustBalance() {
  saving.value = true
  try {
    const r = await api(`/admin/broadband/${subId.value}/balance`, { method: 'PUT', data: { balance: adjustBalanceVal.value } })
    sub.value.balance = r.balance
    toast('تم تحديث الرصيد')
    showAdjustBalance.value = false
  } catch(e) { fail(e) } finally { saving.value = false }
}

function defaultPeriodStart() {
  const exp = sub.value?.expires_on
  if (!exp) return new Date().toISOString().slice(0, 7) + '-01'
  const expDate = exp.slice(0, 10)
  if (expDate >= today) {
    // Active: next period starts the day after current expiry
    const d = new Date(expDate + 'T12:00:00Z')
    d.setUTCDate(d.getUTCDate() + 1)
    return d.toISOString().slice(0, 10)
  }
  // Expired: start from 1st of current month
  return new Date().toISOString().slice(0, 7) + '-01'
}

function openPay() {
  const price   = sub.value?.price || 0
  const walBal  = wallet.value?.balance ?? 0
  const suggested = Math.max(0, Math.round((price - walBal) * 100) / 100)
  payForm.value = { amount: suggested || price, payMode: 'month', period_start: defaultPeriodStart(), period_end: '', paySelector: 'cash', day: today, note: '', sender_name: '', reference_no: '' }
  receiptFile.value = null
  showPayModal.value = true
}

async function saveEdit() {
  saving.value = true
  try {
    await api(`/admin/broadband/${subId.value}`, { method:'PUT', data: editForm.value })
    toast('تم التعديل')
    showEdit.value = false
    load()
  } catch(e) { fail(e) } finally { saving.value = false }
}

async function toggleActive() {
  try {
    await api(`/admin/broadband/${subId.value}`, { method:'PUT', data: { active: !sub.value.active } })
    load()
  } catch(e) { fail(e) }
}

async function del() {
  if (!confirm(`حذف مشترك "${sub.value.name}"؟ لا يمكن التراجع.`)) return
  try {
    await api(`/admin/broadband/${subId.value}`, { method:'DELETE' })
    toast('تم الحذف')
    router.push({ name: 'abb' })
  } catch(e) { fail(e) }
}

async function addPayment() {
  if (!payForm.value.amount) return
  saving.value = true
  try {
    const sel = payForm.value.paySelector
    let data
    const periodEnd = payForm.value.payMode === 'range' ? (payForm.value.period_end || '') : ''
    if (receiptFile.value) {
      data = new FormData()
      data.append('amount',         payForm.value.amount)
      data.append('period_start',   payForm.value.period_start || '')
      data.append('period_end',     periodEnd)
      data.append('day',            payForm.value.day)
      data.append('note',           payForm.value.note || '')
      data.append('method',         sel === 'cash' ? 'cash' : 'transfer')
      if (sel !== 'cash') {
        data.append('pay_account_id', sel)
        data.append('sender_name',    payForm.value.sender_name || '')
        data.append('reference_no',   payForm.value.reference_no || '')
      }
      data.append('receipt', receiptFile.value)
    } else {
      data = {
        amount:         payForm.value.amount,
        period_start:   payForm.value.period_start || '',
        period_end:     periodEnd,
        day:            payForm.value.day,
        note:           payForm.value.note,
        method:         sel === 'cash' ? 'cash' : 'transfer',
        pay_account_id: sel === 'cash' ? null : sel,
        sender_name:    sel === 'cash' ? '' : (payForm.value.sender_name || ''),
        reference_no:   sel === 'cash' ? '' : (payForm.value.reference_no || ''),
      }
    }
    await api(`/admin/broadband/${subId.value}/payments`, { method:'POST', data })
    toast('تم تسجيل الدفعة')
    showPayModal.value = false
    receiptFile.value = null
    load()
  } catch(e) { fail(e) } finally { saving.value = false }
}

function openEditPay(p) {
  editPayId.value   = p.id
  editPayFile.value = null
  const pStart = p.period_start || (p.for_month ? p.for_month + '-01' : '')
  const pEnd   = p.new_expires ? p.new_expires.slice(0, 10) : ''
  const autoEnd = pStart ? calcPeriodEnd(pStart, 1) : ''
  editPayForm.value = {
    amount:         p.amount,
    payMode:        (pEnd && pEnd !== autoEnd) ? 'range' : 'month',
    period_start:   pStart,
    period_end:     pEnd,
    day:            p.day,
    note:           p.note || '',
    sender_name:    p.sender_name || '',
    reference_no:   p.reference_no || '',
    receipt_path:   p.receipt_path || null,
    remove_receipt: false,
    paySelector:    p.pay_account_id ? p.pay_account_id : 'cash',
  }
  showEditPayModal.value = true
}

async function saveEditPay() {
  if (!editPayForm.value.amount) return
  saving.value = true
  try {
    const f    = editPayForm.value
    const sel  = f.paySelector
    let   data

    const isCash  = sel === 'cash'
    const editEnd = f.payMode === 'range' ? (f.period_end || '') : ''
    if (editPayFile.value) {
      // PHP ignores multipart body on PUT — use POST + _method spoofing
      data = new FormData()
      data.append('_method',        'PUT')
      data.append('amount',         f.amount)
      data.append('period_start',   f.period_start || '')
      data.append('period_end',     editEnd)
      data.append('day',            f.day)
      data.append('note',           f.note || '')
      data.append('method',         isCash ? 'cash' : 'transfer')
      data.append('pay_account_id', isCash ? '' : sel)
      data.append('sender_name',    isCash ? '' : (f.sender_name || ''))
      data.append('reference_no',   isCash ? '' : (f.reference_no || ''))
      data.append('receipt',        editPayFile.value)
      await api(`/admin/broadband-payments/${editPayId.value}`, { method: 'POST', data })
    } else {
      data = {
        amount:         f.amount,
        period_start:   f.period_start || '',
        period_end:     editEnd,
        day:            f.day,
        note:           f.note,
        method:         isCash ? 'cash' : 'transfer',
        pay_account_id: isCash ? null : sel,
        sender_name:    isCash ? '' : (f.sender_name || ''),
        reference_no:   isCash ? '' : (f.reference_no || ''),
        remove_receipt: f.remove_receipt ? 1 : 0,
      }
      await api(`/admin/broadband-payments/${editPayId.value}`, { method: 'PUT', data })
    }
    toast('تم التعديل')
    showEditPayModal.value = false
    load()
  } catch(e) { fail(e) } finally { saving.value = false }
}

async function delPayment(p) {
  if (!confirm('حذف هذه الدفعة؟')) return
  try { await api(`/admin/broadband-payments/${p.id}`, { method:'DELETE' }); load() } catch(e) { fail(e) }
}

const ledger = computed(() => {
  const rows = [
    ...credits.value.map(c => ({ ...c, type: 'credit' })),
    ...charges.value.map(c => ({ ...c, type: 'charge' })),
  ]
  rows.sort((a, b) => {
    const d = a.day.localeCompare(b.day)
    return d !== 0 ? d : (Number(a.created_at) - Number(b.created_at))
  })
  const opening = wallet.value?.opening ?? 0
  let bal = Number(opening)
  for (const r of rows) {
    bal = r.type === 'credit' ? bal + Number(r.amount) : bal - Number(r.amount)
    r.runBalance = Math.round(bal * 100) / 100
  }
  return [...rows].reverse()
})

const balanceClass = computed(() => {
  const b   = wallet.value?.balance ?? 0
  const lim = wallet.value?.credit_limit ?? 0
  if (b >= 0) return 'txt-ok'
  if (Math.abs(b) <= lim) return 'txt-warn'
  return 'txt-danger'
})

function openWalletCredit() {
  walletCreditForm.value = { amount: 0, day: today, paySelector: 'cash', sender_name: '', reference_no: '', note: '' }
  walletCreditFile.value = null
  showWalletCreditModal.value = true
}

function openWalletDebit() {
  walletDebitForm.value = { amount: sub.value?.price || 0, day: today, note: '' }
  showWalletDebitModal.value = true
}

async function addWalletCredit() {
  if (!walletCreditForm.value.amount) return
  saving.value = true
  try {
    const f   = walletCreditForm.value
    const sel = f.paySelector
    let   data
    if (walletCreditFile.value) {
      data = new FormData()
      data.append('amount',          f.amount)
      data.append('day',             f.day)
      data.append('note',            f.note || '')
      data.append('method',          sel === 'cash' ? 'cash' : 'transfer')
      if (sel !== 'cash') {
        data.append('pay_account_id', sel)
        data.append('sender_name',    f.sender_name || '')
        data.append('reference_no',   f.reference_no || '')
      }
      data.append('receipt', walletCreditFile.value)
    } else {
      data = {
        amount:          f.amount,
        day:             f.day,
        note:            f.note,
        method:          sel === 'cash' ? 'cash' : 'transfer',
        pay_account_id:  sel === 'cash' ? null : sel,
        sender_name:     sel === 'cash' ? '' : (f.sender_name || ''),
        reference_no:    sel === 'cash' ? '' : (f.reference_no || ''),
      }
    }
    await api(`/admin/broadband/${subId.value}/credits`, { method: 'POST', data })
    toast('تم تسجيل الدفعة')
    showWalletCreditModal.value = false
    walletCreditFile.value = null
    load()
  } catch(e) { fail(e) } finally { saving.value = false }
}

async function addWalletDebit() {
  if (!walletDebitForm.value.amount) return
  saving.value = true
  try {
    await api(`/admin/broadband/${subId.value}/charges`, { method: 'POST', data: walletDebitForm.value })
    toast('تم الخصم')
    showWalletDebitModal.value = false
    load()
  } catch(e) { fail(e) } finally { saving.value = false }
}

async function delWalletEntry(e) {
  if (!confirm('حذف هذه الحركة؟')) return
  try {
    const url = e.type === 'credit'
      ? `/admin/broadband-credits/${e.id}`
      : `/admin/broadband-charges/${e.id}`
    await api(url, { method: 'DELETE' })
    load()
  } catch(err) { fail(err) }
}

watch(subId, (id) => { if (id) { tab.value = 'info'; showPass.value = {bb:false,router:false,wifi:false}; load() } else { router.push({name:'abb'}) } }, { immediate: true })

loadPackages()
loadPayAccounts()
</script>

<style scoped>
.status-strip    { display: flex; gap: 10px; flex-wrap: wrap; background: var(--surface); border: 1px solid var(--line); border-radius: 12px; padding: 12px 16px; margin-bottom: 14px }
.status-item     { display: flex; flex-direction: column; gap: 3px; min-width: 70px }
.status-lbl      { font-size: 11px; color: var(--muted); font-weight: 600 }
.status-val      { font-size: 15px; font-weight: 700 }
.tab-bar         { display: flex; gap: 2px; border-bottom: 2px solid var(--line); margin-bottom: 14px }
.tab-bar button  { background: none; border: none; padding: 8px 14px; font-size: 14px; color: var(--muted); cursor: pointer; border-bottom: 2px solid transparent; margin-bottom: -2px; display: flex; align-items: center; gap: 5px }
.tab-bar button.on { color: var(--primary); border-bottom-color: var(--primary); font-weight: 600 }
.tab-cnt         { background: var(--primary-soft); color: var(--primary); border-radius: 10px; padding: 1px 6px; font-size: 11px; font-weight: 700 }
.info-grid       { display: grid; grid-template-columns: 1fr 1fr; gap: 14px }
@media (max-width: 540px) { .info-grid { grid-template-columns: 1fr } }
.info-sec        { background: var(--surface); border: 1px solid var(--line); border-radius: 12px; overflow: hidden }
.info-sec-title  { font-size: 11px; font-weight: 700; color: var(--muted); padding: 10px 14px 6px; border-bottom: 1px solid var(--line); text-transform: uppercase; letter-spacing: .4px }
.info-row        { display: flex; justify-content: space-between; align-items: center; padding: 8px 14px; border-bottom: 1px solid var(--line); font-size: 13px }
.info-row:last-child { border-bottom: none }
.info-lbl        { color: var(--muted); flex-shrink: 0 }
.info-val        { font-weight: 600; text-align: left; word-break: break-all }
.dir-ltr         { direction: ltr }
.cred-row        { display: flex; align-items: center; gap: 4px }
.icon-btn.xs     { width: 26px; height: 26px; padding: 0; display: grid; place-items: center }
.badge.sm        { font-size: 11px; padding: 2px 7px }
.form-section    { font-size: 12px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .5px; padding: 14px 0 6px; border-bottom: 1px solid var(--line); margin-bottom: 4px }
.form-section:first-child { padding-top: 0 }
.transfer-meta   { color: var(--primary); font-size: 11px }
.for-month-badge { display:inline-block; background:color-mix(in srgb,var(--primary) 12%,transparent); color:var(--primary); border-radius:4px; padding:1px 6px; font-size:11px; font-weight:600; margin-left:4px }
.period-badge    { display:inline-flex; align-items:center; gap:3px; background:color-mix(in srgb,var(--primary) 10%,transparent); color:var(--primary); border-radius:4px; padding:1px 7px; font-size:11px; font-weight:600; margin-left:4px }
.receipt-label { display: flex; flex-direction: column; gap: 6px; font-size: 12px; font-weight: 600; color: var(--muted) }
.receipt-pick  { display: flex; align-items: center; gap: 6px }
.balance-hint  { display: flex; align-items: center; gap: 6px; padding: 8px 12px; border-radius: 8px; font-size: 12px; margin-bottom: 10px }
.balance-hint.credit { background: color-mix(in srgb, var(--ok) 12%, transparent); color: var(--ok) }
.balance-hint.debt   { background: color-mix(in srgb, var(--danger) 12%, transparent); color: var(--danger) }
.field-hint    { font-size: 11px; color: var(--muted); margin-top: 3px; display: flex; align-items: center; gap: 4px }
.link-btn      { background: none; border: none; padding: 0; color: var(--primary); cursor: pointer; font-size: 11px; text-decoration: underline }
.badge.gray    { background: var(--surface); color: var(--muted); border: 1px solid var(--line) }
.wallet-card   { background:var(--surface); border:1px solid var(--line); border-radius:12px; padding:16px; margin-bottom:14px }
.wallet-kpis   { display:grid; grid-template-columns:repeat(4,1fr); gap:12px }
@media (max-width:540px) { .wallet-kpis { grid-template-columns:repeat(2,1fr) } }
.wallet-kpi    { display:flex; flex-direction:column; gap:4px }
.wallet-kpi-lbl { font-size:11px; color:var(--muted); font-weight:600 }
.wallet-kpi-val { font-size:18px; font-weight:700 }
.wallet-limit  { margin-top:12px; padding-top:10px; border-top:1px solid var(--line); font-size:13px; color:var(--muted) }
.ledger-list   { border:1px solid var(--line); border-radius:12px; overflow:hidden }
.ledger-head   { display:grid; grid-template-columns:90px 1fr 110px 110px 32px; gap:8px; padding:8px 12px; background:var(--surface); font-size:11px; font-weight:700; color:var(--muted); border-bottom:1px solid var(--line) }
.ledger-row    { display:grid; grid-template-columns:90px 1fr 110px 110px 32px; gap:8px; padding:9px 12px; border-bottom:1px solid var(--line); align-items:center; font-size:13px }
.ledger-row:last-child { border-bottom:none }
.ledger-day    { font-size:12px; color:var(--muted) }
.ledger-note   { display:flex; align-items:center; gap:6px; flex-wrap:wrap; min-width:0 }
.ledger-note-main { font-weight:500 }
.ledger-meta   { font-size:11px; color:var(--muted) }
.ledger-badge  { font-size:10px; border-radius:4px; padding:1px 5px; font-weight:700 }
.badge-credit  { background:color-mix(in srgb,var(--ok) 15%,transparent); color:var(--ok) }
.badge-debit   { background:color-mix(in srgb,var(--danger) 12%,transparent); color:var(--danger) }
.txt-ok        { color:var(--ok) }
.txt-warn      { color:#f59e0b }
.txt-danger    { color:var(--danger) }
</style>
