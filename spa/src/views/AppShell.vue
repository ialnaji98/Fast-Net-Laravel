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
        <RouterView />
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
        <span style="position:relative;display:flex">
          <span v-html="icon('more', 24)" />
          <span v-if="notifs.unread" class="tab-notif-dot" />
        </span>
        <span>القائمة</span>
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
            <h3>التنقل</h3>
            <button class="icon-btn" @click="showMoreSheet = false" v-html="icon('close', 22)" />
          </header>
          <div class="modal-body" style="padding:12px 14px 24px">

            <!-- Quick actions row -->
            <div class="more-quick">
              <button class="more-qbtn" @click="go('me'); showMoreSheet=false">
                <img v-if="auth.user?.avatar" class="av" style="width:34px;height:34px" :src="auth.user.avatar" :alt="(auth.user?.name||'?')[0]" />
                <div v-else class="av av-def" :class="avColor" style="width:34px;height:34px;font-size:14px;font-weight:700">{{ (auth.user?.name||'?')[0] }}</div>
                <span class="more-qlabel">{{ auth.user?.name }}</span>
              </button>
              <button class="more-qbtn" @click="showMoreSheet=false; showNotifs=true">
                <span class="more-bell-wrap">
                  <span v-html="icon('bell', 26)" />
                  <span v-if="notifs.unread" class="more-bell-badge">{{ notifs.unread > 9 ? '9+' : notifs.unread }}</span>
                </span>
                <span class="more-qlabel">الإشعارات</span>
              </button>
              <button class="more-qbtn" @click="theme.toggle()">
                <span v-html="themeIcon" />
                <span class="more-qlabel">{{ theme.mode === 'dark' ? 'فاتح' : 'داكن' }}</span>
              </button>
            </div>

            <!-- Admin: grouped navigation -->
            <template v-if="auth.isAdmin">
              <template v-for="group in groupedNav" :key="group.label">
                <div class="more-grp">{{ group.label }}</div>
                <div class="list" style="margin-bottom:10px">
                  <a v-for="item in group.items" :key="item.key" class="list-row" href="#"
                     :class="{ on: activeKey === item.key }"
                     @click.prevent="go(item.key); showMoreSheet=false">
                    <span v-html="icon(item.icon, 18)" style="color:var(--primary)" />
                    {{ item.label }}
                  </a>
                </div>
              </template>
            </template>

            <!-- Employee: flat navigation -->
            <template v-else>
              <div class="list">
                <a v-for="item in flatNav" :key="item.key" class="list-row" href="#"
                   :class="{ on: activeKey === item.key }"
                   @click.prevent="go(item.key); showMoreSheet=false">
                  <span v-html="icon(item.icon, 18)" style="color:var(--primary)" />
                  {{ item.label }}
                </a>
              </div>
            </template>

          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useSettingsStore } from '../stores/settings'
import { useThemeStore } from '../stores/theme'
import { useNotificationsStore } from '../stores/notifications'
import { icon } from '../composables/icons'
import { fDT } from '../composables/format'
import { DETAIL_TO_LIST } from '../router/index'

const router   = useRouter()
const route    = useRoute()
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


const ADMIN_NAV = [
  { type: 'group', label: 'المتابعة اليومية' },
  { key: 'dash',       label: 'لوحة التحكم',         icon: 'dashboard' },
  { key: 'home',       label: 'حضوري',                icon: 'fingerprint' },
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
  { key: 'apalpay',     label: 'طلبات PalPay',       icon: 'wallet' },
  { key: 'adist',      label: 'الموزعون',             icon: 'users' },
  { key: 'apurch',     label: 'مشتريات البطاقات',     icon: 'inbox' },
  { key: 'acardstock', label: 'مخزون البطاقات',       icon: 'card' },
  { key: 'aicards',    label: 'بطاقات المزود',        icon: 'card' },
  { key: 'atpls',      label: 'قوالب الاختصار',       icon: 'settings' },
  { key: 'acats',      label: 'أنواع البطاقات',       icon: 'card' },
  { key: 'apay',       label: 'حسابات الحوالات',      icon: 'wallet' },
  { key: 'afunds',     label: 'الصناديق',             icon: 'money' },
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

// Map detail route names back to their list key for active-nav highlight
const activeKey = computed(() => {
  const name = route.name
  return DETAIL_TO_LIST[name] || name || ''
})

function go(key) {
  navSearch.value = ''
  router.push({ name: key })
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

/* Tabbar notification dot */
.tab-notif-dot {
  position: absolute; top: -2px; left: -2px;
  width: 8px; height: 8px; border-radius: 50%;
  background: var(--danger); border: 2px solid var(--surface);
}

/* More sheet */
.more-quick { display: flex; gap: 8px; margin-bottom: 14px; padding-bottom: 14px; border-bottom: 1px solid var(--line); }
.more-qbtn {
  flex: 1; display: flex; flex-direction: column; align-items: center; gap: 6px;
  padding: 10px 6px 8px; border: 1px solid var(--line); border-radius: 12px;
  background: var(--surface-2); cursor: pointer; min-width: 0; color: var(--ink);
}
.more-qbtn:hover { background: var(--surface); }
.more-qlabel { font-size: 11px; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 100%; }
.more-bell-wrap { position: relative; display: flex; }
.more-bell-badge {
  position: absolute; top: -5px; left: -5px;
  background: var(--danger); color: #fff;
  border-radius: 99px; font-size: 9px; font-weight: 700;
  padding: 1px 4px; min-width: 14px; text-align: center; line-height: 14px;
}
.more-grp {
  font-size: 11px; font-weight: 700; color: var(--muted);
  letter-spacing: .05em; text-transform: uppercase;
  padding: 10px 2px 5px;
}
.list-row.on { background: var(--primary-soft); color: var(--primary); }
</style>
