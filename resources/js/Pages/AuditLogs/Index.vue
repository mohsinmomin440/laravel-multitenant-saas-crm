<script setup lang="ts">
import { ref } from 'vue';
import { Head, router, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { 
    ShieldAlert, 
    Search, 
    Filter, 
    Terminal, 
    Clock, 
    User, 
    ChevronRight, 
    X,
    FileCode,
    Activity,
    Lock
} from 'lucide-vue-next';

interface AuditLog {
    id: number;
    user_id: string | null;
    action_type: string;
    target_entity: string;
    target_id: string;
    old_state: Record<string, any> | null;
    new_state: Record<string, any> | null;
    ip_address: string;
    user_agent: string;
    recorded_at: string;
    user?: { id: string; name: string; email: string; role: string };
}

interface PaginatedLogs {
    data: AuditLog[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    total: number;
}

const props = defineProps<{
    logs: PaginatedLogs;
    filters: {
        entity: string;
        action_type: string;
        user_id: string;
    };
    filterOptions: {
        entities: string[];
        action_types: string[];
        users: { id: string; name: string }[];
    };
    stats: {
        total_events: number;
        security_events: number;
        crm_events: number;
    };
}>();

const selectedEntity = ref(props.filters.entity);
const selectedAction = ref(props.filters.action_type);
const selectedUser = ref(props.filters.user_id);

const inspectedLog = ref<AuditLog | null>(null);

const applyFilters = () => {
    router.get(
        route('audit-logs.index'),
        {
            entity: selectedEntity.value,
            action_type: selectedAction.value,
            user_id: selectedUser.value,
        },
        { preserveState: true, preserveScroll: true }
    );
};

const resetFilters = () => {
    selectedEntity.value = '';
    selectedAction.value = '';
    selectedUser.value = '';
    applyFilters();
};

const getActionColor = (action: string) => {
    if (action.startsWith('user.lockout') || action.startsWith('user.login_blocked')) {
        return 'bg-rose-100 text-rose-800 border-rose-200';
    }
    if (action.startsWith('user.')) {
        return 'bg-blue-100 text-blue-800 border-blue-200';
    }
    if (action.startsWith('lead.deleted')) {
        return 'bg-amber-100 text-amber-800 border-amber-200';
    }
    return 'bg-emerald-100 text-emerald-800 border-emerald-200';
};
</script>

<template>
    <Head title="Security Audit Trail" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Enterprise Audit Trail Explorer</h2>
                    <p class="text-sm text-slate-500">Immutable chronological record of administrative actions, state diffs, and security events.</p>
                </div>
            </div>

            <!-- Top Summary Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs flex items-center justify-between">
                    <div>
                        <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Recorded Events</span>
                        <div class="text-2xl font-bold text-slate-900 mt-1">{{ stats.total_events }}</div>
                    </div>
                    <div class="p-2.5 bg-slate-100 text-slate-700 rounded-lg">
                        <Activity class="w-5 h-5" />
                    </div>
                </div>

                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs flex items-center justify-between">
                    <div>
                        <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Security & Auth Events</span>
                        <div class="text-2xl font-bold text-indigo-600 mt-1">{{ stats.security_events }}</div>
                    </div>
                    <div class="p-2.5 bg-indigo-50 text-indigo-600 rounded-lg">
                        <Lock class="w-5 h-5" />
                    </div>
                </div>

                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs flex items-center justify-between">
                    <div>
                        <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">CRM State Mutations</span>
                        <div class="text-2xl font-bold text-emerald-600 mt-1">{{ stats.crm_events }}</div>
                    </div>
                    <div class="p-2.5 bg-emerald-50 text-emerald-600 rounded-lg">
                        <Terminal class="w-5 h-5" />
                    </div>
                </div>
            </div>

            <!-- Filter Controls -->
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs flex flex-wrap items-center gap-3">
                <select
                    v-model="selectedEntity"
                    @change="applyFilters"
                    class="text-xs rounded-lg border-slate-300 focus:ring-indigo-500 focus:border-indigo-500 py-2"
                >
                    <option value="">All Entities</option>
                    <option v-for="ent in filterOptions.entities" :key="ent" :value="ent">{{ ent }}</option>
                </select>

                <select
                    v-model="selectedAction"
                    @change="applyFilters"
                    class="text-xs rounded-lg border-slate-300 focus:ring-indigo-500 focus:border-indigo-500 py-2"
                >
                    <option value="">All Action Types</option>
                    <option v-for="act in filterOptions.action_types" :key="act" :value="act">{{ act }}</option>
                </select>

                <select
                    v-model="selectedUser"
                    @change="applyFilters"
                    class="text-xs rounded-lg border-slate-300 focus:ring-indigo-500 focus:border-indigo-500 py-2"
                >
                    <option value="">All Operators</option>
                    <option v-for="u in filterOptions.users" :key="u.id" :value="u.id">{{ u.name }}</option>
                </select>

                <button
                    @click="resetFilters"
                    class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition"
                >
                    Reset Filters
                </button>
            </div>

            <!-- Main Audit Log Table -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="px-6 py-3.5">Timestamp</th>
                                <th class="px-6 py-3.5">Actor / Operator</th>
                                <th class="px-6 py-3.5">Action Event</th>
                                <th class="px-6 py-3.5">Target Entity</th>
                                <th class="px-6 py-3.5">IP & Client Info</th>
                                <th class="px-6 py-3.5 text-right">State Diff</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            <tr 
                                v-for="log in logs.data" 
                                :key="log.id" 
                                class="hover:bg-slate-50/80 transition"
                            >
                                <td class="px-6 py-3.5 font-mono text-[11px] text-slate-500 whitespace-nowrap">
                                    {{ new Date(log.recorded_at).toLocaleString() }}
                                </td>
                                <td class="px-6 py-3.5">
                                    <div class="font-semibold text-slate-900">{{ log.user?.name || 'Automated System' }}</div>
                                    <div class="text-[11px] text-slate-400 font-mono">{{ log.user?.email || 'N/A' }}</div>
                                </td>
                                <td class="px-6 py-3.5">
                                    <span 
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full font-mono text-[11px] font-semibold uppercase border"
                                        :class="getActionColor(log.action_type)"
                                    >
                                        {{ log.action_type }}
                                    </span>
                                </td>
                                <td class="px-6 py-3.5">
                                    <div class="font-medium text-slate-800">{{ log.target_entity }}</div>
                                    <div class="text-[10px] text-slate-400 font-mono truncate max-w-[120px]">{{ log.target_id }}</div>
                                </td>
                                <td class="px-6 py-3.5 text-slate-500">
                                    <div class="font-mono text-xs">{{ log.ip_address }}</div>
                                    <div class="text-[10px] text-slate-400 truncate max-w-[160px]" :title="log.user_agent">
                                        {{ log.user_agent }}
                                    </div>
                                </td>
                                <td class="px-6 py-3.5 text-right">
                                    <button
                                        v-if="log.old_state || log.new_state"
                                        @click="inspectedLog = log"
                                        class="inline-flex items-center px-2.5 py-1.5 rounded-md bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold border border-indigo-200 transition"
                                    >
                                        <FileCode class="w-3.5 h-3.5 mr-1" />
                                        Inspect Diff
                                    </button>
                                    <span v-else class="text-slate-400 text-xs italic">No payload</span>
                                </td>
                            </tr>
                            <tr v-if="logs.data.length === 0">
                                <td colspan="6" class="px-6 py-12 text-center text-slate-400 text-sm">
                                    No audit entries found matching the filter criteria.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination footer -->
                <div class="p-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    <div>
                        Showing <span class="font-bold text-slate-800">{{ logs.data.length }}</span> of 
                        <span class="font-bold text-slate-800">{{ logs.total }}</span> events
                    </div>
                    <div class="flex items-center space-x-2">
                        <Link
                            v-if="logs.prev_page_url"
                            :href="logs.prev_page_url"
                            class="px-3 py-1.5 border border-slate-300 rounded-md hover:bg-slate-50 text-slate-700 font-medium"
                        >
                            Previous
                        </Link>
                        <Link
                            v-if="logs.next_page_url"
                            :href="logs.next_page_url"
                            class="px-3 py-1.5 border border-slate-300 rounded-md hover:bg-slate-50 text-slate-700 font-medium"
                        >
                            Next
                        </Link>
                    </div>
                </div>
            </div>
        </div>

        <!-- JSON State Diff Modal -->
        <div
            v-if="inspectedLog"
            class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div class="bg-white rounded-xl shadow-2xl border border-slate-200 max-w-3xl w-full overflow-hidden flex flex-col max-h-[85vh]">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                    <div>
                        <div class="flex items-center space-x-2">
                            <span class="font-mono text-xs font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded border border-indigo-200">
                                {{ inspectedLog.action_type }}
                            </span>
                            <span class="text-xs text-slate-500">Target ID: {{ inspectedLog.target_id }}</span>
                        </div>
                        <h3 class="font-bold text-slate-900 text-sm mt-1">Pre-Change vs Post-Change State Visualizer</h3>
                    </div>
                    <button
                        @click="inspectedLog = null"
                        class="text-slate-400 hover:text-slate-600 p-1 rounded"
                    >
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-4 overflow-y-auto font-mono text-xs">
                    <!-- Pre-change state (Old) -->
                    <div class="bg-slate-900 text-slate-200 rounded-lg p-4 border border-slate-800">
                        <div class="flex items-center justify-between text-rose-400 text-xs font-bold pb-2 border-b border-slate-800 mb-2">
                            <span>PRE-CHANGE (OLD STATE)</span>
                        </div>
                        <pre class="overflow-x-auto whitespace-pre-wrap">{{ JSON.stringify(inspectedLog.old_state, null, 2) || '// No prior state recorded' }}</pre>
                    </div>

                    <!-- Post-change state (New) -->
                    <div class="bg-slate-900 text-slate-200 rounded-lg p-4 border border-slate-800">
                        <div class="flex items-center justify-between text-emerald-400 text-xs font-bold pb-2 border-b border-slate-800 mb-2">
                            <span>POST-CHANGE (NEW STATE)</span>
                        </div>
                        <pre class="overflow-x-auto whitespace-pre-wrap">{{ JSON.stringify(inspectedLog.new_state, null, 2) || '// Record was deleted' }}</pre>
                    </div>
                </div>

                <div class="p-4 border-t border-slate-100 bg-slate-50 flex justify-end">
                    <button
                        @click="inspectedLog = null"
                        class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-lg transition"
                    >
                        Close Inspector
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
