<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { 
    Plus, 
    Search, 
    DollarSign, 
    Building2, 
    User, 
    Phone, 
    Mail, 
    Trash2, 
    Edit, 
    X,
    Filter,
    ArrowRight
} from 'lucide-vue-next';

interface Lead {
    id: string;
    first_name: string;
    last_name: string;
    company_name: string | null;
    email: string;
    phone: string | null;
    status: string;
    estimated_deal_value: number;
    assigned_user_id: string | null;
    assigned_user?: { id: string; name: string; email: string };
    notes: string | null;
    created_at: string;
}

interface Column {
    id: string;
    title: string;
    leads: Lead[];
    total_value: number;
}

interface UserSummary {
    id: string;
    name: string;
    email: string;
    role: string;
}

const props = defineProps<{
    columns: Record<string, Column>;
    metrics: {
        total_pipeline_value: number;
        active_leads_count: number;
        won_leads_count: number;
        conversion_rate: number;
    };
    users: UserSummary[];
    filters: {
        search: string;
        assigned_user_id: string;
    };
}>();

// Local copy for instant optimistic updates during drag and drop
const localColumns = ref<Record<string, Column>>(JSON.parse(JSON.stringify(props.columns)));

const draggedLead = ref<Lead | null>(null);
const searchInput = ref(props.filters.search);
const selectedUser = ref(props.filters.assigned_user_id);

const isCreateModalOpen = ref(false);
const isEditModalOpen = ref(false);
const editingLead = ref<Lead | null>(null);

const form = useForm({
    first_name: '',
    last_name: '',
    company_name: '',
    email: '',
    phone: '',
    status: 'new',
    estimated_deal_value: 0,
    assigned_user_id: '',
    notes: '',
});

const formatCurrency = (val: number) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        maximumFractionDigits: 0,
    }).format(val);
};

const applyFilters = () => {
    router.get(
        route('crm.pipeline'),
        {
            search: searchInput.value,
            assigned_user_id: selectedUser.value,
        },
        { preserveState: true, preserveScroll: true }
    );
};

// HTML5 Drag and Drop handlers
const onDragStart = (lead: Lead, event: DragEvent) => {
    draggedLead.value = lead;
    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', lead.id);
    }
};

const onDrop = (targetStatus: string) => {
    if (!draggedLead.value || draggedLead.value.status === targetStatus) {
        draggedLead.value = null;
        return;
    }

    const lead = draggedLead.value;
    const originStatus = lead.status;

    // Optimistic UI mutation
    const sourceList = localColumns.value[originStatus].leads;
    const targetList = localColumns.value[targetStatus].leads;

    const leadIndex = sourceList.findIndex((l) => l.id === lead.id);
    if (leadIndex > -1) {
        sourceList.splice(leadIndex, 1);
        lead.status = targetStatus;
        targetList.unshift(lead);

        // Recalculate totals
        localColumns.value[originStatus].total_value = sourceList.reduce(
            (sum, l) => sum + Number(l.estimated_deal_value), 0
        );
        localColumns.value[targetStatus].total_value = targetList.reduce(
            (sum, l) => sum + Number(l.estimated_deal_value), 0
        );
    }

    draggedLead.value = null;

    // Background server sync
    router.patch(
        route('leads.update-stage', lead.id),
        { status: targetStatus },
        {
            preserveState: true,
            preserveScroll: true,
            onError: () => {
                // Revert on failure
                localColumns.value = JSON.parse(JSON.stringify(props.columns));
            },
        }
    );
};

const openCreateModal = () => {
    form.reset();
    form.status = 'new';
    form.estimated_deal_value = 50000;
    isCreateModalOpen.value = true;
};

const submitCreate = () => {
    form.post(route('leads.store'), {
        onSuccess: () => {
            isCreateModalOpen.value = false;
            localColumns.value = JSON.parse(JSON.stringify(props.columns));
        },
    });
};

const openEditModal = (lead: Lead) => {
    editingLead.value = lead;
    form.first_name = lead.first_name;
    form.last_name = lead.last_name;
    form.company_name = lead.company_name || '';
    form.email = lead.email;
    form.phone = lead.phone || '';
    form.status = lead.status;
    form.estimated_deal_value = Number(lead.estimated_deal_value);
    form.assigned_user_id = lead.assigned_user_id || '';
    form.notes = lead.notes || '';
    isEditModalOpen.value = true;
};

const submitEdit = () => {
    if (!editingLead.value) return;
    form.put(route('leads.update', editingLead.value.id), {
        onSuccess: () => {
            isEditModalOpen.value = false;
            editingLead.value = null;
            localColumns.value = JSON.parse(JSON.stringify(props.columns));
        },
    });
};

const deleteLead = (lead: Lead) => {
    if (confirm(`Are you sure you want to delete lead "${lead.first_name} ${lead.last_name}"?`)) {
        router.delete(route('leads.destroy', lead.id), {
            preserveScroll: true,
            onSuccess: () => {
                localColumns.value = JSON.parse(JSON.stringify(props.columns));
            },
        });
    }
};
</script>

<template>
    <Head title="CRM Lead Pipeline" />

    <AuthenticatedLayout>
        <div class="h-full flex flex-col space-y-4">
            <!-- Header & Action Row -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Interactive Deal Pipeline</h2>
                    <p class="text-sm text-slate-500">Drag-and-drop deals across lifecycle stages with optimistic state sync.</p>
                </div>
                <div>
                    <button
                        @click="openCreateModal"
                        class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 shadow-sm transition"
                    >
                        <Plus class="w-4 h-4 mr-2" />
                        Create New Lead
                    </button>
                </div>
            </div>

            <!-- Pipeline Metrics Summary Banner -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <div class="bg-white p-3 rounded-lg border border-slate-200 shadow-xs flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Pipeline Total:</span>
                    <span class="font-bold text-slate-900 text-sm font-mono">{{ formatCurrency(metrics.total_pipeline_value) }}</span>
                </div>
                <div class="bg-white p-3 rounded-lg border border-slate-200 shadow-xs flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">In-Flight Deals:</span>
                    <span class="font-bold text-blue-600 text-sm font-mono">{{ metrics.active_leads_count }}</span>
                </div>
                <div class="bg-white p-3 rounded-lg border border-slate-200 shadow-xs flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Closed Won:</span>
                    <span class="font-bold text-emerald-600 text-sm font-mono">{{ metrics.won_leads_count }}</span>
                </div>
                <div class="bg-white p-3 rounded-lg border border-slate-200 shadow-xs flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Win Rate:</span>
                    <span class="font-bold text-purple-600 text-sm font-mono">{{ metrics.conversion_rate }}%</span>
                </div>
            </div>

            <!-- Search and Filter Bar -->
            <div class="bg-white p-3 rounded-lg border border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-1 items-center space-x-3 min-w-[280px]">
                    <div class="relative flex-1">
                        <Search class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" />
                        <input
                            v-model="searchInput"
                            @keyup.enter="applyFilters"
                            type="text"
                            placeholder="Filter by contact name, company or email..."
                            class="w-full pl-9 pr-3 py-1.5 text-xs rounded-md border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"
                        />
                    </div>
                    <select
                        v-model="selectedUser"
                        @change="applyFilters"
                        class="text-xs rounded-md border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 py-1.5"
                    >
                        <option value="">All Assigned Reps</option>
                        <option v-for="user in users" :key="user.id" :value="user.id">
                            {{ user.name }} ({{ user.role }})
                        </option>
                    </select>
                </div>
                <button
                    @click="applyFilters"
                    class="px-3 py-1.5 bg-slate-100 text-slate-700 hover:bg-slate-200 text-xs font-semibold rounded-md transition"
                >
                    Apply Filter
                </button>
            </div>

            <!-- Kanban Columns Container (Horizontal Scrollable) -->
            <div class="flex-1 flex gap-4 overflow-x-auto pb-6 pt-2">
                <div
                    v-for="(column, colKey) in localColumns"
                    :key="colKey"
                    @dragover.prevent
                    @drop="onDrop(String(colKey))"
                    class="w-80 flex-shrink-0 flex flex-col bg-slate-100/80 rounded-xl border border-slate-200/90 max-h-[calc(100vh-320px)]"
                >
                    <!-- Column Header -->
                    <div class="p-3 border-b border-slate-200 flex items-center justify-between bg-white rounded-t-xl">
                        <div>
                            <span class="text-xs font-bold text-slate-800 uppercase tracking-wide">
                                {{ column.title }}
                            </span>
                            <div class="text-[11px] font-mono text-slate-500 mt-0.5">
                                {{ formatCurrency(column.total_value) }}
                            </div>
                        </div>
                        <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200">
                            {{ column.leads.length }}
                        </span>
                    </div>

                    <!-- Column Cards Stream -->
                    <div class="p-2 space-y-2.5 overflow-y-auto flex-1">
                        <div
                            v-for="lead in column.leads"
                            :key="lead.id"
                            draggable="true"
                            @dragstart="onDragStart(lead, $event)"
                            class="bg-white p-3 rounded-lg border border-slate-200 shadow-xs hover:shadow-md cursor-grab active:cursor-grabbing transition group relative select-none"
                        >
                            <!-- Card Header -->
                            <div class="flex items-start justify-between">
                                <div>
                                    <h4 class="font-bold text-slate-900 text-xs leading-tight">
                                        {{ lead.first_name }} {{ lead.last_name }}
                                    </h4>
                                    <div class="text-[11px] text-slate-500 flex items-center mt-0.5">
                                        <Building2 class="w-3 h-3 mr-1 text-slate-400" />
                                        {{ lead.company_name || 'Direct Lead' }}
                                    </div>
                                </div>
                                <span class="font-mono text-xs font-bold text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-100">
                                    {{ formatCurrency(lead.estimated_deal_value) }}
                                </span>
                            </div>

                            <!-- Card Contact Details -->
                            <div class="mt-2.5 pt-2 border-t border-slate-100 space-y-1 text-[11px] text-slate-600">
                                <div class="flex items-center truncate">
                                    <Mail class="w-3 h-3 mr-1 text-slate-400 flex-shrink-0" />
                                    <span class="truncate">{{ lead.email }}</span>
                                </div>
                                <div v-if="lead.phone" class="flex items-center">
                                    <Phone class="w-3 h-3 mr-1 text-slate-400 flex-shrink-0" />
                                    <span>{{ lead.phone }}</span>
                                </div>
                            </div>

                            <!-- Card Footer: Assigned rep & actions -->
                            <div class="mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-between text-[11px]">
                                <span class="text-slate-500 flex items-center">
                                    <User class="w-3 h-3 mr-1 text-slate-400" />
                                    {{ lead.assigned_user?.name || 'Unassigned' }}
                                </span>

                                <div class="opacity-0 group-hover:opacity-100 transition flex items-center space-x-1">
                                    <button
                                        @click="openEditModal(lead)"
                                        class="p-1 text-slate-400 hover:text-indigo-600 rounded"
                                        title="Edit Lead"
                                    >
                                        <Edit class="w-3.5 h-3.5" />
                                    </button>
                                    <button
                                        @click="deleteLead(lead)"
                                        class="p-1 text-slate-400 hover:text-rose-600 rounded"
                                        title="Delete Lead"
                                    >
                                        <Trash2 class="w-3.5 h-3.5" />
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div
                            v-if="column.leads.length === 0"
                            class="border-2 border-dashed border-slate-200 rounded-lg p-6 text-center text-slate-400 text-xs"
                        >
                            Drop deal cards here
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create / Edit Lead Modal -->
        <div
            v-if="isCreateModalOpen || isEditModalOpen"
            class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div class="bg-white rounded-xl shadow-2xl border border-slate-200 max-w-lg w-full overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-bold text-slate-900 text-base">
                        {{ isCreateModalOpen ? 'Create New Pipeline Deal' : 'Edit Deal Details' }}
                    </h3>
                    <button
                        @click="isCreateModalOpen = false; isEditModalOpen = false"
                        class="text-slate-400 hover:text-slate-600"
                    >
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="isCreateModalOpen ? submitCreate() : submitEdit()" class="p-6 space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">First Name *</label>
                            <input
                                v-model="form.first_name"
                                type="text"
                                required
                                class="w-full text-xs rounded-md border-slate-300 focus:ring-indigo-500 focus:border-indigo-500"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Last Name *</label>
                            <input
                                v-model="form.last_name"
                                type="text"
                                required
                                class="w-full text-xs rounded-md border-slate-300 focus:ring-indigo-500 focus:border-indigo-500"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Email *</label>
                            <input
                                v-model="form.email"
                                type="email"
                                required
                                class="w-full text-xs rounded-md border-slate-300 focus:ring-indigo-500 focus:border-indigo-500"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Phone</label>
                            <input
                                v-model="form.phone"
                                type="text"
                                class="w-full text-xs rounded-md border-slate-300 focus:ring-indigo-500 focus:border-indigo-500"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Company / Organization</label>
                            <input
                                v-model="form.company_name"
                                type="text"
                                class="w-full text-xs rounded-md border-slate-300 focus:ring-indigo-500 focus:border-indigo-500"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Estimated Deal ($) *</label>
                            <input
                                v-model="form.estimated_deal_value"
                                type="number"
                                step="1000"
                                required
                                class="w-full text-xs rounded-md border-slate-300 focus:ring-indigo-500 focus:border-indigo-500 font-mono"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Pipeline Stage *</label>
                            <select
                                v-model="form.status"
                                class="w-full text-xs rounded-md border-slate-300 focus:ring-indigo-500 focus:border-indigo-500"
                            >
                                <option value="new">New Inbound</option>
                                <option value="contacted">Contacted</option>
                                <option value="qualified">Qualified</option>
                                <option value="proposal">Proposal Sent</option>
                                <option value="negotiation">Negotiation</option>
                                <option value="won">Closed Won</option>
                                <option value="lost">Closed Lost</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Assigned Sales Rep</label>
                            <select
                                v-model="form.assigned_user_id"
                                class="w-full text-xs rounded-md border-slate-300 focus:ring-indigo-500 focus:border-indigo-500"
                            >
                                <option value="">Unassigned</option>
                                <option v-for="user in users" :key="user.id" :value="user.id">
                                    {{ user.name }} ({{ user.role }})
                                </option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Contract / Deal Notes</label>
                        <textarea
                            v-model="form.notes"
                            rows="2"
                            class="w-full text-xs rounded-md border-slate-300 focus:ring-indigo-500 focus:border-indigo-500"
                            placeholder="Add background context, negotiation requirements..."
                        ></textarea>
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-end space-x-3">
                        <button
                            type="button"
                            @click="isCreateModalOpen = false; isEditModalOpen = false"
                            class="px-4 py-2 border border-slate-300 rounded-lg text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-4 py-2 bg-indigo-600 rounded-lg text-xs font-semibold text-white hover:bg-indigo-700 transition"
                        >
                            {{ isCreateModalOpen ? 'Create Lead' : 'Save Changes' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
