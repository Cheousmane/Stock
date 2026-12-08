<template>
  <div class="flex min-h-screen dash-mesh text-text-primary antialiased selection:bg-[var(--dash-accent)]/20">
    <div class="pointer-events-none fixed inset-0 z-0" aria-hidden="true">
      <div class="absolute -top-32 left-1/4 h-72 w-72 rounded-full bg-[var(--dash-accent)]/[0.07] blur-3xl" />
      <div class="absolute top-1/3 -right-24 h-80 w-80 rounded-full bg-teal-500/[0.07] blur-3xl" />
    </div>
    <!-- Mobile backdrop -->
    <Transition name="fade">
      <div v-if="sidebarOpen" class="fixed inset-0 z-40 bg-neutral-950/50 backdrop-blur-sm lg:hidden" @click="sidebarOpen = false" />
    </Transition>

    <!-- Sidebar -->
    <aside
      class="fixed inset-y-0 left-0 z-50 flex flex-col w-[min(240px,82vw)] bg-sidebar-surface/95 backdrop-blur-xl border-r border-sidebar-border shadow-[4px_0_24px_-12px_rgb(0_0_0/0.06)] transition-[width,transform] duration-200 ease-out"
      :class="[sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0', sidebarCollapsed ? 'lg:w-[68px]' : 'lg:w-[240px]']"
    >
      <!-- Logo header -->
      <div class="flex items-center gap-2 h-[60px] px-3.5 border-b border-sidebar-border/80 shrink-0">
        <button
          @click="sidebarOpen = false"
          class="p-1.5 rounded-lg lg:hidden text-sidebar-text-secondary hover:text-sidebar-text hover:bg-sidebar-surface-hover active:scale-95 transition"
          :aria-label="$t('header.close_navigation')"
        >
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
        <router-link to="/dashboard" class="group flex items-center gap-2.5 min-w-0 flex-1">
          <AppLogo :size="34" />
          <div class="min-w-0 overflow-hidden transition-[width,opacity] duration-200 ease-[cubic-bezier(0.23,1,0.32,1)]" :class="sidebarCollapsed ? 'lg:w-0 lg:opacity-0' : 'w-auto opacity-100'">
            <div class="whitespace-nowrap">
              <p class="text-[13px] font-black tracking-tight text-sidebar-text truncate group-hover:text-[var(--dash-accent)] transition-colors">{{ abbreviatedName }}</p>
              <p class="text-[9px] font-semibold text-sidebar-text-secondary truncate leading-tight">{{ companyName }}</p>
              <p v-if="companyPlan" class="mt-0.5 inline-flex items-center gap-1 text-[9px] font-black text-[var(--dash-accent)] truncate tracking-wider bg-[var(--dash-accent)]/10 border border-[var(--dash-accent)]/20 rounded-full px-1.5 py-px">
                <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
                {{ companyPlan.name }}
              </p>
            </div>
          </div>
        </router-link>
        <button
          @click="sidebarCollapsed = !sidebarCollapsed"
          class="hidden lg:flex items-center justify-center w-6 h-6 rounded-md text-sidebar-text-secondary hover:text-sidebar-text hover:bg-sidebar-surface-hover border border-transparent hover:border-sidebar-border/80 active:scale-95 transition-[color,background-color,border-color,transform] duration-150 ease-[cubic-bezier(0.23,1,0.32,1)]"
          :class="{ 'rotate-180': sidebarCollapsed }"
          :title="$t('header.collapse')"
          :aria-label="$t('header.collapse')"
        >
          <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M18.75 19.5l-7.5-7.5 7.5-7.5" />
          </svg>
        </button>
      </div>

      <!-- Navigation links (Scrollable sans barre visible) -->
      <nav ref="navRef" data-tour="navigation" class="flex-1 px-2.5 py-2 pb-4 overflow-y-auto overflow-x-hidden no-scrollbar">
        <div class="space-y-1.5 pb-6">
          <template v-for="item in navItems" :key="item.name || item.key">
            <p
              v-if="item.divider"
              class="px-2 pt-0.5 text-[9.5px] font-extrabold tracking-[0.14em] text-sidebar-text-secondary/60 uppercase transition-[color,opacity] duration-150 select-none"
              :class="sidebarCollapsed ? 'lg:text-center lg:px-0' : ''"
            >
              {{ sidebarCollapsed ? '·' : (item.key ? $t(item.key) : item.label) }}
            </p>
            <router-link
              v-else
              :to="item.to"
              :data-tour="item.to === '/dashboard' ? 'dashboard' : item.to === '/products' ? 'products' : item.to === '/settings' ? 'settings' : undefined"
              @click="sidebarOpen = false"
              ref="linkRefs"
              class="sidebar-link"
              :class="[
                isActive(item.to) ? 'sidebar-link--active' : '',
                sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''
              ]"
              @mouseenter="showTooltip($event, item)"
              @mouseleave="hideTooltip"
            >
              <span class="sidebar-icon-box">
                <component :is="item.icon" class="w-4 h-4" />
              </span>
              <span
                class="truncate transition-opacity duration-150 overflow-hidden text-[12.5px]"
                :class="sidebarCollapsed ? 'lg:w-0 lg:opacity-0' : 'flex-1 opacity-100'"
              >
                {{ item.key ? $t(item.key) : item.label }}
              </span>
              <span
                v-if="item.badge"
                class="shrink-0 transition-[opacity,transform] duration-150"
                :class="sidebarCollapsed ? 'lg:hidden' : ''"
              >
                <span class="px-1.5 py-0.5 text-[9px] font-black rounded-full bg-[var(--dash-accent)]/15 text-[var(--dash-accent)] border border-[var(--dash-accent)]/25 whitespace-nowrap shadow-2xs">
                  {{ item.badge }}
                </span>
              </span>
            </router-link>
          </template>
        </div>
      </nav>

      <!-- Bottom Profile -->
      <div class="p-2.5 border-t border-sidebar-border/80 bg-sidebar-surface/70">
        <div
          class="flex items-center gap-2 p-1.5 rounded-lg bg-sidebar-surface-hover/60 border border-sidebar-border/70 transition-[background-color,border-color,padding] duration-150"
          :class="sidebarCollapsed ? 'lg:justify-center lg:p-1' : ''"
        >
          <span class="flex items-center justify-center w-7 h-7 rounded-md bg-[var(--dash-accent)] text-white text-[11px] font-black shrink-0 shadow-sm shadow-[var(--dash-accent)]/20">
            {{ userInitial }}
          </span>
          <div class="min-w-0 flex-1 leading-tight" :class="sidebarCollapsed ? 'lg:hidden' : ''">
            <p class="text-[11.5px] font-bold text-sidebar-text truncate">{{ userName || $t('header.administrator') }}</p>
            <p v-if="roleLabel" class="text-[9px] font-extrabold text-[var(--dash-accent)] truncate tracking-wider uppercase">{{ roleLabel }}</p>
          </div>
        </div>
      </div>
    </aside>

    <!-- Tooltip -->
    <Teleport to="body">
      <div
        v-if="tooltip.text"
        :style="{ top: tooltip.y + 'px', left: tooltip.x + 'px' }"
        class="fixed z-[99999] px-2.5 py-1.5 text-xs font-medium bg-gray-900 text-white dark:bg-gray-100 dark:text-gray-900 rounded-lg shadow-lg whitespace-nowrap pointer-events-none border border-white/10 dark:border-gray-300 -translate-y-1/2 tooltip-in-enter-active"
      >
        {{ tooltip.text }}
      </div>
    </Teleport>

    <!-- Main area -->
    <div class="relative z-10 flex flex-col flex-1 min-w-0 min-h-screen transition-[margin] duration-200 ease-out" :class="sidebarCollapsed ? 'lg:ml-[68px]' : 'lg:ml-[240px]'">
      <!-- Top navbar -->
      <header class="sticky top-0 z-30 border-b border-border/60 bg-surface/80 backdrop-blur-xl">
        <div class="flex items-center h-14 px-4 lg:px-6 w-full gap-3">
          <button
            @click="sidebarOpen = true"
            class="flex lg:hidden items-center justify-center w-9 h-9 -ml-1.5 shrink-0 rounded-lg text-text-secondary hover:text-text-primary hover:bg-surface-tertiary transition-colors"
            :aria-label="$t('header.open_navigation')"
          >
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
              <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
            </svg>
          </button>

          <div class="flex items-center gap-1 ml-auto min-w-0">
            <!-- Quick create -->
            <div class="relative" v-click-outside="() => quickCreateOpen = false">
              <button
                data-tour="quick-create"
                v-if="can('create_invoice') || can('access_pos') || can('create_product') || can('create_customer')"
                @click="quickCreateOpen = !quickCreateOpen"
                :aria-expanded="quickCreateOpen"
                aria-controls="quick-create-menu"
                class="inline-flex items-center gap-1.5 h-8 px-2.5 sm:px-3 text-[13px] font-medium text-white bg-[var(--dash-accent)] rounded-lg hover:opacity-90 active:opacity-80 transition-opacity shrink-0"
              >
                <PlusIcon class="w-4 h-4" />
                <span class="hidden sm:inline">{{ $t('header.new') }}</span>
              </button>
              <div
                v-if="quickCreateOpen"
                id="quick-create-menu"
                class="absolute right-0 top-full z-50 mt-2 w-52 bg-surface border border-border/70 rounded-xl shadow-lg shadow-neutral-950/[0.04] p-1 dropdown-in-enter-active"
              >
                <router-link
                  v-if="can('create_invoice')"
                  to="/invoices/create"
                  @click="quickCreateOpen = false"
                  class="flex items-center gap-2.5 px-2.5 py-2 text-[13px] text-text-secondary hover:text-text-primary hover:bg-surface-tertiary rounded-lg transition-colors"
                >
                  <DocumentTextIcon class="w-4 h-4 text-text-tertiary" />
                  {{ $t('header.new_invoice') }}
                </router-link>
                <router-link
                  v-if="can('access_pos')"
                  to="/pos"
                  @click="quickCreateOpen = false"
                  class="flex items-center gap-2.5 px-2.5 py-2 text-[13px] text-text-secondary hover:text-text-primary hover:bg-surface-tertiary rounded-lg transition-colors"
                >
                  <ComputerDesktopIcon class="w-4 h-4 text-text-tertiary" />
                  {{ $t('header.pos') }}
                </router-link>
                <router-link
                  v-if="can('create_product')"
                  to="/products/create"
                  @click="quickCreateOpen = false"
                  class="flex items-center gap-2.5 px-2.5 py-2 text-[13px] text-text-secondary hover:text-text-primary hover:bg-surface-tertiary rounded-lg transition-colors"
                >
                  <CubeIcon class="w-4 h-4 text-text-tertiary" />
                  {{ $t('header.new_product') }}
                </router-link>
                <router-link
                  v-if="can('create_customer')"
                  to="/customers/create"
                  @click="quickCreateOpen = false"
                  class="flex items-center gap-2.5 px-2.5 py-2 text-[13px] text-text-secondary hover:text-text-primary hover:bg-surface-tertiary rounded-lg transition-colors"
                >
                  <UsersIcon class="w-4 h-4 text-text-tertiary" />
                  {{ $t('header.new_customer') }}
                </router-link>
              </div>
            </div>

            <!-- Search -->
            <div
              data-tour="search"
              class="relative h-9 flex items-center transition-[width] duration-200 ease-out"
              :class="searchOpen ? 'w-52 xl:w-64' : 'w-9'"
              v-click-outside="() => { if (!searchJustOpened) searchOpen = false }"
            >
              <div
                v-if="searchOpen"
                class="absolute inset-0 flex items-center pl-2.5 pr-2 rounded-lg border border-border bg-surface focus-within:border-[var(--dash-accent)]/50 focus-within:ring-2 focus-within:ring-[var(--dash-accent)]/10 transition-[border-color,box-shadow] duration-150"
              >
                <svg class="w-4 h-4 text-text-tertiary shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                </svg>
                <input
                  ref="searchInput"
                  v-model="searchQuery"
                  type="text"
                  :placeholder="$t('header.search_placeholder')"
                  class="flex-1 min-w-0 px-2 py-1.5 text-[13px] bg-transparent border-0 outline-none text-text-primary placeholder:text-text-tertiary"
                />
                <kbd class="hidden lg:inline-flex items-center px-1.5 py-0.5 rounded border border-border/70 text-[10px] font-medium text-text-tertiary">ESC</kbd>
              </div>

              <button
                v-if="!searchOpen"
                @click="openSearch"
                :aria-label="$t('header.search_placeholder')"
                class="absolute inset-0 flex items-center justify-center w-9 h-9 rounded-lg text-text-secondary hover:text-text-primary hover:bg-surface-tertiary transition-colors"
              >
                <svg class="w-[18px] h-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                </svg>
              </button>

              <div v-if="searchOpen" class="absolute top-full right-0 mt-2 w-72 sm:w-80 z-50">
                <div class="rounded-xl border border-border/70 bg-surface shadow-lg shadow-neutral-950/[0.04] overflow-hidden">
                  <div v-if="searchQuery.trim().length >= 2" class="max-h-72 overflow-y-auto p-1">
                    <div v-if="searchResults.length" class="space-y-px">
                      <div
                        v-for="r in searchResults"
                        :key="r.url"
                        @click="navigateToSearch(r)"
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg cursor-pointer hover:bg-surface-tertiary transition-colors"
                      >
                        <component :is="r.icon" class="w-4 h-4 text-text-tertiary shrink-0" />
                        <div class="min-w-0 flex-1">
                          <p class="text-[13px] font-medium text-text-primary truncate">{{ r.title }}</p>
                          <p class="text-xs text-text-tertiary truncate">{{ r.subtitle }}</p>
                        </div>
                      </div>
                    </div>
                    <div v-else class="py-6 text-center text-[13px] text-text-tertiary">{{ $t('header.no_results_for', { q: searchQuery }) }}</div>
                  </div>
                </div>
              </div>
            </div>

            <LanguageSwitcher />
            <ThemeToggle />

            <!-- User menu -->
            <div class="relative ml-1" v-click-outside="() => dropdownOpen = false">
              <button
                @click="dropdownOpen = !dropdownOpen"
                data-tour="profile"
                :aria-label="userName || $t('header.administrator')"
                class="flex items-center justify-center w-9 h-9 rounded-lg hover:bg-surface-tertiary transition-colors"
              >
                <span class="flex items-center justify-center w-7 h-7 rounded-full bg-[var(--dash-accent)] text-white text-xs font-semibold">{{ userInitial }}</span>
              </button>
              <div v-if="dropdownOpen" class="absolute right-0 z-50 mt-2 w-56 bg-surface border border-border/70 rounded-xl shadow-lg shadow-neutral-950/[0.04] p-1 dropdown-in-enter-active">
                <div class="px-3 py-2.5 mb-1 border-b border-border/60">
                  <p class="text-[13px] font-medium text-text-primary truncate">{{ userName }}</p>
                  <p class="text-xs text-text-tertiary truncate mt-0.5">{{ userEmail }}</p>
                </div>
                <button
                  type="button"
                  class="flex w-full items-center gap-2.5 px-2.5 py-2 text-[13px] text-text-secondary hover:text-text-primary hover:bg-surface-tertiary rounded-lg transition-colors"
                  @click.stop="restartTour"
                >
                  <svg class="w-4 h-4 text-text-tertiary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 4.5v5.25h5.25M19.5 19.5v-5.25h-5.25M5.7 9.75a7.5 7.5 0 0112.6-2.4l1.2 2.4m-1.2 4.5a7.5 7.5 0 01-12.6 2.4l-1.2-2.4" />
                  </svg>
                  {{ $t('appTour.restart') }}
                </button>
                <router-link
                  v-if="can('manage_settings')"
                  to="/settings"
                  @click="dropdownOpen = false"
                  class="flex items-center gap-2.5 px-2.5 py-2 text-[13px] text-text-secondary hover:text-text-primary hover:bg-surface-tertiary rounded-lg transition-colors"
                >
                  <svg class="w-4 h-4 text-text-tertiary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                  </svg>
                  {{ $t('nav.settings') }}
                </router-link>
                <div class="my-1 border-t border-border/60" />
                <button @click="logout" class="flex items-center gap-2.5 w-full px-2.5 py-2 text-[13px] text-rose-600 hover:bg-rose-500/[0.08] rounded-lg transition-colors">
                  <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                  </svg>
                  {{ $t('common.logout') }}
                </button>
              </div>
            </div>
          </div>
        </div>
      </header>

      <!-- Trial banner -->
      <div v-if="trialDaysLeft !== null" class="px-4 lg:px-6 pt-4 w-full">
        <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 px-4 py-3 rounded-[1.25rem] border shadow-sm"
          :class="trialDaysLeft <= 3 ? 'bg-amber-500/[0.08] border-amber-500/25' : 'bg-[var(--dash-accent)]/[0.07] border-[var(--dash-accent)]/20'">
          <span class="flex items-center justify-center w-9 h-9 rounded-2xl shrink-0"
            :class="trialDaysLeft <= 3 ? 'bg-amber-500 text-white shadow-md shadow-amber-500/25' : 'bg-[var(--dash-accent)] text-white shadow-md shadow-[var(--dash-accent)]/25'">
            <svg class="w-[18px] h-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
          </span>
          <p class="text-sm font-bold flex-1" :class="trialDaysLeft <= 3 ? 'text-amber-700 dark:text-amber-400' : 'text-[var(--dash-accent)]'">
            {{ $t('subscription.trial_banner', { n: trialDaysLeft }) }}
          </p>
          <router-link to="/settings/subscription" class="inline-flex items-center justify-center gap-1 px-4 py-2 rounded-2xl text-xs font-extrabold text-white bg-neutral-900 hover:bg-neutral-700 dark:bg-white dark:text-neutral-900 dark:hover:bg-neutral-200 active:scale-[0.97] transition-[transform,background-color,color] duration-150 ease-[cubic-bezier(0.23,1,0.32,1)] shrink-0">
            {{ $t('subscription.view_subscription') }} →
          </router-link>
        </div>
      </div>

      <!-- Content -->
      <div class="flex-1 w-full">
        <div class="px-4 lg:px-6 pt-5 lg:pt-7 w-full">
          <slot name="header" />
        </div>
        <main class="px-4 lg:px-6 pb-[max(2rem,env(safe-area-inset-bottom))] pt-4 w-full">
          <slot />
        </main>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount, nextTick } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import axios from 'axios'
import { useI18n } from 'vue-i18n'
import ThemeToggle from './ThemeToggle.vue'
import LanguageSwitcher from './LanguageSwitcher.vue'
import AppLogo from './AppLogo.vue'
import { readStoredUser } from '../composables/useCurrentUser'
import { TOUR_SIDEBAR_EVENT, TOUR_USER_UPDATED_EVENT, requestTourRestart } from '../tour/events'
import {
  HomeIcon, ComputerDesktopIcon, CubeIcon, UsersIcon, DocumentTextIcon,
  DocumentDuplicateIcon, TruckIcon, CreditCardIcon, ArchiveBoxIcon,
  BanknotesIcon, TagIcon, BuildingStorefrontIcon, ScaleIcon,
  CalendarDaysIcon, BriefcaseIcon, ShoppingCartIcon,
  ArrowUturnLeftIcon, Cog6ToothIcon, ClockIcon, CurrencyDollarIcon, BuildingOfficeIcon,
  PlusIcon,
} from '@heroicons/vue/24/outline'

const router = useRouter()
const route = useRoute()
const { t, te } = useI18n()

const sidebarOpen = ref(false)
const navRef = ref(null)
const linkRefs = ref([])
const sidebarCollapsed = ref(localStorage.getItem('sidebarCollapsed') !== 'false')
const dropdownOpen = ref(false)
const quickCreateOpen = ref(false)
const tooltip = ref({ text: '', x: 0, y: 0 })
const searchOpen = ref(false)
const searchQuery = ref('')
const searchInput = ref(null)
const searchJustOpened = ref(false)
const searchResults = ref([])
const userName = ref('')
const userEmail = ref('')
const userRole = ref('')
const userPermissions = ref([])
const companyName = ref('')
const companyPlan = ref(null)
const companyStatus = ref('')
const companyTrialEndsAt = ref(null)
const isSuperAdmin = ref(false)
let isUnmounted = false

const trialDaysLeft = computed(() => {
  if (companyStatus.value !== 'trial' || !companyTrialEndsAt.value) return null
  const diff = new Date(companyTrialEndsAt.value).getTime() - Date.now()
  if (diff <= 0) return null
  return Math.ceil(diff / 86400000)
})

async function refreshCompany() {
  const { data } = await axios.get('/company')
  if (isUnmounted) return
  const c = data.data ?? data
  const name = c.company_name || c.name || ''
  companyName.value = name
  if (c.plan) {
    companyPlan.value = c.plan
  }
  companyStatus.value = c.status || ''
  companyTrialEndsAt.value = c.trial_ends_at || null
  localStorage.setItem('company', JSON.stringify({
    name,
    plan: c.plan,
    status: c.status || '',
    trial_ends_at: c.trial_ends_at || null,
  }))
}

watch(sidebarCollapsed, (v) => localStorage.setItem('sidebarCollapsed', v))
watch(searchOpen, (v) => { if (v) nextTick(() => searchInput.value?.focus()) })
watch(() => route.fullPath, () => {
  if (isUnmounted) return
  sidebarOpen.value = false
  dropdownOpen.value = false
  quickCreateOpen.value = false
  searchOpen.value = false
  // Scroll active nav item into view
  nextTick(() => {
    if (isUnmounted || !navRef.value) return
    const active = navRef.value.querySelector('.sidebar-link--active, [aria-current="page"]')
    if (active) {
      active.scrollIntoView({ block: 'nearest', behavior: 'smooth' })
    }
  })
})
watch([sidebarOpen, searchOpen], ([menuOpen, searching]) => {
  document.body.style.overflow = menuOpen || searching ? 'hidden' : ''
})

function onGlobalKeydown(e) {
  if ((e.metaKey || e.ctrlKey) && e.key === 'k') { e.preventDefault(); searchOpen.value = true }
  if (e.key === 'Escape') {
    searchOpen.value = false
    sidebarOpen.value = false
    dropdownOpen.value = false
    quickCreateOpen.value = false
  }
}

onMounted(() => {
  document.addEventListener('keydown', onGlobalKeydown)
  window.addEventListener(TOUR_SIDEBAR_EVENT, onTourSidebar)
  window.addEventListener(TOUR_USER_UPDATED_EVENT, syncUserFromCache)
})
onBeforeUnmount(() => {
  isUnmounted = true
  document.removeEventListener('keydown', onGlobalKeydown)
  window.removeEventListener(TOUR_SIDEBAR_EVENT, onTourSidebar)
  window.removeEventListener(TOUR_USER_UPDATED_EVENT, syncUserFromCache)
  document.body.style.overflow = ''
})

const userInitial = computed(() => (userName.value || 'U').charAt(0).toUpperCase())

const roleLabel = computed(() => {
  if (isSuperAdmin.value) return 'Super Admin'
  const key = `header.roles.${userRole.value}`
  return userRole.value ? (te(key) ? t(key) : userRole.value) : ''
})

const abbreviatedName = computed(() => {
  const words = companyName.value.trim().split(/\s+/)
  if (words.length <= 1) return companyName.value || 'Gestio'
  return words.map(w => w.charAt(0).toUpperCase()).join('')
})

const allNavItems = [
  { label: 'Tableau de bord', to: '/dashboard', icon: HomeIcon, key: 'nav.dashboard', permission: 'view_dashboard' },
  { divider: true, key: 'nav.sales', label: 'Ventes' },
  { label: 'Caisse (POS)', to: '/pos', icon: ComputerDesktopIcon, key: 'nav.pos', permission: 'access_pos' },
  { label: 'Sessions caisse', to: '/pos/sessions', icon: ClockIcon, key: 'nav.pos_sessions', permission: 'access_pos' },
  { label: 'Produits', to: '/products', icon: CubeIcon, key: 'nav.products', permission: 'view_product' },
  { label: 'Clients', to: '/customers', icon: UsersIcon, key: 'nav.customers', permission: 'view_customer' },
  { label: 'Fournisseurs', to: '/suppliers', icon: BriefcaseIcon, key: 'nav.suppliers', permission: 'view_supplier' },
  { divider: true, key: 'nav.documentation', label: 'Documents' },
  { label: 'Factures', to: '/invoices', icon: DocumentTextIcon, key: 'nav.invoices', permission: 'view_invoice' },
  { label: 'Devis', to: '/quotes', icon: DocumentDuplicateIcon, key: 'nav.quotes', permission: 'view_quote' },
  { label: 'Avoirs', to: '/credit-notes', icon: ArrowUturnLeftIcon, key: 'nav.credit_notes', permission: 'view_credit_note' },
  { label: 'Bons commande', to: '/purchase-orders', icon: ShoppingCartIcon, key: 'nav.purchase_orders', permission: 'view_purchase_order' },
  { label: 'Bons livraison', to: '/delivery-notes', icon: TruckIcon, key: 'nav.delivery_notes', permission: 'view_delivery_note' },
  { divider: true, key: 'nav.finance', label: 'Finance' },
  { label: 'Paiements', to: '/payments', icon: CreditCardIcon, key: 'nav.payments', permission: 'view_payment' },
  { label: 'Dépenses', to: '/expenses', icon: BanknotesIcon, key: 'nav.expenses', permission: 'view_expenses' },
  { label: 'Paie & employés', to: '/payroll', icon: BanknotesIcon, key: 'nav.payroll', permission: 'view_expenses' },
  { label: 'Capital', to: '/capital', icon: CurrencyDollarIcon, key: 'nav.capital', permission: 'view_capital' },
  { divider: true, key: 'nav.management', label: 'Gestion' },
  { label: 'Stock', to: '/stock', icon: ArchiveBoxIcon, key: 'nav.stock', permission: 'view_stock' },
  { label: 'Catégories', to: '/categories', icon: TagIcon, key: 'nav.categories', permission: 'view_category' },
  { label: 'Unités', to: '/units', icon: ScaleIcon, key: 'nav.units', permission: 'view_unit' },
  { label: 'Entrepôts', to: '/warehouses', icon: BuildingStorefrontIcon, key: 'nav.warehouses', permission: 'view_warehouse' },
  { label: 'Événements', to: '/events', icon: CalendarDaysIcon, key: 'nav.events', permission: 'view_events' },
  { divider: true, key: 'nav.system', label: 'Système' },
  { label: 'Panel Admin', to: '/admin/dashboard', icon: Cog6ToothIcon, key: 'nav.admin_panel', permission: null, superAdminOnly: true },
  { label: 'Utilisateurs', to: '/users', icon: UsersIcon, key: 'nav.users', permission: 'manage_users' },
  { label: 'Activité', to: '/activity-logs', icon: ClockIcon, key: 'nav.activity_logs', permission: 'view_activity_logs' },
  { label: 'Paramètres', to: '/settings', icon: Cog6ToothIcon, key: 'nav.settings', permission: 'manage_settings' },
]

function can(perm) { return isSuperAdmin.value || !perm || userPermissions.value.includes(perm) }

function syncUserFromCache() {
  const u = readStoredUser()
  if (!u || typeof u !== 'object') return
  if (u.name) userName.value = u.name
  if (u.email) userEmail.value = u.email
  userPermissions.value = Array.isArray(u.permissions) ? u.permissions : []
  userRole.value = Array.isArray(u.roles) && u.roles.length ? u.roles[0] : ''
  isSuperAdmin.value = Boolean(u.is_super_admin)
}

function onTourSidebar(event) {
  const shouldOpen = Boolean(event.detail?.open)
  sidebarOpen.value = shouldOpen && window.innerWidth < 1024
}

function restartTour() {
  dropdownOpen.value = false
  requestTourRestart()
}

const navItems = computed(() => {
  const visible = allNavItems.filter(i => {
    if (i.divider) return true
    if (i.superAdminOnly) return isSuperAdmin.value
    return can(i.permission)
  })
  return visible.filter((i, idx, arr) => {
    if (!i.divider) return true
    return arr.slice(idx + 1).some(x => !x.divider)
  })
})

function isActive(to) {
  if (to === '/') return route.path === '/'
  return route.path.startsWith(to)
}

async function logout() {
  try {
    // Revocation du token cote serveur avant nettoyage local
    await axios.post('/auth/logout')
  } catch {} finally {
    localStorage.removeItem('token')
    localStorage.removeItem('user')
    router.push({ name: 'Login' })
  }
}

function showTooltip(event, item) {
  if (!sidebarCollapsed.value) return
  const rect = event.currentTarget.getBoundingClientRect()
  tooltip.value = {
    text: item.key ? t(item.key) : (item.label || ''),
    x: rect.right + 8,
    y: rect.top + rect.height / 2,
  }
}

function hideTooltip() {
  tooltip.value = { text: '', x: 0, y: 0 }
}

const searchPages = computed(() => [
  { title: t('nav.dashboard'), subtitle: t('nav.system'), url: '/dashboard', icon: HomeIcon, permission: 'view_dashboard' },
  { title: t('nav.pos'), subtitle: t('nav.sales'), url: '/pos', icon: ComputerDesktopIcon, permission: 'access_pos' },
  { title: t('nav.pos_sessions'), subtitle: t('nav.sales'), url: '/pos/sessions', icon: ClockIcon, permission: 'access_pos' },
  { title: t('nav.products'), subtitle: t('nav.sales'), url: '/products', icon: CubeIcon, permission: 'view_product' },
  { title: t('nav.customers'), subtitle: t('nav.sales'), url: '/customers', icon: UsersIcon, permission: 'view_customer' },
  { title: t('nav.suppliers'), subtitle: t('nav.sales'), url: '/suppliers', icon: BriefcaseIcon, permission: 'view_supplier' },
  { title: t('nav.invoices'), subtitle: t('nav.documentation'), url: '/invoices', icon: DocumentTextIcon, permission: 'view_invoice' },
  { title: t('nav.quotes'), subtitle: t('nav.documentation'), url: '/quotes', icon: DocumentDuplicateIcon, permission: 'view_quote' },
  { title: t('nav.credit_notes'), subtitle: t('nav.documentation'), url: '/credit-notes', icon: ArrowUturnLeftIcon, permission: 'view_credit_note' },
  { title: t('nav.purchase_orders'), subtitle: t('nav.documentation'), url: '/purchase-orders', icon: ShoppingCartIcon, permission: 'view_purchase_order' },
  { title: t('nav.delivery_notes'), subtitle: t('nav.documentation'), url: '/delivery-notes', icon: TruckIcon, permission: 'view_delivery_note' },
  { title: t('nav.payments'), subtitle: t('nav.finance'), url: '/payments', icon: CreditCardIcon, permission: 'view_payment' },
  { title: t('nav.expenses'), subtitle: t('nav.finance'), url: '/expenses', icon: BanknotesIcon, permission: 'view_expenses' },
  { title: t('nav.capital'), subtitle: t('nav.finance'), url: '/capital', icon: CurrencyDollarIcon, permission: 'view_capital' },
  { title: t('nav.stock'), subtitle: t('nav.management'), url: '/stock', icon: ArchiveBoxIcon, permission: 'view_stock' },
  { title: t('nav.categories'), subtitle: t('nav.management'), url: '/categories', icon: TagIcon, permission: 'view_category' },
  { title: t('nav.units'), subtitle: t('nav.management'), url: '/units', icon: ScaleIcon, permission: 'view_unit' },
  { title: t('nav.warehouses'), subtitle: t('nav.management'), url: '/warehouses', icon: BuildingStorefrontIcon, permission: 'view_warehouse' },
  { title: t('nav.users'), subtitle: t('nav.system'), url: '/users', icon: Cog6ToothIcon, permission: 'manage_users' },
  { title: t('nav.activity_logs'), subtitle: t('nav.system'), url: '/activity-logs', icon: ClockIcon, permission: 'view_activity_logs' },
  { title: t('nav.settings'), subtitle: t('nav.system'), url: '/settings', icon: Cog6ToothIcon, permission: 'manage_settings' },
  { title: t('nav.admin_panel'), subtitle: t('nav.system'), url: '/admin/dashboard', icon: Cog6ToothIcon, superAdminOnly: true },
  { title: t('admin.companies'), subtitle: t('nav.system'), url: '/admin/companies', icon: BuildingOfficeIcon, superAdminOnly: true },
  { title: t('admin.logins'), subtitle: t('nav.system'), url: '/admin/login-logs', icon: ClockIcon, superAdminOnly: true },
])

watch(searchQuery, async (q) => {
  if (q.length < 2) { searchResults.value = []; return }
  const ql = q.toLowerCase()
  const pages = Array.isArray(searchPages.value) ? searchPages.value : []
  searchResults.value = pages.filter(p =>
    (!p.superAdminOnly || isSuperAdmin.value) &&
    (!p.permission || can(p.permission)) &&
    (p.title.toLowerCase().includes(ql) || p.subtitle.toLowerCase().includes(ql))
  )
})

function openSearch() {
  searchOpen.value = true
  searchJustOpened.value = true
  setTimeout(() => { searchJustOpened.value = false }, 50)
}
function navigateToSearch(r) {
  searchOpen.value = false
  searchQuery.value = ''
  router.push(r.url)
}

const vClickOutside = {
  mounted(el, binding) {
    el.__clickOutside = (event) => { if (!el.contains(event.target)) binding.value() }
    document.addEventListener('click', el.__clickOutside)
  },
  unmounted(el) { document.removeEventListener('click', el.__clickOutside) },
}

onMounted(async () => {
  nextTick(() => {
    if (!navRef.value) return
    const active = navRef.value.querySelector('.sidebar-link--active, [aria-current="page"]')
    if (active) {
      active.scrollIntoView({ block: 'nearest', behavior: 'auto' })
    }
  })
  syncUserFromCache()
  if (!userPermissions.value.length || !userRole.value) {
    try {
      const { data } = await axios.get('/auth/me')
      const fresh = data.user ?? data.data ?? data
      localStorage.setItem('user', JSON.stringify(fresh))
      syncUserFromCache()
    } catch {}
  }
  try {
    const cachedCompany = JSON.parse(localStorage.getItem('company') || '{}')
    if (cachedCompany.name) {
      companyName.value = cachedCompany.name
      if (cachedCompany.plan) {
        companyPlan.value = cachedCompany.plan
      }
      companyStatus.value = cachedCompany.status || ''
      companyTrialEndsAt.value = cachedCompany.trial_ends_at || null
    }
  } catch {}
  // Rafraîchir en arrière-plan pour un bandeau d'essai toujours à jour.
  try { await refreshCompany() } catch {}
})
</script>
