<script setup lang="ts">
import { ref, computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { 
    LayoutDashboard, 
    Kanban, 
    ShieldAlert, 
    Users, 
    CreditCard, 
    User as UserIcon, 
    LogOut, 
    Menu, 
    X,
    Building2,
    CheckCircle2,
    AlertTriangle,
    ShieldCheck
} from 'lucide-vue-next';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const tenant = computed(() => page.props.tenant);
const flash = computed(() => page.props.flash);

const mobileMenuOpen = ref(false);

const canAccessAdmin = computed(() => {
    return user.value && ['owner', 'admin'].includes(user.value.role);
});

const planTierBadgeColor = computed(() => {
    const tier = tenant.value?.subscription?.plan_tier;
    if (tier === 'enterprise') return 'bg-purple-100 text-purple-800 border-purple-200';
    if (tier === 'professional') return 'bg-blue-100 text-blue-800 border-blue-200';
    return 'bg-emerald-100 text-emerald-800 border-emerald-200';
});
</script>

<template>
    <div class="min-h-screen bg-slate-50 flex">
        <!-- Desktop Sidebar -->
        <aside class="hidden md:flex md:w-64 md:flex-col bg-slate-900 border-r border-slate-800 select-none">
            <!-- Brand & Tenant Header -->
            <div class="h-16 flex items-center justify-between px-4 bg-slate-950 border-b border-slate-800">
                <div class="flex items-center space-x-3 overflow-hidden">
                    <div class="h-9 w-9 rounded-lg bg-indigo-600 flex items-center justify-center text-white font-bold text-lg shadow-inner">
                        <Building2 class="w-5 h-5" />
                    </div>
                    <div class="truncate">
                        <h1 class="text-sm font-semibold text-white truncate leading-tight">
                            {{ tenant?.name || 'Apex SaaS ERP' }}
                        </h1>
                        <span class="text-xs text-slate-400 font-mono">
                            {{ tenant?.subdomain || 'local' }}.app
                        </span>
                    </div>
                </div>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 px-3 py-4 space-y-1.5 overflow-y-auto">
                <Link
                    :href="route('dashboard')"
                    :class="[
                        route().current('dashboard')
                            ? 'bg-indigo-600 text-white font-medium shadow-sm'
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white',
                        'group flex items-center px-3 py-2.5 text-sm rounded-lg transition-colors'
                    ]"
                >
                    <LayoutDashboard class="w-5 h-5 mr-3 flex-shrink-0" />
                    Executive Dashboard
                </Link>

                <Link
                    :href="route('crm.pipeline')"
                    :class="[
                        route().current('crm.pipeline*')
                            ? 'bg-indigo-600 text-white font-medium shadow-sm'
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white',
                        'group flex items-center px-3 py-2.5 text-sm rounded-lg transition-colors'
                    ]"
                >
                    <Kanban class="w-5 h-5 mr-3 flex-shrink-0" />
                    CRM Lead Pipeline
                </Link>

                <!-- Admin/Owner Protected Section -->
                <div v-if="canAccessAdmin" class="pt-4 pb-1">
                    <p class="px-3 text-xs font-semibold text-slate-400 uppercase tracking-wider">
                        Governance & Security
                    </p>
                </div>

                <Link
                    v-if="canAccessAdmin"
                    :href="route('audit-logs.index')"
                    :class="[
                        route().current('audit-logs.*')
                            ? 'bg-indigo-600 text-white font-medium shadow-sm'
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white',
                        'group flex items-center px-3 py-2.5 text-sm rounded-lg transition-colors'
                    ]"
                >
                    <ShieldAlert class="w-5 h-5 mr-3 flex-shrink-0" />
                    Audit Trail & Events
                </Link>

                <Link
                    v-if="canAccessAdmin"
                    :href="route('team.index')"
                    :class="[
                        route().current('team.*')
                            ? 'bg-indigo-600 text-white font-medium shadow-sm'
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white',
                        'group flex items-center px-3 py-2.5 text-sm rounded-lg transition-colors'
                    ]"
                >
                    <Users class="w-5 h-5 mr-3 flex-shrink-0" />
                    Team & RBAC Matrix
                </Link>

                <div class="pt-4 pb-1">
                    <p class="px-3 text-xs font-semibold text-slate-400 uppercase tracking-wider">
                        Account & System
                    </p>
                </div>

                <Link
                    :href="route('billing.index')"
                    :class="[
                        route().current('billing.*')
                            ? 'bg-indigo-600 text-white font-medium shadow-sm'
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white',
                        'group flex items-center px-3 py-2.5 text-sm rounded-lg transition-colors'
                    ]"
                >
                    <CreditCard class="w-5 h-5 mr-3 flex-shrink-0" />
                    Subscription & Billing
                </Link>

                <Link
                    :href="route('profile.edit')"
                    :class="[
                        route().current('profile.edit')
                            ? 'bg-indigo-600 text-white font-medium shadow-sm'
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white',
                        'group flex items-center px-3 py-2.5 text-sm rounded-lg transition-colors'
                    ]"
                >
                    <UserIcon class="w-5 h-5 mr-3 flex-shrink-0" />
                    Profile & 2FA Security
                </Link>
            </nav>

            <!-- Bottom Tenant Plan Card -->
            <div class="p-3 bg-slate-950 border-t border-slate-800">
                <div class="rounded-lg bg-slate-900 p-3 border border-slate-800">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs text-slate-400 font-medium">Subscription</span>
                        <span 
                            class="text-[10px] font-semibold uppercase px-2 py-0.5 rounded-full border"
                            :class="planTierBadgeColor"
                        >
                            {{ tenant?.subscription?.plan_tier || 'Pro' }}
                        </span>
                    </div>
                    <div class="flex justify-between items-center text-xs text-slate-300 mb-1.5">
                        <span>Seat Allocation</span>
                        <span class="font-semibold text-slate-200">
                            {{ tenant?.subscription?.seat_limit || 20 }} seats
                        </span>
                    </div>
                    <div class="w-full bg-slate-800 h-1.5 rounded-full overflow-hidden">
                        <div class="bg-indigo-500 h-1.5 rounded-full" style="width: 35%"></div>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main Content Viewport -->
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <!-- Header Bar -->
            <header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-6 lg:px-8 shadow-sm">
                <!-- Mobile menu toggle -->
                <div class="flex items-center md:hidden">
                    <button
                        @click="mobileMenuOpen = !mobileMenuOpen"
                        class="p-2 rounded-md text-slate-600 hover:text-slate-900 hover:bg-slate-100"
                    >
                        <Menu v-if="!mobileMenuOpen" class="w-6 h-6" />
                        <X v-else class="w-6 h-6" />
                    </button>
                    <span class="ml-2 font-bold text-slate-800 text-sm truncate">
                        {{ tenant?.name }}
                    </span>
                </div>

                <!-- Breadcrumb or header title -->
                <div class="hidden md:flex items-center space-x-2">
                    <span class="text-xs uppercase font-semibold text-indigo-600 bg-indigo-50 px-2.5 py-1 rounded-md border border-indigo-100">
                        Tenant ID: {{ tenant?.subdomain }}
                    </span>
                    <span class="text-slate-300">•</span>
                    <span class="text-xs text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-md border border-emerald-200 flex items-center font-medium">
                        <ShieldCheck class="w-3.5 h-3.5 mr-1 text-emerald-600" />
                        Isolated Database Attached
                    </span>
                </div>

                <!-- User profile & Logout -->
                <div class="flex items-center space-x-4">
                    <div class="text-right hidden sm:block">
                        <div class="text-sm font-semibold text-slate-900 leading-tight">
                            {{ user?.name }}
                        </div>
                        <div class="text-xs text-slate-500 flex items-center justify-end space-x-1">
                            <span class="capitalize px-1.5 py-0.2 bg-slate-100 rounded text-[11px] font-mono text-slate-700 border border-slate-200">
                                {{ user?.role }}
                            </span>
                            <span v-if="user?.totp_enabled" class="text-emerald-600 font-medium text-[11px]">
                                • 2FA Active
                            </span>
                        </div>
                    </div>

                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="p-2 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors"
                        title="Sign Out"
                    >
                        <LogOut class="w-5 h-5" />
                    </Link>
                </div>
            </header>

            <!-- Flash alerts -->
            <div v-if="flash?.message" class="mx-4 sm:mx-6 lg:mx-8 mt-4 p-3 bg-emerald-50 border border-emerald-200 rounded-lg flex items-center text-emerald-800 text-sm">
                <CheckCircle2 class="w-5 h-5 mr-2 text-emerald-600 flex-shrink-0" />
                <span>{{ flash.message }}</span>
            </div>
            <div v-if="flash?.error" class="mx-4 sm:mx-6 lg:mx-8 mt-4 p-3 bg-rose-50 border border-rose-200 rounded-lg flex items-center text-rose-800 text-sm">
                <AlertTriangle class="w-5 h-5 mr-2 text-rose-600 flex-shrink-0" />
                <span>{{ flash.error }}</span>
            </div>

            <!-- Page Main Content Area -->
            <main class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8">
                <slot />
            </main>
        </div>
    </div>
</template>
