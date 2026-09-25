<script setup lang="ts">
import { ref } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { 
    Users, 
    UserPlus, 
    ShieldCheck, 
    Trash2, 
    X, 
    AlertCircle, 
    Check, 
    Key,
    Lock
} from 'lucide-vue-next';

interface Member {
    id: string;
    name: string;
    email: string;
    role: 'owner' | 'admin' | 'manager' | 'member';
    totp_enabled: boolean;
    failed_login_attempts: number;
    last_login_at: string | null;
    created_at: string;
}

const props = defineProps<{
    users: Member[];
    seatLimit: number;
    seatsUsed: number;
    availableSeats: number;
}>();

const isInviteModalOpen = ref(false);

const inviteForm = useForm({
    name: '',
    email: '',
    role: 'member',
    password: '',
});

const submitInvite = () => {
    inviteForm.post(route('team.store'), {
        onSuccess: () => {
            isInviteModalOpen.value = false;
            inviteForm.reset();
        },
    });
};

const updateMemberRole = (member: Member, newRole: string) => {
    router.patch(route('team.update-role', member.id), { role: newRole });
};

const removeMember = (member: Member) => {
    if (confirm(`Remove ${member.name} (${member.email}) from the tenant organization?`)) {
        router.delete(route('team.destroy', member.id));
    }
};

const getRoleBadge = (role: string) => {
    const map: Record<string, string> = {
        owner: 'bg-purple-100 text-purple-800 border-purple-200',
        admin: 'bg-indigo-100 text-indigo-800 border-indigo-200',
        manager: 'bg-blue-100 text-blue-800 border-blue-200',
        member: 'bg-slate-100 text-slate-800 border-slate-200',
    };
    return map[role] || 'bg-slate-100 text-slate-800';
};
</script>

<template>
    <Head title="Team & RBAC Matrix" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Header Row -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Organization Team & Access Control</h2>
                    <p class="text-sm text-slate-500">Manage member privileges, seat limits, and RBAC security policies.</p>
                </div>
                <div>
                    <button
                        @click="isInviteModalOpen = true"
                        :disabled="availableSeats <= 0"
                        class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 disabled:opacity-50 transition"
                    >
                        <UserPlus class="w-4 h-4 mr-2" />
                        Add Team Member
                    </button>
                </div>
            </div>

            <!-- Seat Utilization Banner -->
            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex flex-col md:flex-row items-center justify-between gap-4">
                <div class="flex items-center space-x-4">
                    <div class="p-3 bg-indigo-50 text-indigo-600 rounded-xl">
                        <Users class="w-6 h-6" />
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Subscription Seat Allocation</h3>
                        <p class="text-xs text-slate-500">
                            Currently using <span class="font-bold text-slate-800">{{ seatsUsed }}</span> of 
                            <span class="font-bold text-slate-800">{{ seatLimit }}</span> authorized team seats.
                        </p>
                    </div>
                </div>

                <div class="w-full md:w-64">
                    <div class="flex justify-between text-xs font-semibold text-slate-600 mb-1">
                        <span>Utilization</span>
                        <span>{{ Math.round((seatsUsed / seatLimit) * 100) }}%</span>
                    </div>
                    <div class="w-full bg-slate-100 h-2.5 rounded-full overflow-hidden">
                        <div 
                            class="bg-indigo-600 h-2.5 rounded-full transition-all"
                            :style="{ width: `${Math.min(100, (seatsUsed / seatLimit) * 100)}%` }"
                        ></div>
                    </div>
                </div>
            </div>

            <!-- Team Members Table -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="px-6 py-3.5">Member Details</th>
                                <th class="px-6 py-3.5">Assigned Role</th>
                                <th class="px-6 py-3.5">MFA Status</th>
                                <th class="px-6 py-3.5">Account Health</th>
                                <th class="px-6 py-3.5">Last Login</th>
                                <th class="px-6 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            <tr v-for="member in users" :key="member.id" class="hover:bg-slate-50 transition">
                                <td class="px-6 py-4">
                                    <div class="font-bold text-slate-900">{{ member.name }}</div>
                                    <div class="text-[11px] text-slate-400 font-mono">{{ member.email }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <select
                                        v-if="member.role !== 'owner'"
                                        :value="member.role"
                                        @change="updateMemberRole(member, ($event.target as HTMLSelectElement).value)"
                                        class="text-xs rounded-md border-slate-300 focus:ring-indigo-500 focus:border-indigo-500 py-1"
                                    >
                                        <option value="admin">Administrator</option>
                                        <option value="manager">Sales Manager</option>
                                        <option value="member">Team Member</option>
                                    </select>
                                    <span 
                                        v-else
                                        class="px-2.5 py-0.5 rounded-full font-bold text-[10px] uppercase border"
                                        :class="getRoleBadge(member.role)"
                                    >
                                        Organization Owner
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span 
                                        v-if="member.totp_enabled"
                                        class="inline-flex items-center text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded text-[11px] font-medium border border-emerald-200"
                                    >
                                        <ShieldCheck class="w-3.5 h-3.5 mr-1 text-emerald-600" /> 2FA Active
                                    </span>
                                    <span v-else class="text-slate-400 text-xs italic">Disabled</span>
                                </td>
                                <td class="px-6 py-4">
                                    <span 
                                        v-if="member.failed_login_attempts > 0"
                                        class="inline-flex items-center text-amber-700 bg-amber-50 px-2 py-0.5 rounded text-[10px] font-mono border border-amber-200"
                                    >
                                        {{ member.failed_login_attempts }} failed attempts
                                    </span>
                                    <span v-else class="text-emerald-600 text-xs font-medium flex items-center">
                                        <Check class="w-3.5 h-3.5 mr-1" /> Secure
                                    </span>
                                </td>
                                <td class="px-6 py-4 font-mono text-[11px] text-slate-500">
                                    {{ member.last_login_at ? new Date(member.last_login_at).toLocaleString() : 'Never' }}
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <button
                                        v-if="member.role !== 'owner'"
                                        @click="removeMember(member)"
                                        class="p-1.5 text-slate-400 hover:text-rose-600 rounded hover:bg-rose-50 transition"
                                        title="Revoke Member Access"
                                    >
                                        <Trash2 class="w-4 h-4" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Granular RBAC Permission Matrix Legend -->
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
                <h3 class="font-bold text-slate-900 text-sm mb-3">Role-Based Access Control (RBAC) Privilege Matrix</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs text-left">
                        <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200">
                            <tr>
                                <th class="py-2.5 px-4">Action / Privilege</th>
                                <th class="py-2.5 px-4 text-center">Owner</th>
                                <th class="py-2.5 px-4 text-center">Admin</th>
                                <th class="py-2.5 px-4 text-center">Manager</th>
                                <th class="py-2.5 px-4 text-center">Member</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            <tr>
                                <td class="py-2 px-4 font-medium">Manage Subscription & Billing Plans</td>
                                <td class="py-2 px-4 text-center text-emerald-600 font-bold">✓</td>
                                <td class="py-2 px-4 text-center text-slate-300">✗</td>
                                <td class="py-2 px-4 text-center text-slate-300">✗</td>
                                <td class="py-2 px-4 text-center text-slate-300">✗</td>
                            </tr>
                            <tr>
                                <td class="py-2 px-4 font-medium">Invite & Manage Team Roles</td>
                                <td class="py-2 px-4 text-center text-emerald-600 font-bold">✓</td>
                                <td class="py-2 px-4 text-center text-emerald-600 font-bold">✓</td>
                                <td class="py-2 px-4 text-center text-slate-300">✗</td>
                                <td class="py-2 px-4 text-center text-slate-300">✗</td>
                            </tr>
                            <tr>
                                <td class="py-2 px-4 font-medium">Inspect Security Audit Trail & Diffs</td>
                                <td class="py-2 px-4 text-center text-emerald-600 font-bold">✓</td>
                                <td class="py-2 px-4 text-center text-emerald-600 font-bold">✓</td>
                                <td class="py-2 px-4 text-center text-slate-300">✗</td>
                                <td class="py-2 px-4 text-center text-slate-300">✗</td>
                            </tr>
                            <tr>
                                <td class="py-2 px-4 font-medium">Delete CRM Leads & Reset Stages</td>
                                <td class="py-2 px-4 text-center text-emerald-600 font-bold">✓</td>
                                <td class="py-2 px-4 text-center text-emerald-600 font-bold">✓</td>
                                <td class="py-2 px-4 text-center text-emerald-600 font-bold">✓</td>
                                <td class="py-2 px-4 text-center text-slate-300">✗</td>
                            </tr>
                            <tr>
                                <td class="py-2 px-4 font-medium">Create Leads & Update Assigned Deals</td>
                                <td class="py-2 px-4 text-center text-emerald-600 font-bold">✓</td>
                                <td class="py-2 px-4 text-center text-emerald-600 font-bold">✓</td>
                                <td class="py-2 px-4 text-center text-emerald-600 font-bold">✓</td>
                                <td class="py-2 px-4 text-center text-emerald-600 font-bold">✓</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Add Member Modal -->
        <div
            v-if="isInviteModalOpen"
            class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div class="bg-white rounded-xl shadow-2xl border border-slate-200 max-w-md w-full overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-bold text-slate-900 text-sm">Add Team Member</h3>
                    <button @click="isInviteModalOpen = false" class="text-slate-400 hover:text-slate-600">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitInvite" class="p-6 space-y-4 text-xs">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Full Name *</label>
                        <input
                            v-model="inviteForm.name"
                            type="text"
                            required
                            class="w-full rounded-md border-slate-300 text-xs focus:ring-indigo-500 focus:border-indigo-500"
                        />
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Email Address *</label>
                        <input
                            v-model="inviteForm.email"
                            type="email"
                            required
                            class="w-full rounded-md border-slate-300 text-xs focus:ring-indigo-500 focus:border-indigo-500"
                        />
                        <span v-if="inviteForm.errors.email" class="text-rose-600 text-[11px] mt-1 block">
                            {{ inviteForm.errors.email }}
                        </span>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Role Privileges *</label>
                        <select
                            v-model="inviteForm.role"
                            class="w-full rounded-md border-slate-300 text-xs focus:ring-indigo-500 focus:border-indigo-500"
                        >
                            <option value="member">Team Member</option>
                            <option value="manager">Sales Manager</option>
                            <option value="admin">Administrator</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Temporary Password *</label>
                        <input
                            v-model="inviteForm.password"
                            type="password"
                            required
                            placeholder="Minimum 8 characters"
                            class="w-full rounded-md border-slate-300 text-xs focus:ring-indigo-500 focus:border-indigo-500 font-mono"
                        />
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-end space-x-3">
                        <button
                            type="button"
                            @click="isInviteModalOpen = false"
                            class="px-4 py-2 border border-slate-300 rounded-lg text-slate-700 hover:bg-slate-50 font-semibold"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="inviteForm.processing"
                            class="px-4 py-2 bg-indigo-600 rounded-lg text-white font-semibold hover:bg-indigo-700"
                        >
                            Create User
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
