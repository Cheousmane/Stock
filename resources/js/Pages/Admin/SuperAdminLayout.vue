<template>
  <div class="min-h-screen min-h-dvh dash-mesh text-text-primary antialiased selection:bg-[var(--dash-accent)]/20">
    <!-- Fond ambiant -->
    <div class="pointer-events-none fixed inset-0 z-0" aria-hidden="true">
      <div class="absolute -top-32 left-1/4 h-72 w-72 rounded-full bg-[var(--dash-accent)]/10 blur-3xl" />
      <div class="absolute top-1/3 -right-24 h-80 w-80 rounded-full bg-[var(--dash-accent-soft)]/15 blur-3xl" />
    </div>

    <Transition name="fade">
      <div v-if="sidebarOpen" class="fixed inset-0 z-40 bg-neutral-950/50 backdrop-blur-sm lg:hidden" @click="sidebarOpen = false" />
    </Transition>

    <!-- Sidebar -->
    <aside
      class="fixed inset-y-0 left-0 z-50 flex flex-col w-[min(272px,85vw)] border-r border-sidebar-border/80 bg-sidebar-surface/95 backdrop-blur-xl transition-[width,transform] duration-200 ease-out shadow-[4px_0_24px_-12px_rgb(0_0_0/0.18)]"
      :class="[sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0', sidebarCollapsed ? 'lg:w-[84px]' : 'lg:w-[272px]']"
    >
      <!-- Brand -->
      <div class="flex items-center gap-3 h-[68px] px-4 border-b border-sidebar-border/70 shrink-0">
        <router-link to="/admin/dashboard" class="group flex items-center gap-3 min-w-0 flex-1">
          <AppLogo :size="40" />
          <span class="min-w-0 overflow-hidden transition-opacity duration-100" :class="sidebarCollapsed ? 'lg:w-0 lg:opacity-0' : 'w-auto opacity-100'">
            <span class="block text-sm font-semibold tracking-tight text-sidebar-text leading-tight whitespace-nowrap">Super Admin</span>
            <span class="block text-[11px] text-sidebar-text-secondary whitespace-nowrap">Gestio</span>
          </span>
        </router-link>
        <button @click="sidebarCollapsed = !sidebarCollapsed" class="hidden lg:flex items-center justify-center w-7 h-7 rounded-lg text-sidebar-text-secondary hover:text-sidebar-text hover:bg-sidebar-surface-hover border border-transparent hover:border-sidebar-border transition-all" :class="{ 'rotate-180': sidebarCollapsed }" :title="$t('header.collapse')">
          <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18.75 19.5l-7.5-7.5 7.5-7.5" /></svg>
        </button>
        <button @click="sidebarOpen = false" class="lg:hidden p-2 rounded-lg hover:bg-sidebar-surface-hover text-sidebar-text-secondary">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
        </button>
      </div>

      <!-- État système -->
      <div class="px-3 pt-3" :class="sidebarCollapsed ? 'lg:px-2' : ''">
        <div class="flex items-center gap-2 px-2.5 py-2 rounded-lg" :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
          <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
          <p class="text-[11px] text-sidebar-text-secondary truncate" :class="sidebarCollapsed ? 'lg:hidden' : ''">{{ $t('admin.operational') }} · {{ time }}</p>
        </div>
      </div>

      <!-- Navigation -->
      <nav ref="navRef" data-tour="admin-navigation" class="flex-1 px-3 py-3 space-y-4 overflow-y-auto overflow-x-hidden custom-scrollbar">
        <div v-for="section in navSections" :key="section.title">
          <p class="px-3 mb-1.5 text-[10px] font-extrabold uppercase tracking-[0.16em] text-sidebar-text-secondary/80" :class="sidebarCollapsed ? 'lg:text-center lg:px-0' : ''">{{ sidebarCollapsed ? '· · ·' : section.title }}</p>
          <div class="space-y-0.5">
            <router-link
              v-for="item in section.items" :key="item.to" :to="item.to" :title="sidebarCollapsed ? item.label : ''"
              @click="sidebarOpen = false"
              class="group flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-[13px] font-medium transition-colors duration-150"
              :class="[isActive(item.to) ? 'bg-[var(--dash-accent)]/[0.08] text-[var(--dash-accent)]' : 'text-sidebar-text-secondary hover:text-sidebar-text hover:bg-sidebar-surface-hover', sidebarCollapsed ? 'lg:justify-center lg:px-0' : '']"
            >
              <span class="flex items-center justify-center w-8 h-8 rounded-lg shrink-0 transition-colors" :class="isActive(item.to) ? 'bg-[var(--dash-accent)]/10 text-[var(--dash-accent)]' : 'text-sidebar-text-secondary group-hover:text-sidebar-text'">
                <component :is="item.icon" class="w-[18px] h-[18px]" />
              </span>
              <span class="flex-1 min-w-0 truncate" :class="sidebarCollapsed ? 'lg:hidden' : ''">{{ item.label }}</span>
              <span v-if="item.badge && !sidebarCollapsed" class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-semibold" :class="item.badgeTone">{{ item.badge }}</span>
            </router-link>
          </div>
        </div>
      </nav>

      <!-- Bas sidebar -->
      <div class="p-3 border-t border-sidebar-border/70 space-y-1 bg-sidebar-surface/60">
        <router-link to="/dashboard" @click="sidebarOpen = false" class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-[13px] font-medium text-sidebar-text-secondary hover:text-sidebar-text hover:bg-sidebar-surface-hover transition-colors" :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''" :title="$t('admin.back_to_app')">
          <svg class="w-[18px] h-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" /></svg>
          <span class="truncate" :class="sidebarCollapsed ? 'lg:hidden' : ''">{{ $t('admin.back_app') }}</span>
        </router-link>
        <div class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg" :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
          <span class="flex items-center justify-center w-8 h-8 rounded-full bg-[var(--dash-accent)] text-white text-xs font-semibold shrink-0">{{ userInitial }}</span>
          <div class="min-w-0 flex-1 leading-tight" :class="sidebarCollapsed ? 'lg:hidden' : ''">
            <p class="text-[13px] font-medium text-sidebar-text truncate">{{ userName || t('header.administrator') }}</p>
            <p class="text-[11px] text-sidebar-text-secondary truncate">{{ $t('admin.super_admin') }}</p>
          </div>
          <button @click="logout" :title="$t('common.logout')" class="p-1.5 rounded-md text-sidebar-text-secondary hover:text-rose-500 hover:bg-rose-500/10 transition-colors shrink-0" :class="sidebarCollapsed ? 'lg:hidden' : ''">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" /></svg>
          </button>
        </div>
      </div>
    </aside>

    <!-- Colonne principale -->
    <div class="relative z-10 flex flex-col min-h-screen min-w-0 transition-[margin] duration-200 ease-out" :class="sidebarCollapsed ? 'lg:ml-[84px]' : 'lg:ml-[272px]'">
      <!-- Topbar -->
      <header class="sticky top-0 z-30 border-b border-border/60 bg-surface/80 backdrop-blur-xl">
        <div class="flex items-center h-14 px-4 lg:px-6 w-full gap-3">
          <button
            @click="sidebarOpen = true"
            class="lg:hidden flex items-center justify-center w-9 h-9 -ml-1.5 shrink-0 rounded-lg text-text-secondary hover:text-text-primary hover:bg-surface-tertiary transition-colors"
            :aria-label="$t('header.open_navigation')"
          >
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
          </button>

          <div class="min-w-0">
            <h1 class="text-[15px] sm:text-base font-semibold tracking-tight text-text-primary truncate">{{ currentPage }}</h1>
          </div>

          <div class="flex items-center gap-1 ml-auto min-w-0">
            <!-- Recherche -->
            <div ref="searchRef" class="relative h-9 flex items-center transition-[width] duration-200 ease-out" :class="searchOpen ? 'w-52 sm:w-64' : 'w-9'">
              <div v-if="searchOpen" class="absolute inset-0 flex items-center pl-2.5 pr-2 rounded-lg border border-border bg-surface focus-within:border-[var(--dash-accent)]/50 focus-within:ring-2 focus-within:ring-[var(--dash-accent)]/10 transition-[border-color,box-shadow] duration-150">
                <svg class="w-4 h-4 text-text-tertiary shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
                <input ref="searchInput" v-model="searchQuery" type="text" :placeholder="$t('admin.search')" class="flex-1 min-w-0 px-2 py-1.5 text-[13px] bg-transparent border-0 outline-none text-text-primary placeholder:text-text-tertiary" />
                <kbd class="hidden sm:inline-flex items-center px-1.5 py-0.5 rounded border border-border/70 text-[10px] font-medium text-text-tertiary">ESC</kbd>
              </div>
              <button v-if="!searchOpen" @click="openSearch" :aria-label="$t('admin.search')" class="absolute inset-0 flex items-center justify-center w-9 h-9 rounded-lg text-text-secondary hover:text-text-primary hover:bg-surface-tertiary transition-colors">
                <svg class="w-[18px] h-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
              </button>
              <div v-if="searchOpen" class="absolute top-full right-0 mt-2 w-72 sm:w-80 z-50">
                <div class="rounded-xl border border-border/70 bg-surface shadow-lg shadow-neutral-950/[0.04] overflow-hidden">
                  <div v-if="searchQuery.trim().length >= 2" class="max-h-72 overflow-y-auto p-1">
                    <div v-if="searchResults.length" class="space-y-px">
                      <div v-for="r in searchResults" :key="r.to" @click="navigateToSearch(r)" class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg cursor-pointer hover:bg-surface-tertiary transition-colors">
                        <component :is="r.icon" class="w-4 h-4 text-text-tertiary shrink-0" />
                        <div class="min-w-0 flex-1">
                          <p class="text-[13px] font-medium text-text-primary truncate">{{ r.label }}</p>
                          <p class="text-xs text-text-tertiary truncate">{{ r.section }}</p>
                        </div>
                      </div>
                    </div>
                    <div v-else class="py-6 text-center text-[13px] text-text-tertiary">{{ $t('header.no_results_for', { q: searchQuery }) }}</div>
                  </div>
                  <div v-else class="py-6 text-center text-[13px] text-text-tertiary">{{ $t('header.search_hint') }}</div>
                </div>
              </div>
            </div>

            <LanguageSwitcher />
            <ThemeToggle />

            <div class="relative" ref="notifRef">
              <button
                @click="notifOpen = !notifOpen"
                class="relative flex items-center justify-center w-9 h-9 rounded-lg text-text-secondary hover:text-text-primary hover:bg-surface-tertiary transition-colors"
                :title="$t('admin.notifications')"
                :aria-label="$t('admin.notifications')"
                :aria-expanded="notifOpen"
              >
                <svg class="w-[18px] h-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" /></svg>
                <span v-if="alertCount > 0" class="absolute top-1 right-1 min-w-[16px] h-4 px-1 rounded-full bg-rose-500 text-white text-[10px] font-medium flex items-center justify-center ring-2 ring-surface">{{ alertCount > 9 ? '9+' : alertCount }}</span>
              </button>
              <Transition name="pop">
                <div v-if="notifOpen" class="absolute right-0 mt-2 w-72 rounded-xl border border-border/70 bg-surface shadow-lg shadow-neutral-950/[0.04] p-1 z-50">
                  <div class="px-3 py-2.5 border-b border-border/60 mb-1 flex items-center justify-between">
                    <p class="text-[13px] font-medium text-text-primary">{{ $t('admin.notifications') }}</p>
                    <span v-if="alertCount > 0" class="text-[11px] text-text-tertiary tabular-nums">{{ alertCount }}</span>
                  </div>
                  <div v-if="alertCount > 0" class="space-y-0.5">
                    <router-link to="/admin/login-logs" @click="notifOpen = false" class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-[13px] text-text-secondary hover:text-text-primary hover:bg-surface-tertiary transition-colors">
                      <span class="w-1.5 h-1.5 rounded-full bg-rose-500 shrink-0"></span>
                      <span class="flex-1">{{ $t('admin.logins') }}</span>
                      <svg class="w-4 h-4 text-text-tertiary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" /></svg>
                    </router-link>
                    <router-link to="/admin/dashboard" @click="notifOpen = false" class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-[13px] text-text-secondary hover:text-text-primary hover:bg-surface-tertiary transition-colors">
                      <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
                      <span class="flex-1">{{ $t('admin.dashboard') }}</span>
                      <svg class="w-4 h-4 text-text-tertiary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" /></svg>
                    </router-link>
                  </div>
                  <p v-else class="px-3 py-6 text-center text-[13px] text-text-tertiary">{{ $t('admin.no_notifications') }}</p>
                </div>
              </Transition>
            </div>

            <!-- Menu utilisateur -->
            <div class="relative ml-1" ref="menuRef">
              <button
                data-tour="profile"
                @click="menuOpen = !menuOpen"
                :aria-label="userName || t('header.administrator')"
                class="flex items-center justify-center w-9 h-9 rounded-lg hover:bg-surface-tertiary transition-colors"
              >
                <span class="flex items-center justify-center w-7 h-7 rounded-full bg-[var(--dash-accent)] text-white text-xs font-semibold">{{ userInitial }}</span>
              </button>
              <Transition name="pop">
                <div v-if="menuOpen" class="absolute right-0 mt-2 w-56 rounded-xl border border-border/70 bg-surface shadow-lg shadow-neutral-950/[0.04] p-1 z-50">
                  <div class="px-3 py-2.5 mb-1 border-b border-border/60">
                    <p class="text-[13px] font-medium text-text-primary truncate">{{ userName }}</p>
                    <p class="text-xs text-text-tertiary truncate mt-0.5">{{ userEmail }}</p>
                  </div>
                  <button @click="restartTour" class="flex items-center gap-2.5 w-full px-2.5 py-2 rounded-lg text-[13px] text-text-secondary hover:text-text-primary hover:bg-surface-tertiary transition-colors">
                    <svg class="w-4 h-4 text-text-tertiary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 4.5v5.25h5.25M19.5 19.5v-5.25h-5.25M5.7 9.75a7.5 7.5 0 0112.6-2.4l1.2 2.4m-1.2 4.5a7.5 7.5 0 01-12.6 2.4l-1.2-2.4" /></svg>
                    {{ $t('appTour.restart') }}
                  </button>
                  <button @click="menuOpen = false; securityOpen = true" class="flex items-center gap-2.5 w-full px-2.5 py-2 rounded-lg text-[13px] text-text-secondary hover:text-text-primary hover:bg-surface-tertiary transition-colors">
                    <svg class="w-4 h-4 text-text-tertiary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V7.875a4.5 4.5 0 10-9 0V10.5m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                    {{ $t('admin.security_2fa', 'Sécurité 2FA') }}
                  </button>
                  <router-link to="/dashboard" @click="menuOpen = false" class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-[13px] text-text-secondary hover:text-text-primary hover:bg-surface-tertiary transition-colors">
                    <svg class="w-4 h-4 text-text-tertiary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" /></svg>
                    {{ $t('admin.back_to_app') }}
                  </router-link>
                  <div class="my-1 border-t border-border/60" />
                  <button @click="logout" class="flex items-center gap-2.5 w-full px-2.5 py-2 rounded-lg text-[13px] text-rose-600 hover:bg-rose-500/[0.08] transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" /></svg>
                    {{ $t('common.logout') }}
                  </button>
                </div>
              </Transition>
            </div>
          </div>
        </div>
      </header>

      <!-- Contenu -->
      <div class="flex-1 w-full">
        <main class="px-4 lg:px-6 py-6 lg:py-8 pb-[max(1.5rem,env(safe-area-inset-bottom))] w-full">
          <Transition name="page" mode="out-in">
            <div :key="route.path">
              <slot />
            </div>
          </Transition>
          <footer class="mt-10 flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] font-medium text-text-tertiary border-t border-border/60 pt-5">
            <p class="flex items-center gap-1.5">
              <span class="w-1.5 h-1.5 rounded-full bg-[var(--dash-accent)] inline-block" />
              Gestio · {{ $t('admin.restricted') }}
            </p>
            <p class="tabular-nums">{{ today }} · v2.0 Pro</p>
          </footer>
        </main>
      </div>
    </div>
    <AdminPasswordConfirmModal />
    <AdminTwoFactorModal :open="securityOpen" :user="user" @close="securityOpen = false" @updated="refreshUser" />
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted, nextTick, provide } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useI18n } from 'vue-i18n'
import axios from 'axios'
import {
  HomeIcon, BuildingOfficeIcon, ClockIcon, UsersIcon, ShieldExclamationIcon,
  CreditCardIcon, ClipboardDocumentCheckIcon
} from '@heroicons/vue/24/outline'
import { initAnalytics, setSuperAdminUser } from '@/composables/useAnalytics'
import { readStoredUser } from '@/composables/useCurrentUser'
import { TOUR_SIDEBAR_EVENT, TOUR_USER_UPDATED_EVENT, requestTourRestart } from '@/tour/events'
import ThemeToggle from '@/Components/ThemeToggle.vue'
import LanguageSwitcher from '@/Components/LanguageSwitcher.vue'
import AppLogo from '@/Components/AppLogo.vue'
import AdminPasswordConfirmModal from '@/components/AdminPasswordConfirmModal.vue'
import AdminTwoFactorModal from '@/components/AdminTwoFactorModal.vue'

const router = useRouter()
const route = useRoute()
const { t, locale } = useI18n()
const userName = ref('')
const userEmail = ref('')
const user = ref(null)
const alertCount = ref(0)
provide('setAdminAlertCount', (n) => { alertCount.value = n })

const sidebarOpen = ref(false)
const sidebarCollapsed = ref(localStorage.getItem('superAdminSidebarCollapsed') === 'true')
const menuOpen = ref(false)
const menuRef = ref(null)
const notifOpen = ref(false)
const notifRef = ref(null)
const securityOpen = ref(false)
const navRef = ref(null)
const searchOpen = ref(false)
const searchQuery = ref('')
const searchInput = ref(null)
const searchRef = ref(null)
const searchJustOpened = ref(false)
const time = ref('')
const today = computed(() => new Date().toLocaleDateString(locale.value, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }))

watch(sidebarCollapsed, (v) => localStorage.setItem('superAdminSidebarCollapsed', v))
watch(() => route.fullPath, () => {
  sidebarOpen.value = false
  menuOpen.value = false
  notifOpen.value = false
  searchOpen.value = false
  searchQuery.value = ''
  nextTick(() => {
    if (!navRef.value) return
    const active = navRef.value.querySelector('[aria-current="page"]')
    if (active) active.scrollIntoView({ block: 'nearest', behavior: 'smooth' })
  })
})
watch(sidebarOpen, (open) => { document.body.style.overflow = open ? 'hidden' : '' })
watch(searchOpen, (v) => { if (v) nextTick(() => searchInput.value?.focus()) })

const searchSections = computed(() => [
  { label: t('admin.dashboard'), to: '/admin/dashboard', icon: HomeIcon, section: t('admin.section_pilotage') },
  { label: t('admin.companies'), to: '/admin/companies', icon: BuildingOfficeIcon, section: t('admin.section_pilotage') },
  { label: t('admin.subscriptions'), to: '/admin/subscriptions', icon: CreditCardIcon, section: t('admin.section_pilotage') },
  { label: t('admin.users'), to: '/admin/users', icon: UsersIcon, section: t('admin.section_pilotage') },
  { label: t('admin.logins'), to: '/admin/login-logs', icon: ClockIcon, section: t('admin.section_securite') },
  { label: t('admin.activity'), to: '/admin/activity-logs', icon: ShieldExclamationIcon, section: t('admin.section_securite') },
  { label: t('admin.audit', 'Audit admin'), to: '/admin/audit-logs', icon: ClipboardDocumentCheckIcon, section: t('admin.section_securite') },
])

const searchResults = computed(() => {
  const q = searchQuery.value.trim().toLowerCase()
  if (q.length < 2) return []
  return searchSections.value.filter(r => (r.label + ' ' + r.section).toLowerCase().includes(q))
})

function openSearch() {
  searchOpen.value = true
  searchJustOpened.value = true
  setTimeout(() => { searchJustOpened.value = false }, 50)
}
function navigateToSearch(r) {
  searchOpen.value = false
  searchQuery.value = ''
  router.push(r.to)
}

const navSections = computed(() => [
  {
    title: t('admin.section_pilotage'),
    items: [
      { label: t('admin.dashboard'), to: '/admin/dashboard', icon: HomeIcon },
      { label: t('admin.companies'), to: '/admin/companies', icon: BuildingOfficeIcon },
      { label: t('admin.subscriptions'), to: '/admin/subscriptions', icon: CreditCardIcon },
      { label: t('admin.users'), to: '/admin/users', icon: UsersIcon },
    ],
  },
  {
    title: t('admin.section_securite'),
    items: [
      { label: t('admin.logins'), to: '/admin/login-logs', icon: ClockIcon, badge: alertCount.value > 0 ? String(alertCount.value) : '', badgeTone: 'bg-rose-500/10 text-rose-600 border border-rose-500/20' },
      { label: t('admin.activity'), to: '/admin/activity-logs', icon: ShieldExclamationIcon },
      { label: t('admin.audit', 'Audit admin'), to: '/admin/audit-logs', icon: ClipboardDocumentCheckIcon },
    ],
  },
])

const pageTitles = computed(() => ({
  '/admin/dashboard': t('admin.dashboard'),
  '/admin/companies': t('admin.companies'),
  '/admin/subscriptions': t('admin.subscriptions'),
  '/admin/users': t('admin.users'),
  '/admin/login-logs': t('admin.logins'),
  '/admin/activity-logs': t('admin.activity'),
  '/admin/audit-logs': t('admin.audit', 'Audit admin'),
}))
const currentPage = computed(() => pageTitles.value[route.path] || route.meta.title || t('admin.dashboard'))
const userInitial = computed(() => (userName.value || 'A').charAt(0).toUpperCase())

function isActive(to) {
  if (to === '/admin/dashboard') return route.path === '/admin/dashboard'
  return route.path === to || route.path.startsWith(to + '/')
}

function syncUserFromCache() {
  const u = readStoredUser()
  if (!u || typeof u !== 'object') return
  if (u.name) userName.value = u.name
  if (u.email) userEmail.value = u.email
  if (u.id) user.value = u
  if (u.id && u.is_super_admin) initAnalytics().then(() => setSuperAdminUser(u))
}

async function refreshUser() {
  try {
    const { data } = await axios.get('/auth/me')
    if (data?.user) {
      user.value = data.user
      userName.value = data.user.name || userName.value
      userEmail.value = data.user.email || userEmail.value
      localStorage.setItem('user', JSON.stringify(data.user))
    }
  } catch {}
}

function onTourSidebar(event) { sidebarOpen.value = Boolean(event.detail?.open) && window.innerWidth < 1024 }
function restartTour() { menuOpen.value = false; requestTourRestart() }
function tick() { time.value = new Date().toLocaleTimeString(locale.value, { hour: '2-digit', minute: '2-digit' }) }
watch(locale, tick)

function onClickOutside(e) {
  if (menuRef.value && !menuRef.value.contains(e.target)) menuOpen.value = false
  if (notifRef.value && !notifRef.value.contains(e.target)) notifOpen.value = false
  if (searchRef.value && !searchRef.value.contains(e.target) && !searchJustOpened.value) searchOpen.value = false
}
function onKey(e) {
  if (e.key === 'Escape') { menuOpen.value = false; notifOpen.value = false; sidebarOpen.value = false; searchOpen.value = false; searchQuery.value = '' }
  if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); searchOpen.value = true }
}

async function logout() {
  menuOpen.value = false
  try { await axios.post('/auth/logout') } catch {}
  localStorage.removeItem('token')
  localStorage.removeItem('user')
  router.push({ name: 'Login' })
}

let timer = null
onMounted(() => {
  nextTick(() => {
    if (!navRef.value) return
    const active = navRef.value.querySelector('[aria-current="page"]')
    if (active) active.scrollIntoView({ block: 'nearest', behavior: 'auto' })
  })
  tick()
  timer = setInterval(tick, 30000)
  document.addEventListener('click', onClickOutside)
  document.addEventListener('keydown', onKey)
  window.addEventListener(TOUR_SIDEBAR_EVENT, onTourSidebar)
  window.addEventListener(TOUR_USER_UPDATED_EVENT, syncUserFromCache)
  syncUserFromCache()
  if (route.path !== '/admin/dashboard') {
    axios.get('/admin/dashboard').then(({ data }) => {
      const d = data.data ?? data
      const fails = Number(d?.failed_logins ?? 0)
      const noPlan = Number(d?.stats?.companies_without_plan ?? d?.companies_without_plan ?? 0)
      alertCount.value = Math.min(99, fails + (noPlan > 0 ? 1 : 0))
    }).catch(() => {})
  }
})

onUnmounted(() => {
  clearInterval(timer)
  document.removeEventListener('click', onClickOutside)
  document.removeEventListener('keydown', onKey)
  window.removeEventListener(TOUR_SIDEBAR_EVENT, onTourSidebar)
  window.removeEventListener(TOUR_USER_UPDATED_EVENT, syncUserFromCache)
  document.body.style.overflow = ''
})
</script>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.25s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
.pop-enter-active { animation: modal-pop 0.18s ease-out; }
.pop-leave-active { transition: opacity 0.12s ease; }
.pop-leave-to { opacity: 0; }
.page-enter-active { transition: opacity 0.25s ease, transform 0.25s ease; }
.page-leave-active { transition: opacity 0.15s ease; }
.page-enter-from { opacity: 0; transform: translateY(10px); }
.page-leave-to { opacity: 0; }
.custom-scrollbar::-webkit-scrollbar { width: 5px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background-color: color-mix(in srgb, var(--dash-accent) 30%, transparent); border-radius: 99px; }
</style>
