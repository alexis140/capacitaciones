import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const routes = [
  {
    path: '/login',
    name: 'Login',
    component: () => import('@/views/auth/LoginView.vue'),
    meta: { requiresAuth: false },
  },
  {
    path: '/',
    component: () => import('@/layouts/AdminLayout.vue'),
    meta: { requiresAuth: true },
    children: [
      {
        path: '',
        name: 'Dashboard',
        component: () => import('@/views/dashboard/DashboardView.vue'),
        meta: { requiresAuth: true },
      },
      {
        path: 'mis-evidencias',
        component: () => import('@/views/records/MisEvidencias.vue'),
        meta: { docente: true },
      },
      {
        path: 'mis-diplomas',
        component: () => import('@/views/records/MisEvidencias.vue'),
        meta: { docente: true },
      },
      {
        path: 'mis-necesidades',
        component: () => import('@/views/records/MisNecesidades.vue'),
        meta: { docente: true },
      },
      {
        path: 'capacitaciones',
        name: 'Capacitaciones',
        component: () => import('@/views/training/CapacitacionesView.vue'),
        meta: { requiresAuth: true, requiresAdmin: true },
      },
      {
        path: 'colaboradores',
        name: 'Colaboradores',
        component: () => import('@/views/people/ColaboradoresView.vue'),
        meta: { requiresAuth: true, requiresAdmin: true },
      },
      {
        path: 'inscripciones',
        name: 'Inscripciones',
        component: () => import('@/views/training/InscripcionesView.vue'),
        meta: { requiresAuth: true, requiresAdmin: true },
      },
      {
        path: 'registros-capacitacion',
        redirect: '/capacitaciones#registros-colaboradores',
      },
      {
        path: 'instituciones',
        name: 'Instituciones',
        component: () => import('@/views/management/CatalogoView.vue'),
        props: { tipo: 'instituciones' },
        meta: { requiresAdmin: true },
      },
      {
        path: 'facilitadores',
        name: 'Facilitadores',
        component: () => import('@/views/management/CatalogoView.vue'),
        props: { tipo: 'facilitadores' },
        meta: { requiresAdmin: true },
      },
      {
        path: 'usuarios',
        name: 'Usuarios',
        component: () => import('@/views/people/UsuariosView.vue'),
        meta: { requiresAuth: true, requiresAdmin: true },
      },
      {
        path: 'respaldos',
        name: 'Respaldos',
        component: () => import('@/views/records/RespaldosView.vue'),
        meta: { requiresAuth: true, requiresAdmin: true },
      },
      {
        path: 'reportes',
        name: 'Reportes',
        component: () => import('@/views/reports/ReportesView.vue'),
        meta: { requiresAuth: true, requiresAdmin: true },
      },
      {
        path: 'diagnosticos',
        name: 'Diagnosticos',
        component: () => import('@/views/records/DiagnosticosView.vue'),
        meta: { requiresAuth: true, requiresAdmin: true },
      },
      {
        path: 'diplomas',
        name: 'Diplomas',
        component: () => import('@/views/records/DiplomasView.vue'),
        meta: { requiresAuth: true, requiresAdmin: true },
      },
      {
        path: 'evidencias',
        name: 'Evidencias',
        component: () => import('@/views/records/EvidenciasView.vue'),
        meta: { requiresAuth: true, requiresAdmin: true },
      },
    ],
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/',
  },
]

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes,
  scrollBehavior(to) {
    if (to.hash === '#registros-colaboradores') return { el: to.hash }
  },
})

router.beforeEach(async (to, from, next) => {
  const authStore = useAuthStore()
  if (authStore.isAuthenticated && !authStore.sessionChecked) {
    await authStore.fetchUser()
  }

  if (to.meta.requiresAuth && !authStore.isAuthenticated) {
    next('/login')
    return
  }

  if ((to.meta.requiresAdmin && !authStore.isAdmin) || (to.meta.docente && authStore.isAdmin)) {
    next('/')
    return
  }

  if (to.path === '/login' && authStore.isAuthenticated) {
    next('/')
    return
  }

  next()
})

export default router
