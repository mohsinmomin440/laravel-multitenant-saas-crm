<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { 
    DollarSign, 
    TrendingUp, 
    Users, 
    Award, 
    ArrowUpRight, 
    Kanban, 
    ShieldCheck, 
    Clock, 
    ExternalLink 
} from 'lucide-vue-next';

interface Lead {
    id: string;
    first_name: string;
    last_name: string;
    company_name: string;
    email: string;
    status: string;
    estimated_deal_value: number;
    assigned_user?: { id: string; name: string };
    created_at: string;
}

interface AuditLog {
    id: number;
    action_type: string;
    target_entity: string;
    target_id: string;
    ip_address: string;
    recorded_at: string;
    user?: { id: string; name: string; role: string };
}

const props = defineProps<{
    metrics: {
        total_pipeline: number;
        active_leads: number;
        won_leads: number;
        conversion_rate: number;
    };
    recentLeads: Lead[];
    recentAudits: AuditLog[];
    seatStats: {
        used: number;
        limit: number;
        percentage: number;
    };
}>();

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        maximumFractionDigits: 0,
    }).format(amount);
};

const getStatusBadge = (status: string) => {
    const badges: Record<string, string> = {
        new: 'bg-blue-100 text-blue-800 border-blue-200',
        contacted: 'bg-indigo-100 text-indigo-800 border-indigo-200',
        qualified: 'bg-amber-100 text-amber-800 border-amber-200',
        proposal: 'bg-purple-100 text-purple-800 border-purple-200',
        negotiation: 'bg-orange-100 text-orange-800 border-orange-200',
        won: 'bg-emerald-100 text-emerald-800 border-emerald-200',
        lost: 'bg-slate-100 text-slate-800 border-slate-200',
    };
    return badges[status] || 'bg-gray-100 text-gray-800';
};
</script>

<template>
    <Head title="Executive Dashboard" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Header greeting -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Executive Dashboard</h2>
                    <p class="text-sm text-slate-500">Real-time pipeline performance, team governance, and security audit telemetry.</p>
                </div>
                <div class="flex items-center space-x-3">
                    <Link
                        :href="route('crm.pipeline')"
                        class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition"
                    >
                        <Kanban class="w-4 h-4 mr-2" />
                        Open Kanban Pipeline
                    </Link>
                </div>
            </div>

            <!-- Top Metric Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Total Pipeline Value -->
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm relative overflow-hidden">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Pipeline</span>
                        <div class="p-2 rounded-lg bg-emerald-50 text-emerald-600">
                            <DollarSign class="w-5 h-5" />
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="text-2xl font-bold text-slate-900">{{ formatCurrency(metrics.total_pipeline) }}</div>
                        <p class="text-xs text-emerald-600 font-medium mt-1 flex items-center">
                            <ArrowUpRight class="w-3.5 h-3.5 mr-0.5" /> Live valuation
                        </p>
                    </div>
                </div>

                <!-- Active In-Flight Leads -->
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm relative overflow-hidden">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Active Deals</span>
                        <div class="p-2 rounded-lg bg-blue-50 text-blue-600">
                            <TrendingUp class="w-5 h-5" />
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="text-2xl font-bold text-slate-900">{{ metrics.active_leads }} Deals</div>
                        <p class="text-xs text-slate-500 mt-1">Across 5 sales stages</p>
                    </div>
                </div>

                <!-- Win / Conversion Rate -->
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm relative overflow-hidden">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Win Rate</span>
                        <div class="p-2 rounded-lg bg-purple-50 text-purple-600">
                            <Award class="w-5 h-5" />
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="text-2xl font-bold text-slate-900">{{ metrics.conversion_rate }}%</div>
                        <p class="text-xs text-purple-600 font-medium mt-1">
                            {{ metrics.won_leads }} Deals closed won
                        </p>
                    </div>
                </div>

                <!-- Team Seat Utilization -->
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm relative overflow-hidden">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Seat Usage</span>
                        <div class="p-2 rounded-lg bg-indigo-50 text-indigo-600">
                            <Users class="w-5 h-5" />
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="text-2xl font-bold text-slate-900">
                            {{ seatStats.used }} / {{ seatStats.limit }}
                        </div>
                        <div class="w-full bg-slate-100 h-1.5 rounded-full overflow-hidden mt-2">
                            <div 
                                class="bg-indigo-600 h-1.5 rounded-full transition-all"
                                :style="{ width: `${seatStats.percentage}%` }"
                            ></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Two-Column Operational Layout -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Left 2 Cols: High Priority Lead Stream -->
                <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden flex flex-col">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div class="flex items-center space-x-2">
                            <Kanban class="w-4 h-4 text-indigo-600" />
                            <h3 class="font-bold text-slate-900 text-sm">Recent Deal Activity</h3>
                        </div>
                        <Link 
                            :href="route('crm.pipeline')" 
                            class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 flex items-center"
                        >
                            View Pipeline Board <ExternalLink class="w-3 h-3 ml-1" />
                        </Link>
                    </div>

                    <div class="overflow-x-auto flex-1">
                        <table class="min-w-full divide-y divide-slate-100 text-left text-xs">
                            <thead class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider">
                                <tr>
                                    <th class="px-6 py-3">Lead / Organization</th>
                                    <th class="px-6 py-3">Deal Value</th>
                                    <th class="px-6 py-3">Stage</th>
                                    <th class="px-6 py-3">Assigned Rep</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-700">
                                <tr v-for="lead in recentLeads" :key="lead.id" class="hover:bg-slate-50 transition">
                                    <td class="px-6 py-3.5">
                                        <div class="font-semibold text-slate-900">{{ lead.first_name }} {{ lead.last_name }}</div>
                                        <div class="text-[11px] text-slate-500">{{ lead.company_name || 'Individual' }}</div>
                                    </td>
                                    <td class="px-6 py-3.5 font-mono font-bold text-slate-800">
                                        {{ formatCurrency(lead.estimated_deal_value) }}
                                    </td>
                                    <td class="px-6 py-3.5">
                                        <span 
                                            class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase border"
                                            :class="getStatusBadge(lead.status)"
                                        >
                                            {{ lead.status }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-3.5 text-slate-600">
                                        {{ lead.assigned_user?.name || 'Unassigned' }}
                                    </td>
                                </tr>
                                <tr v-if="recentLeads.length === 0">
                                    <td colspan="4" class="px-6 py-8 text-center text-slate-400">
                                        No leads found in this tenant database.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Right 1 Col: Real-time Security & Activity Audit Log -->
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden flex flex-col">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div class="flex items-center space-x-2">
                            <ShieldCheck class="w-4 h-4 text-emerald-600" />
                            <h3 class="font-bold text-slate-900 text-sm">Security & Audit Stream</h3>
                        </div>
                        <Link 
                            :href="route('audit-logs.index')" 
                            class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 flex items-center"
                        >
                            All Logs <ExternalLink class="w-3 h-3 ml-1" />
                        </Link>
                    </div>

                    <div class="p-4 space-y-3.5 flex-1 overflow-y-auto max-h-[380px]">
                        <div 
                            v-for="log in recentAudits" 
                            :key="log.id"
                            class="p-2.5 rounded-lg border border-slate-100 bg-slate-50 text-xs"
                        >
                            <div class="flex items-center justify-between mb-1">
                                <span class="font-mono font-semibold text-indigo-700 bg-indigo-50 px-1.5 py-0.5 rounded border border-indigo-100 text-[10px]">
                                    {{ log.action_type }}
                                </span>
                                <span class="text-[10px] text-slate-400 flex items-center">
                                    <Clock class="w-3 h-3 mr-1" />
                                    {{ new Date(log.recorded_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) }}
                                </span>
                            </div>
                            <div class="text-slate-700 flex justify-between items-center mt-1">
                                <span class="font-medium truncate">{{ log.user?.name || 'System Operator' }}</span>
                                <span class="text-slate-400 font-mono text-[10px]">{{ log.ip_address }}</span>
                            </div>
                        </div>

                        <div v-if="recentAudits.length === 0" class="text-center py-8 text-slate-400 text-xs">
                            No security audit records logged yet.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
