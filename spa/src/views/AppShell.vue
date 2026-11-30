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
        <!-- Search -->
        <div class="nav-search-wrap">
          <span class="nav-si" v-html="icon('search', 13)" />
          <input v-model="navSearch" class="nav-search" placeholder="بحث في القوائم…" />
          <button v-if="navSearch" class="nav-sc" @click="navSearch=''" v-html="icon('close', 12)" />
        </div>

        <!-- Search results -->
        <template v-if="navSearch">
          <a v-for="item in searchResults" :key="item.key"
             href="#" :class="{ on: activeKey === item.key }"
             @click.prevent="go(item.key)">
            <span v-html="icon(item.icon, 20)" />
            <span>{{ item.label }}</span>
          </a>
          <div v-if="!searchResults.length" class="nav-no-results">لا توجد نتائج</div>
        </template>

        <!-- Grouped collapsible (admin) -->
        <template v-else-if="auth.isAdmin">
          <template v-for="group in groupedNav" :key="group.label">
            <button class="nav-grp-btn" @click="toggleGroup(group.label)">
              <span>{{ group.label }}</span>
              <span class="nav-grp-chev" :class="{ open: !collapsedGroups.has(group.label) }" v-html="icon('chevdown', 13)" />
            </button>
            <template v-if="!collapsedGroups.has(group.label)">
              <a v-for="item in group.items" :key="item.key"
                 href="#" :class="{ on: activeKey === item.key }"
                 @click.prevent="go(item.key)">
                <span v-html="icon(item.icon, 20)" />
                <span>{{ item.label }}</span>
              </a>
            </template>
          </template>
        </template>

        <!-- Flat (employee) -->
        <template v-else>
          <a v-for="item in flatNav" :key="item.key"
             href="#" :class="{ on: activeKey === item.key }"
             @click.prevent="go(item.key)">
            <span v-html="icon(item.icon, 20)" />
            <span>{{ item.label }}</span>
          </a>
        </template>
      </nav>
      <button class="side-theme" @click="theme.toggle()">
        <span v-html="themeIcon" />
        {{ theme.mode === 'dark' ? 'وضع فاتح' : 'وضع داكن' }}
      </button>

      <!-- Notifications bell -->
      <button class="side-bell" @click="showNotifs=true">
        <span v-html="icon('bell',20)" />
        <span class="bell-label">الإشعارات</span>
        <span v-if="notifs.unread" class="bell-badge">{{ notifs.unread > 9 ? '9+' : notifs.unread }}</span>
      </button>

      <a class="side-me" href="#" @click.prevent="go('me')">
        <img v-if="auth.user?.avatar" class="av" style="width:34px;height:34px;" :src="auth.user.avatar" :alt="(auth.user?.name||'?')[0]" />
        <div v-else class="av av-def" :class="avColor" style="width:34px;height:34px;font-size:14px;font-weight:700;">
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

    <!-- Notifications panel -->
    <Teleport to="body">
      <div v-if="showNotifs" class="modal-wrap in" @click.self="showNotifs=false">
        <div class="modal notif-panel" style="max-width:400px">
          <header>
            <h3>الإشعارات</h3>
            <div style="display:flex;gap:8px;align-items:center">
              <button v-if="notifs.unread" class="btn sm" @click="notifs.markAllRead()" style="font-size:12px">قراءة الكل</button>
              <button class="icon-btn" @click="showNotifs=false" v-html="icon('close',22)" />
            </div>
          </header>
          <div class="notif-list">
            <div v-if="!notifs.items.length" class="empty-state" style="padding:32px 0">لا توجد إشعارات</div>
            <div v-for="n in notifs.items" :key="n.id"
              class="notif-row"
              :class="{ unread: !n.read_at }"
              @click="onNotifClick(n)">
              <span class="notif-dot" v-if="!n.read_at" />
              <div class="notif-body">
                <div class="notif-title">{{ n.title }}</div>
                <div v-if="n.body" class="notif-sub">{{ n.body }}</div>
                <div class="notif-time">{{ fDT(n.created_at) }}</div>
              </div>
              <span class="notif-type-icon" v-html="icon(notifIcon(n.type), 16)" />
            </div>
          </div>
        </div>
      </div>
    </Teleport>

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
import { ref, computed, defineAsyncComponent, onMounted, onUnmounted } from 'vue'
import { useAuthStore } from '../stores/auth'
import { useSettingsStore } from '../stores/settings'
import { useThemeStore } from '../stores/theme'
import { useNotificationsStore } from '../stores/notifications'
import { icon } from '../composables/icons'
import { fDT } from '../composables/format'

const auth     = useAuthStore()
const settings = useSettingsStore()
const theme    = useThemeStore()
const notifs   = useNotificationsStore()

const showMoreSheet = ref(false)
const showNotifs    = ref(false)

onMounted(() => notifs.startPolling())
onUnmounted(() => notifs.stopPolling())

function notifIcon(type) {
  return { task_assigned: 'tasks', task_submitted: 'check', task_closed: 'check', task_reopened: 'refresh' }[type] || 'bell'
}

function onNotifClick(n) {
  if (!n.read_at) notifs.markRead(n.id)
  if (n.task_id) {
    showNotifs.value = false
    go(auth.isAdmin ? 'atasks' : 'tasks')
  }
}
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
  astoreorders: defineAsyncComponent(() => import('./admin/StoreOrdersView.vue')),
  atpls:      defineAsyncComponent(() => import('./admin/CardTemplatesView.vue')),
  acats:      defineAsyncComponent(() => import('./admin/CardCatsView.vue')),
  apay:       defineAsyncComponent(() => import('./admin/PayAccountsView.vue')),
  atrade:     defineAsyncComponent(() => import('./admin/TradeReportView.vue')),
  asals:      defineAsyncComponent(() => import('./admin/SalariesView.vue')),
  aexp:       defineAsyncComponent(() => import('./admin/ExpensesView.vue')),
  asms:       defineAsyncComponent(() => import('./admin/SmsView.vue')),
  ainv:       defineAsyncComponent(() => import('./admin/InventoryAdminView.vue')),
  emps:       defineAsyncComponent(() => import('./admin/EmployeesView.vue')),
  aleave:     defineAsyncComponent(() => import('./admin/LeavesView.vue')),
  aroles:     defineAsyncComponent(() => import('./admin/RolesView.vue')),
  settings:   defineAsyncComponent(() => import('./admin/SettingsView.vue')),
  backup:     defineAsyncComponent(() => import('./admin/BackupView.vue')),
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
  { key: 'astoreorders', label: 'طلبات المتجر',       icon: 'inbox' },
  { key: 'adist',      label: 'الموزعون',             icon: 'users' },
  { key: 'apurch',     label: 'مشتريات البطاقات',     icon: 'inbox' },
  { key: 'acardstock', label: 'مخزون البطاقات',       icon: 'card' },
  { key: 'aicards',    label: 'بطاقات المزود',        icon: 'card' },
  { key: 'atpls',      label: 'قوالب الاختصار',       icon: 'settings' },
  { key: 'acats',      label: 'أنواع البطاقات',       icon: 'card' },
  { key: 'apay',       label: 'حسابات الحوالات',      icon: 'wallet' },
  { key: 'atrade',     label: 'المبيعات والمشتريات',  icon: 'chart' },
  { key: 'asals',      label: 'الرواتب',              icon: 'wallet' },
  { key: 'aexp',       label: 'المصروفات',            icon: 'money' },
  { key: 'asms',       label: 'الرسائل SMS',          icon: 'phone' },
  { type: 'group', label: 'الإدارة والإعدادات' },
  { key: 'ainv',       label: 'المخزون',              icon: 'inbox' },
  { key: 'emps',       label: 'الموظفون',             icon: 'users' },
  { key: 'aleave',     label: 'الإجازات',             icon: 'calendar' },
  { key: 'aroles',     label: 'الأدوار والصلاحيات',  icon: 'lock' },
  { key: 'settings',   label: 'الإعدادات',            icon: 'settings' },
  { key: 'backup',     label: 'النسخ الاحتياطي',      icon: 'inbox' },
  { key: 'help',       label: 'دليل الاستخدام',       icon: 'book' },
]

const empNav = computed(() => {
  const n = [
    { key: 'home',    label: 'الرئيسية',       icon: 'home' },
    { key: 'tasks',   label: 'مهامي',           icon: 'tasks' },
    { key: 'leave',   label: 'إجازاتي',         icon: 'calendar' },
    { key: 'money',   label: 'الرواتب والسلف',  icon: 'wallet' },
    { key: 'history', label: 'سجل الحضور',      icon: 'clock' },
    { key: 'inv',     label: 'المخزون',          icon: 'inbox' },
  ]
  if (auth.hasPerm('attendance',  'view')) n.push({ key: 'attendance', label: 'حضور الموظفين',   icon: 'clock' })
  if (auth.hasPerm('tasks',       'view')) n.push({ key: 'atasks',     label: 'مهام الموظفين',   icon: 'tasks' })
  if (auth.hasPerm('broadband',   'view')) n.push({ key: 'abb',        label: 'البرودباند',      icon: 'wifi' })
  if (auth.hasPerm('devices',     'view')) n.push({ key: 'adevices',   label: 'الأجهزة',         icon: 'wifi' })
  if (auth.hasPerm('cards',       'view')) n.push({ key: 'acards',     label: 'البطاقات',        icon: 'card' })
  if (auth.hasPerm('distributors','view')) n.push({ key: 'adist',      label: 'الموزعين',        icon: 'users' })
  if (auth.hasPerm('trade',       'view')) n.push({ key: 'atrade',     label: 'المبيعات',        icon: 'chart' })
  if (auth.hasPerm('expenses',    'view')) n.push({ key: 'aexp',       label: 'المصروفات',       icon: 'money' })
  if (auth.hasPerm('leaves',      'view')) n.push({ key: 'aleave',     label: 'إجازات الموظفين', icon: 'calendar' })
  if (auth.hasPerm('subscribers', 'view')) n.push({ key: 'asubs',      label: 'المشتركون',       icon: 'wifi' })
  if (auth.hasPerm('accounts',    'view')) n.push({ key: 'aacc',       label: 'حسابات الشبكة',  icon: 'user' })
  if (auth.hasPerm('finance',     'view')) n.push({ key: 'finance',    label: 'المالية',         icon: 'money' })
  if (auth.hasPerm('inventory',   'view')) n.push({ key: 'ainv',       label: 'المخزون',         icon: 'inbox' })
  if (auth.hasPerm('employees',   'view')) n.push({ key: 'emps',       label: 'الموظفون',        icon: 'users' })
  n.push({ key: 'me', label: 'حسابي', icon: 'user' })
  return n
})

const navItems = computed(() => auth.isAdmin ? ADMIN_NAV : empNav.value)
const flatNav  = computed(() => navItems.value.filter(x => x.type !== 'group'))
const tabItems = computed(() => flatNav.value.slice(0, 5))
const showMore = computed(() => auth.isAdmin || flatNav.value.length > 5)

// Grouped structure for collapsible admin nav
const groupedNav = computed(() => {
  const groups = []
  let cur = null
  for (const item of ADMIN_NAV) {
    if (item.type === 'group') { cur = { label: item.label, items: [] }; groups.push(cur) }
    else if (cur) cur.items.push(item)
  }
  return groups
})

// Collapsed groups (persisted)
function loadCollapsed() {
  try { return new Set(JSON.parse(localStorage.getItem('nav-collapsed') || '[]')) } catch { return new Set() }
}
const collapsedGroups = ref(loadCollapsed())

function toggleGroup(label) {
  const s = new Set(collapsedGroups.value)
  s.has(label) ? s.delete(label) : s.add(label)
  collapsedGroups.value = s
  try { localStorage.setItem('nav-collapsed', JSON.stringify([...s])) } catch {}
}

// Nav search
const navSearch = ref('')
const searchResults = computed(() => {
  const q = navSearch.value.trim()
  if (!q) return []
  return flatNav.value.filter(item => item.label.includes(q))
})

const activeKey = ref('')

function go(key) {
  activeKey.value = key
  navSearch.value = ''
  window.history.replaceState(null, '', '#/' + key)
  // Auto-expand group containing this key
  if (collapsedGroups.value.size) {
    for (const group of groupedNav.value) {
      if (group.items.some(i => i.key === key)) {
        const s = new Set(collapsedGroups.value)
        if (s.has(group.label)) {
          s.delete(group.label)
          collapsedGroups.value = s
          try { localStorage.setItem('nav-collapsed', JSON.stringify([...s])) } catch {}
        }
        break
      }
    }
  }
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

<style scoped>
/* Nav search */
.nav-search-wrap {
  position: relative; display: flex; align-items: center;
  margin: 6px 10px 8px; flex-shrink: 0;
}
.nav-si {
  position: absolute; right: 9px; color: var(--muted);
  pointer-events: none; display: flex; flex-shrink: 0;
}
.nav-search {
  width: 100%; border: 1px solid var(--line); border-radius: 8px;
  padding: 6px 30px 6px 28px; background: var(--surface-2, var(--surface));
  color: var(--ink); font-size: 12px; outline: none;
  transition: border-color .15s; box-sizing: border-box;
}
.nav-search:focus { border-color: var(--primary) }
.nav-sc {
  position: absolute; left: 7px; background: none; border: none;
  cursor: pointer; color: var(--muted); display: flex; padding: 0;
}
.nav-no-results { font-size: 12px; color: var(--muted); text-align: center; padding: 12px 0 }

/* Collapsible group header */
.nav-grp-btn {
  display: flex; align-items: center; justify-content: space-between;
  width: 100%; padding: 10px 16px 4px; margin: 0;
  background: none; border: none; cursor: pointer;
  color: var(--muted); font-size: 11px; font-weight: 700;
  letter-spacing: .04em; text-transform: uppercase;
  border-top: 1px solid var(--line);
}
.nav-grp-btn:first-child { border-top: none }
.nav-grp-chev { display: flex; transition: transform .2s; color: var(--muted) }
.nav-grp-chev.open { transform: rotate(180deg) }

.side-bell {
  display: flex; align-items: center; gap: 10px;
  width: 100%; padding: 10px 16px; margin: 0;
  background: none; border: none; cursor: pointer;
  color: var(--muted); font-size: 14px; position: relative;
  border-radius: 8px; transition: background .15s;
}
.side-bell:hover { background: var(--surface-2); color: var(--ink) }
.bell-label { flex: 1; text-align: right }
.bell-badge {
  position: absolute; top: 6px; left: 10px;
  background: var(--danger, #e53e3e); color: #fff;
  border-radius: 10px; font-size: 10px; font-weight: 700;
  padding: 1px 5px; min-width: 16px; text-align: center;
  line-height: 14px;
}
.notif-panel .notif-list { max-height: 70vh; overflow-y: auto }
.notif-row {
  display: flex; align-items: flex-start; gap: 10px;
  padding: 12px 16px; border-bottom: 1px solid var(--line);
  cursor: pointer; transition: background .12s; position: relative;
}
.notif-row:hover { background: var(--surface-2) }
.notif-row.unread { background: var(--primary-soft) }
.notif-row.unread:hover { background: color-mix(in srgb, var(--primary-soft) 70%, var(--surface-2)) }
.notif-dot {
  width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0;
  background: var(--primary); margin-top: 5px;
}
.notif-body  { flex: 1; min-width: 0 }
.notif-title { font-size: 14px; font-weight: 600; margin-bottom: 2px }
.notif-sub   { font-size: 12px; color: var(--muted); margin-bottom: 3px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis }
.notif-time  { font-size: 11px; color: var(--muted) }
.notif-type-icon { flex-shrink: 0; color: var(--muted); margin-top: 2px }
</style>
