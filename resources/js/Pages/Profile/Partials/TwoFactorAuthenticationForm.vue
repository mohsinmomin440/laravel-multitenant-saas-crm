<script setup lang="ts">
import { ref } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { ShieldCheck, ShieldAlert, Key, Lock, Check } from 'lucide-vue-next';

const page = usePage();
const user = page.props.auth.user;

const isSettingUp = ref(false);
const qrCodeUri = ref<string | null>(null);
const secretKey = ref<string | null>(null);
const setupLoading = ref(false);

const enableForm = useForm({
    code: '',
});

const disableForm = useForm({
    password: '',
});

const startSetup = async () => {
    setupLoading.value = true;
    try {
        const response = await axios.post(route('mfa.setup'));
        qrCodeUri.value = response.data.qr_code;
        secretKey.value = response.data.secret;
        isSettingUp.value = true;
    } catch (e) {
        console.error(e);
    } finally {
        setupLoading.value = false;
    }
};

const confirmEnable = () => {
    enableForm.post(route('mfa.enable'), {
        onSuccess: () => {
            isSettingUp.value = false;
            qrCodeUri.value = null;
            secretKey.value = null;
            enableForm.reset();
        },
    });
};

const disable2FA = () => {
    if (confirm('Are you sure you want to disable Two-Factor Authentication on your account?')) {
        disableForm.post(route('mfa.disable'), {
            onSuccess: () => {
                disableForm.reset();
            },
        });
    }
};
</script>

<template>
    <section>
        <header>
            <div class="flex items-center space-x-2">
                <ShieldCheck class="w-5 h-5 text-indigo-600" />
                <h2 class="text-lg font-bold text-slate-900">Two-Factor Authentication (2FA)</h2>
            </div>
            <p class="mt-1 text-xs text-slate-500">
                Enforce RFC 6238 time-based one-time passcodes (TOTP) during login to prevent credential attacks.
            </p>
        </header>

        <div class="mt-6">
            <!-- Active 2FA State -->
            <div v-if="user?.totp_enabled" class="space-y-4">
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 flex items-start space-x-3">
                    <Check class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5" />
                    <div>
                        <h4 class="text-xs font-bold text-emerald-900">Two-Factor Authentication is currently active</h4>
                        <p class="text-xs text-emerald-700 mt-0.5">
                            Your account requires an authenticator passcode on every authentication attempt.
                        </p>
                    </div>
                </div>

                <form @submit.prevent="disable2FA" class="max-w-md space-y-3">
                    <label class="block text-xs font-semibold text-slate-700">Enter Current Password to Disable</label>
                    <input
                        v-model="disableForm.password"
                        type="password"
                        placeholder="Current account password"
                        class="w-full text-xs rounded-md border-slate-300 focus:ring-rose-500 focus:border-rose-500"
                    />
                    <span v-if="disableForm.errors.password" class="text-xs text-rose-600 block">
                        {{ disableForm.errors.password }}
                    </span>
                    <button
                        type="submit"
                        :disabled="disableForm.processing"
                        class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-lg transition"
                    >
                        Disable 2FA Protection
                    </button>
                </form>
            </div>

            <!-- Inactive 2FA State -->
            <div v-else-if="!isSettingUp">
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                    <div>
                        <h4 class="text-xs font-bold text-slate-900">Two-Factor Authentication is disabled</h4>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Protect your organization by linking an authenticator app (Google Authenticator, Authy, 1Password).
                        </p>
                    </div>
                    <button
                        @click="startSetup"
                        :disabled="setupLoading"
                        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg transition shadow-xs"
                    >
                        {{ setupLoading ? 'Generating Secret...' : 'Setup 2FA' }}
                    </button>
                </div>
            </div>

            <!-- 2FA Enrollment Workflow -->
            <div v-else class="space-y-4 p-5 rounded-xl border border-indigo-100 bg-indigo-50/40">
                <h4 class="text-sm font-bold text-slate-900">Step 1: Scan QR Code</h4>
                <p class="text-xs text-slate-600">
                    Open your mobile authenticator app and scan this barcode, or manually input the secret key below.
                </p>

                <div class="flex flex-col sm:flex-row items-center gap-6 py-2">
                    <div v-if="qrCodeUri" class="bg-white p-3 rounded-lg border border-slate-200 shadow-xs">
                        <img :src="qrCodeUri" alt="TOTP QR Code" class="w-40 h-40" />
                    </div>

                    <div class="space-y-2 text-xs">
                        <span class="font-semibold text-slate-700 block">Manual Configuration Key:</span>
                        <div class="font-mono bg-white px-3 py-1.5 rounded border border-slate-300 text-slate-800 select-all font-bold tracking-wider">
                            {{ secretKey }}
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-indigo-100">
                    <h4 class="text-sm font-bold text-slate-900 mb-2">Step 2: Enter Verification Code</h4>
                    <form @submit.prevent="confirmEnable" class="max-w-sm space-y-3">
                        <input
                            v-model="enableForm.code"
                            type="text"
                            maxlength="6"
                            placeholder="6-digit code (e.g. 123456)"
                            class="w-full text-center font-mono font-bold tracking-widest text-lg rounded-md border-slate-300 focus:ring-indigo-500 focus:border-indigo-500"
                        />
                        <span v-if="enableForm.errors.code" class="text-xs text-rose-600 block">
                            {{ enableForm.errors.code }}
                        </span>

                        <div class="flex items-center space-x-3">
                            <button
                                type="button"
                                @click="isSettingUp = false"
                                class="px-4 py-2 border border-slate-300 rounded-lg text-xs font-semibold text-slate-700 hover:bg-white"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="enableForm.processing || enableForm.code.length !== 6"
                                class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-xs"
                            >
                                Activate 2FA
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
</template>
