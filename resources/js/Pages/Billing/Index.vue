<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { 
    CreditCard, 
    Check, 
    Calendar, 
    Users, 
    ShieldCheck, 
    Sparkles, 
    ArrowRight 
} from 'lucide-vue-next';

interface Tier {
    id: string;
    name: string;
    price: string;
    period: string;
    popular?: boolean;
    seats: number;
    features: string[];
}

const props = defineProps<{
    subscription: {
        id: string;
        plan_tier: string;
        seat_limit: number;
        status: string;
        renews_at: string | null;
    } | null;
    seatsCount: number;
    tiers: Tier[];
}>();

const switchPlan = (tierId: string) => {
    if (tierId === props.subscription?.plan_tier) return;

    if (confirm(`Confirm changing subscription tier to ${tierId.toUpperCase()}?`)) {
        router.post(route('billing.switch-plan'), { plan_tier: tierId });
    }
};
</script>

<template>
    <Head title="Subscription & Billing Hub" />

    <AuthenticatedLayout>
        <div class="space-y-6 max-w-6xl mx-auto">
            <!-- Header -->
            <div>
                <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Subscription & Billing Management</h2>
                <p class="text-sm text-slate-500">Scale organizational team capacity, feature entitlements, and payment preferences.</p>
            </div>

            <!-- Current Plan Snapshot Card -->
            <div class="bg-gradient-to-r from-slate-900 to-indigo-950 rounded-2xl p-6 text-white shadow-lg border border-slate-800">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">
                    <div>
                        <div class="flex items-center space-x-2">
                            <span class="text-xs uppercase font-bold tracking-wider px-2.5 py-0.5 rounded-full bg-indigo-500/20 text-indigo-300 border border-indigo-400/30">
                                Current Active Plan
                            </span>
                            <span class="text-xs text-slate-400 font-mono">
                                Status: {{ subscription?.status || 'Active' }}
                            </span>
                        </div>
                        <h3 class="text-3xl font-extrabold capitalize mt-2">
                            {{ subscription?.plan_tier || 'Professional' }} Tier
                        </h3>
                        <p class="text-xs text-slate-300 mt-1 flex items-center">
                            <Calendar class="w-3.5 h-3.5 mr-1 text-indigo-400" />
                            Next billing cycle renewal: 
                            <span class="font-semibold text-white ml-1">
                                {{ subscription?.renews_at ? new Date(subscription.renews_at).toLocaleDateString() : 'Continuous' }}
                            </span>
                        </p>
                    </div>

                    <div class="bg-slate-800/80 backdrop-blur-xs rounded-xl p-4 border border-slate-700 md:min-w-[240px]">
                        <div class="flex items-center justify-between text-xs text-slate-300 mb-2">
                            <span class="flex items-center">
                                <Users class="w-3.5 h-3.5 mr-1 text-indigo-400" /> Authorized Seats
                            </span>
                            <span class="font-bold text-white">
                                {{ seatsCount }} / {{ subscription?.seat_limit || 20 }}
                            </span>
                        </div>
                        <div class="w-full bg-slate-700 h-2 rounded-full overflow-hidden">
                            <div 
                                class="bg-indigo-500 h-2 rounded-full"
                                :style="{ width: `${Math.min(100, (seatsCount / (subscription?.seat_limit || 20)) * 100)}%` }"
                            ></div>
                        </div>
                        <div class="text-[11px] text-slate-400 mt-2 text-right">
                            {{ Math.max(0, (subscription?.seat_limit || 20) - seatsCount) }} seats remaining
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tier Pricing Grid -->
            <div>
                <h3 class="text-lg font-bold text-slate-900 mb-4">Available Enterprise Tiers</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div
                        v-for="tier in tiers"
                        :key="tier.id"
                        class="bg-white rounded-2xl border p-6 flex flex-col justify-between transition-all"
                        :class="[
                            tier.id === subscription?.plan_tier 
                                ? 'border-indigo-600 ring-2 ring-indigo-600/20 shadow-md' 
                                : 'border-slate-200 hover:border-slate-300 shadow-xs'
                        ]"
                    >
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <h4 class="font-bold text-slate-900 text-lg">{{ tier.name }}</h4>
                                <span 
                                    v-if="tier.popular"
                                    class="text-[10px] font-bold uppercase tracking-wider bg-indigo-50 text-indigo-700 px-2 py-0.5 rounded-full border border-indigo-200 flex items-center"
                                >
                                    <Sparkles class="w-3 h-3 mr-1 text-indigo-500" /> Recommended
                                </span>
                            </div>

                            <div class="flex items-baseline text-slate-900 mt-2">
                                <span class="text-4xl font-extrabold tracking-tight">{{ tier.price }}</span>
                                <span class="text-xs text-slate-500 ml-1">/ {{ tier.period }}</span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1 font-medium">Includes {{ tier.seats }} team seats</p>

                            <ul class="mt-6 space-y-3 text-xs text-slate-600">
                                <li v-for="feat in tier.features" :key="feat" class="flex items-center">
                                    <Check class="w-4 h-4 text-emerald-500 mr-2 flex-shrink-0" />
                                    <span>{{ feat }}</span>
                                </li>
                            </ul>
                        </div>

                        <div class="mt-8 pt-4 border-t border-slate-100">
                            <button
                                @click="switchPlan(tier.id)"
                                :disabled="tier.id === subscription?.plan_tier"
                                class="w-full py-2.5 px-4 rounded-xl text-xs font-bold transition flex items-center justify-center"
                                :class="[
                                    tier.id === subscription?.plan_tier
                                        ? 'bg-slate-100 text-slate-400 cursor-default'
                                        : 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm'
                                ]"
                            >
                                <span v-if="tier.id === subscription?.plan_tier">Current Tier</span>
                                <span v-else class="flex items-center">
                                    Select {{ tier.name }} <ArrowRight class="w-3.5 h-3.5 ml-1" />
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
