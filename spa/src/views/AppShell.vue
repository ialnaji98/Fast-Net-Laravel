<template>
  <div class="shell" :class="{ emp: !auth.isAdmin }">
    <!-- Sidebar -->
    <aside class="side">
      <div class="brand">
        <svg width="36" height="36" viewBox="0 0 48 48" style="flex:none">
          <circle cx="24" cy="24" r="22" fill="var(--primary-soft)" stroke="var(--primary)" stroke-width="2"/>
          <text x="24" y="31" text-anchor="middle" font-size="22" font-weight="700" fill="var(--primary)">ف</text>
        </svg>
        <div>
          <b>{{ settings.networkName }}</b>
          <small>{{ auth.isAdmin ? 'لوحة الإدارة' : 'بوابة الموظف' }}</small>
        </div>
      </div>
      <nav>
        <template v-for="item in navItems" :key="item.key || item.label">
          <span v-if="item.type === 'group'" class="nav-grp">{{ item.label }}</span>
          <a v-else href="#" :class="{ on: activeKey === item.key }" @click.prevent="go(item.key)">
            <span v-html="icon(item.icon, 20)" />
            <span>{{ item.label }}</span>
          </a>
        </template>
      </nav>
      <button class="side-theme" @click="theme.toggle()">
        <span v-html="themeIcon" />
        {{ theme.mode === 'dark' ? 'وضع فاتح' : 'وضع داكن' }}
      </button>
      <a class="side-me" href="#" @click.prevent="go('me')">
        <div class="av av-def" :class="avColor" style="width:34px;height:34px;border-radius:50%;font-size:14px;font-weight:700;display:inline-grid;place-items:center">
          {{ (auth.user?.name || '?')[0] }}
        </div>
        <div>
          <b>{{ auth.user?.name }}</b>
          <small>حسابي</small>
        </div>
      </a>
    </aside>

    <!-- Main content -->
    <main class="view">
      <Suspense>
        <component :is="currentView" :key="activeKey" @reload="reload" @navigate="go" />
        <template #fallback>
          <div style="display:grid;place-items:center;min-height:200px;color:var(--muted)">جاري التحميل…</div>
        </template>
      </Suspense>
    </main>

    <!-- Bottom tabbar (mobile) -->
    <nav class="tabbar">
      <a v-for="item in tabItems" :key="item.key" :class="{ on: activeKey === item.key }" href="#" @click.prevent="go(item.key)">
        <span v-html="icon(item.icon, 24)" />
        <span>{{ item.label }}</span>
      </a>
      <a v-if="showMore" :class="{ on: showMoreSheet }" href="#" @click.prevent="showMoreSheet = true">
        <span v-html="icon('settings', 24)" />
        <span>المزيد</span>
      </a>
    </nav>

    <!-- More sheet (mobile overlay) -->
    <Teleport to="body">
      <div v-if="showMoreSheet" class="modal-wrap in" @click.self="showMoreSheet = false">
        <div class="modal">
          <header>
            <h3>القوائم</h3>
            <button class="icon-btn" @click="showMoreSheet = false" v-html="icon('close', 22)" />
          </header>
          <div class="modal-body" style="padding:8px 10px 20px">
            <div class="list">
              <a v-for="item in flatNav" :key="item.key" class="list-row" href="#" @click.prevent="go(item.key); showMoreSheet = false">
                <span v-html="icon(item.icon, 18)" style="color:var(--primary)" />
                {{ item.label }}
              </a>
            </div>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, computed, defineAsyncComponent } from 'vue'
import { useAuthStore } from '../stores/auth'
import { useSettingsStore } from '../stores/settings'
import { useThemeStore } from '../stores/theme'
import { icon } from '../composables/icons'

const auth = useAuthStore()
const settings = useSettingsStore()
const theme = useThemeStore()

const showMoreSheet = ref(false)
const themeIcon = computed(() => icon(theme.mode === 'dark' ? 'sun' : 'moon', 18))

const AV_TINTS = ['blue', 'green', 'teal', 'indigo', 'amber']
const avColor = computed(() => {
  const name = auth.user?.name || ''
  let h = 0
  for (const c of name) h = (h * 31 + c.charCodeAt(0)) >>> 0
  return AV_TINTS[h % AV_TINTS.length]
})

const VIEWS = {
  dash:       defineAsyncComponent(() => import('./admin/DashView.vue')),
  attendance: defineAsyncComponent(() => import('./admin/AttendanceView.vue')),
  atasks:     defineAsyncComponent(() => import('./admin/TasksView.vue')),
  finance:    defineAsyncComponent(() => import('./admin/FinanceView.vue')),
  asubs:      defineAsyncComponent(() => import('./admin/SubscribersView.vue')),
  aacc:       defineAsyncComponent(() => import('./admin/AccountsView.vue')),
  abb:        defineAsyncComponent(() => import('./broadband/BroadbandView.vue')),
  adevices:   defineAsyncComponent(() => import('./devices/DevicesView.vue')),
  acards:     defineAsyncComponent(() => import('./admin/CardSalesView.vue')),
  adist:      defineAsyncComponent(() => import('./admin/DistributorsView.vue')),
  apurch:     defineAsyncComponent(() => import('./admin/CardPurchasesView.vue')),
  acardstock: defineAsyncComponent(() => import('./admin/CardStockView.vue')),
  aicards:    defineAsyncComponent(() => import('./admin/IspCardsView.vue')),
  atpls:      defineAsyncComponent(() => import('./admin/CardTemplatesView.vue')),
  acats:      defineAsyncComponent(() => import('./admin/CardCatsView.vue')),
  apay:       defineAsyncComponent(() => import('./admin/PayAccountsView.vue')),
  atrade:     defineAsyncComponent(() => import('./admin/TradeReportView.vue')),
  aexp:       defineAsyncComponent(() => import('./admin/ExpensesView.vue')),
  asms:       defineAsyncComponent(() => import('./admin/SmsView.vue')),
  ainv:       defineAsyncComponent(() => import('./admin/InventoryAdminView.vue')),
  emps:       defineAsyncComponent(() => import('./admin/EmployeesView.vue')),
  aleave:     defineAsyncComponent(() => import('./admin/LeavesView.vue')),
  aroles:     defineAsyncComponent(() => import('./admin/RolesView.vue')),
  settings:   defineAsyncComponent(() => import('./admin/SettingsView.vue')),
  help:       defineAsyncComponent(() => import('./admin/HelpView.vue')),
  emp:        defineAsyncComponent(() => import('./admin/EmployeeDetailView.vue')),
  dist:       defineAsyncComponent(() => import('./admin/DistributorDetailView.vue')),
  asub:       defineAsyncComponent(() => import('./admin/SubscriberDetailView.vue')),
  home:       defineAsyncComponent(() => import('./employee/HomeView.vue')),
  tasks:      defineAsyncComponent(() => import('./employee/TasksView.vue')),
  inv:        defineAsyncComponent(() => import('./employee/InventoryView.vue')),
  money:      defineAsyncComponent(() => import('./employee/MoneyView.vue')),
  leave:      defineAsyncComponent(() => import('./employee/LeaveView.vue')),
  history:    defineAsyncComponent(() => import('./employee/HistoryView.vue')),
  me:         defineAsyncComponent(() => import('./employee/ProfileView.vue')),
  bb:         defineAsyncComponent(() => import('./broadband/BbSubView.vue')),
}

const ADMIN_NAV = [
  { type: 'group', label: 'المتابعة اليومية' },
  { key: 'dash',       label: 'لوحة التحكم',         icon: 'dashboard' },
  { key: 'attendance', label: 'الحضور',               icon: 'clock' },
  { key: 'atasks',     label: 'المهام',               icon: 'tasks' },
  { key: 'finance',    label: 'المالية',              icon: 'money' },
  { type: 'group', label: 'الشبكة والمشتركون' },
  { key: 'asubs',      label: 'المشتركون',            icon: 'wifi' },
  { key: 'aacc',       label: 'حسابات الشبكة',        icon: 'user' },
  { key: 'abb',        label: 'مشتركو البرودباند',    icon: 'wifi' },
  { key: 'adevices',   label: 'الأجهزة والراوترات',  icon: 'wifi' },
  { type: 'group', label: 'التجارة والمالية' },
  { key: 'acards',     label: 'بيع البطاقات',         icon: 'card' },
  { key: 'adist',      label: 'الموزعون',             icon: 'users' },
  { key: 'apurch',     label: 'مشتريات البطاقات',     icon: 'inbox' },
  { key: 'acardstock', label: 'مخزون البطاقات',       icon: 'card' },
  { key: 'aicards',    label: 'بطاقات المزود',        icon: 'card' },
  { key: 'atpls',      label: 'قوالب الاختصار',       icon: 'settings' },
  { key: 'acats',      label: 'أنواع البطاقات',       icon: 'card' },
  { key: 'apay',       label: 'حسابات الحوالات',      icon: 'wallet' },
  { key: 'atrade',     label: 'المبيعات والمشتريات',  icon: 'chart' },
  { key: 'aexp',       label: 'المصروفات',            icon: 'money' },
  { key: 'asms',       label: 'الرسائل SMS',          icon: 'phone' },
  { type: 'group', label: 'الإدارة والإعدادات' },
  { key: 'ainv',       label: 'المخزون',              icon: 'inbox' },
  { key: 'emps',       label: 'الموظفون',             icon: 'users' },
  { key: 'aleave',     label: 'الإجازات',             icon: 'calendar' },
  { key: 'aroles',     label: 'الأدوار والصلاحيات',  icon: 'lock' },
  { key: 'settings',   label: 'الإعدادات',            icon: 'settings' },
  { key: 'help',       label: 'دليل الاستخدام',       icon: 'book' },
]

const empNav = computed(() => {
  const n = [
    { key: 'home',  label: 'الرئيسية', icon: 'home' },
    { key: 'tasks', label: 'مهامي',    icon: 'tasks' },
    { key: 'inv',   label: 'المخزون',  icon: 'inbox' },
    { key: 'money', label: 'الرواتب',  icon: 'wallet' },
  ]
  if (auth.hasPerm('attendance',  'view')) n.push({ key: 'attendance', label: 'الحضور',         icon: 'clock' })
  if (auth.hasPerm('tasks',       'view')) n.push({ key: 'atasks',     label: 'مهام الموظفين',  icon: 'tasks' })
  if (auth.hasPerm('broadband',   'view')) n.push({ key: 'abb',        label: 'البرودباند',     icon: 'wifi' })
  if (auth.hasPerm('devices',     'view')) n.push({ key: 'adevices',   label: 'الأجهزة',       icon: 'wifi' })
  if (auth.hasPerm('cards',       'view')) n.push({ key: 'acards',     label: 'البطاقات',       icon: 'card' })
  if (auth.hasPerm('distributors','view')) n.push({ key: 'adist',      label: 'الموزعين',       icon: 'users' })
  if (auth.hasPerm('trade',       'view')) n.push({ key: 'atrade',     label: 'المبيعات',       icon: 'chart' })
  if (auth.hasPerm('expenses',    'view')) n.push({ key: 'aexp',       label: 'المصروفات',      icon: 'money' })
  if (auth.hasPerm('leaves',      'view')) n.push({ key: 'aleave',     label: 'الإجازات',       icon: 'calendar' })
  n.push({ key: 'me', label: 'حسابي', icon: 'user' })
  return n
})

const navItems = computed(() => auth.isAdmin ? ADMIN_NAV : empNav.value)
const flatNav  = computed(() => navItems.value.filter(x => x.type !== 'group'))
const tabItems = computed(() => flatNav.value.slice(0, 5))
const showMore = computed(() => auth.isAdmin || flatNav.value.length > 5)

const activeKey = ref('')

function go(key) {
  activeKey.value = key
  window.history.replaceState(null, '', '#/' + key)
}

function initFromHash() {
  const hash = window.location.hash.slice(2).split('?')[0]
  const allKeys = Object.keys(VIEWS)
  const first = flatNav.value[0]?.key || (auth.isAdmin ? 'dash' : 'home')
  activeKey.value = allKeys.includes(hash) ? hash : first
}
initFromHash()
window.addEventListener('hashchange', initFromHash)

const currentView = computed(() => VIEWS[activeKey.value] || (auth.isAdmin ? VIEWS.dash : VIEWS.home))

const reload = () => {
  const k = activeKey.value
  activeKey.value = ''
  setTimeout(() => { activeKey.value = k }, 10)
}
</script>
