import { createRouter, createWebHashHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const routes = [
  { path: '/login', name: 'login', component: () => import('../views/LoginView.vue'), meta: { guest: true } },
  { path: '/setup', name: 'setup', component: () => import('../views/SetupView.vue'), meta: { guest: true } },
  { path: '/store', name: 'store', component: () => import('../views/StoreView.vue') },
  { path: '/', name: 'app', component: () => import('../views/AppShell.vue'), meta: { requiresAuth: true } },
  { path: '/:pathMatch(.*)*', redirect: '/' },
]

const router = createRouter({ history: createWebHashHistory(), routes })

router.beforeEach((to) => {
  const auth = useAuthStore()
  if (to.meta.requiresAuth && !auth.token) return { name: 'login' }
  if (to.meta.guest && auth.token) return { path: '/' }
})

export default router
