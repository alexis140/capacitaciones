<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { RouterLink, RouterView, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import AppIcon from '@/components/AppIcon.vue'
import NotificationBell from '@/components/notifications/NotificationBell.vue'

const authStore = useAuthStore()
const route = useRoute()
const sidebarOpen = ref(false)
const sidebarCollapsed = ref(false)
const userMenuOpen = ref(false)
const userMenuWrap = ref(null)

const menuItems = [
  { name: 'Inicio', path: '/', icon: 'home' },
  { name: 'Capacitaciones', path: '/capacitaciones', icon: 'book' },
  { name: 'Inscripción', path: '/inscripciones', icon: 'users', adminOnly: true },
  { name: 'Colaboradores', path: '/colaboradores', icon: 'users', adminOnly: true },
  { name: 'Instituciones facilitadoras', path: '/instituciones', icon: 'home', adminOnly: true },
  { name: 'Facilitadores', path: '/facilitadores', icon: 'users', adminOnly: true },
  { name: 'Diplomas', path: '/diplomas', icon: 'file', adminOnly: true },
  { name: 'Evidencias', path: '/evidencias', icon: 'file', adminOnly: true },
  { name: 'Usuarios', path: '/usuarios', icon: 'users', adminOnly: true },
  { name: 'Respaldos', path: '/respaldos', icon: 'chart', adminOnly: true },
  { name: 'Reportes', path: '/reportes', icon: 'chart', adminOnly: true },
  { name: 'Diagnóstico de necesidades', path: '/diagnosticos', icon: 'file', adminOnly: true },
]

const visibleMenuItems = computed(() => authStore.isAdmin ? menuItems : [
  { name: 'Mi progreso', path: '/', icon: 'chart' },
  { name: 'Mis evidencias', path: '/mis-evidencias', icon: 'file' },
  { name: 'Mis diplomas', path: '/mis-diplomas', icon: 'file' },
  { name: 'Diagnóstico de necesidades', path: '/mis-necesidades', icon: 'book' },
])
const fechaActual = new Intl.DateTimeFormat('es-SV', {
  weekday: 'long', day: 'numeric', month: 'long', year: 'numeric',
}).format(new Date())
const anioActual = new Date().getFullYear()

const isMobileLayout = () => window.matchMedia('(max-width: 860px)').matches

const toggleSidebar = () => {
  if (isMobileLayout()) {
    sidebarOpen.value = !sidebarOpen.value
    return
  }
  sidebarCollapsed.value = !sidebarCollapsed.value
}

const closeTransientMenus = (event) => {
  if (event.key === 'Escape') {
    userMenuOpen.value = false
    sidebarOpen.value = false
    return
  }
  if (event.type === 'pointerdown' && userMenuWrap.value && !userMenuWrap.value.contains(event.target)) {
    userMenuOpen.value = false
  }
}

onMounted(() => {
  document.addEventListener('pointerdown', closeTransientMenus)
  document.addEventListener('keydown', closeTransientMenus)
})

onBeforeUnmount(() => {
  document.removeEventListener('pointerdown', closeTransientMenus)
  document.removeEventListener('keydown', closeTransientMenus)
})

const handleLogout = async () => {
  userMenuOpen.value = false
  sidebarOpen.value = false
  await authStore.logout()
}
</script>

<template>
  <div class="app-shell" :class="{ 'sidebar-collapsed': sidebarCollapsed }">
    <button v-if="sidebarOpen" class="sidebar-backdrop" aria-label="Cerrar menú" @click="sidebarOpen = false"></button>

    <aside class="sidebar" :class="{ 'sidebar-open': sidebarOpen }">
      <RouterLink to="/" class="brand" title="Capacitaciones ITCHA" @click="sidebarOpen = false">
        <img class="brand-logo" src="/itcha-logo.png?v=2" alt="Logo de ITCHA" />
        <div class="brand-copy"><strong>ITCHA</strong><span>INSTITUTO TECNOLÓGICO<br>DE CHALATENANGO</span></div>
      </RouterLink>

      <nav id="main-navigation" class="main-nav" aria-label="Navegación principal">
        <RouterLink
          v-for="item in visibleMenuItems"
          :key="item.path"
          :to="item.path"
          class="nav-link"
          :class="{ 'nav-link-active': item.path === '/' ? route.path === '/' : route.path.startsWith(item.path) }"
          :title="sidebarCollapsed ? item.name : undefined"
          @click="sidebarOpen = false"
        >
          <span class="nav-icon" aria-hidden="true"><AppIcon :name="item.icon" /></span>
          <span>{{ item.name }}</span>
        </RouterLink>
      </nav>
    </aside>

    <div class="app-main">
      <header class="topbar">
        <div class="topbar-heading">
          <button class="menu-toggle" :aria-label="isMobileLayout() ? (sidebarOpen ? 'Cerrar menú' : 'Abrir menú') : (sidebarCollapsed ? 'Expandir menú' : 'Plegar menú')" :aria-expanded="isMobileLayout() ? sidebarOpen : !sidebarCollapsed" aria-controls="main-navigation" @click="toggleSidebar"><AppIcon name="menu" /></button>
          <div><strong>Capacitaciones ITCHA</strong><span>Sistema de Gestión de Capacitaciones</span></div>
        </div>
        <div class="topbar-actions">
          <span class="topbar-date">{{ fechaActual }}</span>
          <NotificationBell v-if="authStore.isAdmin" />
          <div ref="userMenuWrap" class="user-menu-wrap">
            <button class="user-menu-trigger" type="button" aria-haspopup="menu" :aria-expanded="userMenuOpen" @click="userMenuOpen = !userMenuOpen">
              <span class="account-avatar">{{ (authStore.nombreUsuario || 'U').slice(0, 1).toUpperCase() }}</span>
              <span class="user-menu-copy"><strong>{{ authStore.nombreUsuario }}</strong><small>{{ authStore.user?.rol === 'admin' ? 'Administrador' : 'Docente / Colaborador' }}</small></span>
              <span class="user-menu-chevron">⌄</span>
            </button>
            <div v-if="userMenuOpen" class="user-menu-panel" role="menu">
              <button type="button" role="menuitem" @click="handleLogout">Cerrar sesión</button>
            </div>
          </div>
        </div>
      </header>

      <main class="page-content">
        <RouterView v-slot="{ Component }">
          <component :is="Component" :key="route.name" />
        </RouterView>
      </main>
      <footer class="app-footer"><span>© {{ anioActual }} Instituto Tecnológico de Chalatenango (ITCHA)</span><span>Capacitaciones ITCHA · v1.0</span></footer>
    </div>
  </div>
</template>
