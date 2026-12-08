import { createRouter, createWebHashHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const routes = [
  { path: '/login', name: 'login', component: () => import('../views/LoginView.vue'), meta: { guest: true } },
  { path: '/setup', name: 'setup', component: () => import('../views/SetupView.vue'), meta: { guest: true } },
  { path: '/store',  name: 'store',  component: () => import('../views/StoreView.vue') },
  { path: '/palpay', name: 'palpay', component: () => import('../views/PalPayStoreView.vue') },
  {
    path: '/',
    component: () => import('../views/AppShell.vue'),
    meta: { requiresAuth: true },
    children: [
      // Admin
      { path: 'dash',         name: 'dash',         component: () => import('../views/admin/DashView.vue') },
      { path: 'attendance',   name: 'attendance',   component: () => import('../views/admin/AttendanceView.vue') },
      { path: 'atasks',       name: 'atasks',       component: () => import('../views/admin/TasksView.vue') },
      { path: 'finance',      name: 'finance',      component: () => import('../views/admin/FinanceView.vue') },
      { path: 'asubs',        name: 'asubs',        component: () => import('../views/admin/SubscribersView.vue') },
      { path: 'asub/:id',     name: 'asub',         component: () => import('../views/admin/SubscriberDetailView.vue') },
      { path: 'aacc',         name: 'aacc',         component: () => import('../views/admin/AccountsView.vue') },
      { path: 'abb',          name: 'abb',          component: () => import('../views/broadband/BroadbandView.vue') },
      { path: 'bb/:id',       name: 'bb',           component: () => import('../views/broadband/BbSubView.vue') },
      { path: 'adevices',     name: 'adevices',     component: () => import('../views/devices/DevicesView.vue') },
      { path: 'acards',       name: 'acards',       component: () => import('../views/admin/CardSalesView.vue') },
      { path: 'adist',        name: 'adist',        component: () => import('../views/admin/DistributorsView.vue') },
      { path: 'dist',         name: 'dist',         component: () => import('../views/admin/DistributorDetailView.vue') },
      { path: 'apurch',       name: 'apurch',       component: () => import('../views/admin/CardPurchasesView.vue') },
      { path: 'acardstock',   name: 'acardstock',   component: () => import('../views/admin/CardStockView.vue') },
      { path: 'aicards',      name: 'aicards',      component: () => import('../views/admin/IspCardsView.vue') },
      { path: 'ajawwal',      name: 'ajawwal',      component: () => import('../views/admin/JawwalOrdersView.vue') },
      { path: 'astoreorders', name: 'astoreorders', component: () => import('../views/admin/StoreOrdersView.vue') },
      { path: 'apalpay',      name: 'apalpay',      component: () => import('../views/admin/PalPayOrdersView.vue') },
      { path: 'atpls',        name: 'atpls',        component: () => import('../views/admin/CardTemplatesView.vue') },
      { path: 'acats',        name: 'acats',        component: () => import('../views/admin/CardCatsView.vue') },
      { path: 'apay',         name: 'apay',         component: () => import('../views/admin/PayAccountsView.vue') },
      { path: 'afunds',       name: 'afunds',       component: () => import('../views/admin/FundsView.vue') },
      { path: 'asals',        name: 'asals',        component: () => import('../views/admin/SalariesView.vue') },
      { path: 'aexp',         name: 'aexp',         component: () => import('../views/admin/ExpensesView.vue') },
      { path: 'asms',         name: 'asms',         component: () => import('../views/admin/SmsView.vue') },
      { path: 'ainv',         name: 'ainv',         component: () => import('../views/admin/InventoryAdminView.vue') },
      { path: 'emps',         name: 'emps',         component: () => import('../views/admin/EmployeesView.vue') },
      { path: 'emp/:id',      name: 'emp',          component: () => import('../views/admin/EmployeeDetailView.vue') },
      { path: 'aleave',       name: 'aleave',       component: () => import('../views/admin/LeavesView.vue') },
      { path: 'aroles',       name: 'aroles',       component: () => import('../views/admin/RolesView.vue') },
      { path: 'settings',     name: 'settings',     component: () => import('../views/admin/SettingsView.vue') },
      { path: 'backup',       name: 'backup',       component: () => import('../views/admin/BackupView.vue') },
      { path: 'help',         name: 'help',         component: () => import('../views/admin/HelpView.vue') },
      // Employee
      { path: 'home',         name: 'home',         component: () => import('../views/employee/HomeView.vue') },
      { path: 'tasks',        name: 'tasks',        component: () => import('../views/employee/TasksView.vue') },
      { path: 'inv',          name: 'inv',          component: () => import('../views/employee/InventoryView.vue') },
      { path: 'money',        name: 'money',        component: () => import('../views/employee/MoneyView.vue') },
      { path: 'leave',        name: 'leave',        component: () => import('../views/employee/LeaveView.vue') },
      { path: 'history',      name: 'history',      component: () => import('../views/employee/HistoryView.vue') },
      { path: 'me',           name: 'me',           component: () => import('../views/employee/ProfileView.vue') },
    ],
  },
  { path: '/:pathMatch(.*)*', redirect: '/' },
]

const router = createRouter({ history: createWebHashHistory(), routes })

// Map detail route names to their list route name (for active nav highlight)
const DETAIL_TO_LIST = { bb: 'abb', asub: 'asubs', emp: 'emps', dist: 'adist' }

router.beforeEach((to) => {
  const auth = useAuthStore()
  if (to.meta.requiresAuth && !auth.token) return { name: 'login' }
  if (to.meta.guest && auth.token) return '/'
  // Redirect bare / to the right home view
  if (to.path === '/' && auth.token) return { name: auth.isAdmin ? 'dash' : 'home' }
})

export { DETAIL_TO_LIST }
export default router
