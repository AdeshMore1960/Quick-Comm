<template>
    <section class="relative isolate overflow-hidden bg-slate-50 py-8 sm:py-12">
        <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_top_left,rgba(56,189,248,0.12),transparent_48%),radial-gradient(circle_at_bottom_right,rgba(148,163,184,0.16),transparent_52%)]"></div>
        <div class="pointer-events-none absolute -left-20 top-12 -z-10 h-52 w-52 rounded-full bg-sky-200/30 blur-3xl"></div>
        <div class="pointer-events-none absolute -right-24 bottom-8 -z-10 h-56 w-56 rounded-full bg-slate-200/40 blur-3xl"></div>

        <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid gap-6 lg:grid-cols-[320px_1fr]">
                <aside class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="avatar-shell mx-auto">
                        <div class="avatar-glow"></div>
                        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                            <div v-if="profileImageSrc" class="h-24 w-24">
                                <img :src="profileImageSrc" alt="Profile" class="h-full w-full object-cover" />
                            </div>
                            <div v-else class="flex h-24 w-24 items-center justify-center bg-sky-100 text-3xl font-black text-sky-700">
                                {{ initials }}
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 text-center">
                        <input
                            ref="profileImageInput"
                            type="file"
                            accept="image/png,image/jpeg,image/jpg,image/webp"
                            class="hidden"
                            @change="onProfileImageChange"
                        />
                        <button
                            type="button"
                            class="inline-flex items-center rounded-full border border-slate-300 bg-white px-3.5 py-1.5 text-xs font-bold uppercase tracking-[0.08em] text-slate-700 transition hover:border-sky-300 hover:bg-sky-50 hover:text-sky-700"
                            @click="openProfileImagePicker"
                        >
                            Change photo
                        </button>
                        <p class="mt-1.5 text-[11px] text-slate-500">PNG/JPG/WEBP up to 2MB</p>
                    </div>

                    <h2 class="mt-4 text-center text-xl font-black tracking-tight text-slate-900">{{ form.name || 'Your Profile' }}</h2>
                    <p class="mt-1 text-center text-sm text-slate-500">{{ form.email || 'No email available' }}</p>

                    <div class="mt-6 space-y-3 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                        <div>
                            <div class="text-xs font-bold uppercase tracking-[0.08em] text-slate-500">Phone</div>
                            <div class="mt-1 text-sm font-medium text-slate-800">{{ form.phone || 'Not set' }}</div>
                        </div>
                        <div>
                            <div class="text-xs font-bold uppercase tracking-[0.08em] text-slate-500">Location</div>
                            <div class="mt-1 text-sm font-medium text-slate-800">{{ fullLocation }}</div>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="mt-6 w-full rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-sm font-bold text-rose-700 transition hover:bg-rose-100 disabled:cursor-not-allowed disabled:opacity-60"
                        :disabled="loggingOut"
                        @click="handleLogout"
                    >
                        {{ loggingOut ? 'Logging out...' : 'Logout' }}
                    </button>
                </aside>

                <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 lg:p-8">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h1 class="text-2xl font-black tracking-tight text-slate-900 sm:text-3xl">My Profile</h1>
                            <p class="mt-1 text-sm text-slate-500">Keep your account details up to date for faster checkout and order updates.</p>
                        </div>
                        <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">Secure Profile</span>
                    </div>

                    <transition name="fade-slide">
                        <div v-if="banner.message" :class="bannerClass" class="mt-4 rounded-xl border px-4 py-3 text-sm font-medium">
                            {{ banner.message }}
                        </div>
                    </transition>

                    <div v-if="loading" class="mt-6 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                        Loading profile details...
                    </div>

                    <form v-else class="mt-6 space-y-5" @submit.prevent="updateProfile">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">Name</label>
                                <input v-model.trim="form.name" type="text" placeholder="Enter your name" class="field" />
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">Email</label>
                                <input v-model.trim="form.email" type="email" placeholder="Enter your email" class="field" />
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-3">
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">Phone</label>
                                <input v-model.trim="form.phone" type="text" placeholder="Enter phone number" class="field" />
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">Gender</label>
                                <select v-model="form.gender" class="field">
                                    <option value="">Select</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">Date of Birth</label>
                                <input v-model="form.dob" type="date" :max="today" class="field" />
                            </div>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">Address</label>
                            <input v-model.trim="form.address" type="text" placeholder="Street address" class="field" />
                        </div>

                        <div class="grid gap-4 sm:grid-cols-3">
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">City</label>
                                <input v-model.trim="form.city" type="text" class="field" />
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">State</label>
                                <input v-model.trim="form.state" type="text" class="field" />
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">Country</label>
                                <input v-model.trim="form.country" type="text" class="field" />
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-3">
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">Postal Code</label>
                                <input v-model.trim="form.postal_code" type="text" class="field" />
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">New Password</label>
                                <input v-model="form.password" type="password" placeholder="Leave blank if unchanged" class="field" />
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">Confirm Password</label>
                                <input v-model="form.password_confirmation" type="password" placeholder="Confirm new password" class="field" />
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-3 pt-2">
                            <button
                                type="submit"
                                class="inline-flex items-center rounded-xl bg-slate-900 px-5 py-3 text-sm font-bold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-60"
                                :disabled="saving"
                            >
                                {{ saving ? 'Saving...' : 'Save Changes' }}
                            </button>

                            <button
                                type="button"
                                class="inline-flex items-center rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-bold text-slate-700 transition hover:bg-slate-50"
                                @click="fetchProfile"
                            >
                                Reset Form
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
</template>

<script>
import api from "../../axios";
import { clearUser } from "../../auth";

export default {
    name: 'Profile',
    data() {
        return {
            loading: true,
            saving: false,
            loggingOut: false,
            banner: { type: '', message: '' },
            selectedProfileImage: null,
            profileImagePreview: '',
            form: {
                name: '',
                email: '',
                phone: '',
                gender: '',
                dob: '',
                address: '',
                city: '',
                state: '',
                country: '',
                postal_code: '',
                profile_image: '',
                password: '',
                password_confirmation: '',
            },
        };
    },
    computed: {
        initials() {
            const name = (this.form.name || '').trim();
            if (!name) return 'U';
            const parts = name.split(/\s+/).slice(0, 2);
            return parts.map((p) => p.charAt(0).toUpperCase()).join('');
        },
        fullLocation() {
            const pieces = [this.form.city, this.form.state, this.form.country]
                .map((v) => (v || '').trim())
                .filter(Boolean);
            return pieces.length ? pieces.join(', ') : 'Not set';
        },
        profileImageSrc() {
            return this.profileImagePreview || this.form.profile_image || '';
        },
        today() {
            return new Date().toISOString().slice(0, 10);
        },
        bannerClass() {
            return this.banner.type === 'success'
                ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                : 'border-rose-200 bg-rose-50 text-rose-700';
        },
    },
    mounted() {
        this.fetchProfile();
    },
    methods: {
        async fetchProfile() {
            this.loading = true;
            this.banner = { type: '', message: '' };
            try {
                const res = await api.get('/profile');
                this.form = {
                    ...this.form,
                    name: res.data?.name || '',
                    email: res.data?.email || '',
                    phone: res.data?.phone || '',
                    gender: res.data?.gender || '',
                    dob: res.data?.dob ? String(res.data.dob).substring(0, 10) : '',
                    address: res.data?.address || '',
                    city: res.data?.city || '',
                    state: res.data?.state || '',
                    country: res.data?.country || '',
                    postal_code: res.data?.postal_code || '',
                    profile_image: res.data?.profile_image || '',
                    password: '',
                    password_confirmation: '',
                };
                this.selectedProfileImage = null;
                this.profileImagePreview = '';
            } catch (error) {
                console.error('Failed to fetch profile', error);
                this.showBanner('error', 'Unable to load profile. Please refresh and try again.');
            } finally {
                this.loading = false;
            }
        },
        openProfileImagePicker() {
            this.$refs.profileImageInput?.click();
        },
        onProfileImageChange(event) {
            const file = event?.target?.files?.[0];
            if (!file) return;

            const maxSize = 2 * 1024 * 1024;
            if (file.size > maxSize) {
                this.showBanner('error', 'Image must be 2MB or smaller.');
                event.target.value = '';
                return;
            }

            this.selectedProfileImage = file;
            this.profileImagePreview = URL.createObjectURL(file);
        },
        async updateProfile() {
            this.saving = true;
            this.banner = { type: '', message: '' };
            try {
                const payload = {
                    name: this.form.name,
                    email: this.form.email,
                    phone: this.form.phone,
                    gender: this.form.gender,
                    dob: this.form.dob,
                    address: this.form.address,
                    city: this.form.city,
                    state: this.form.state,
                    country: this.form.country,
                    postal_code: this.form.postal_code,
                    password: this.form.password,
                    password_confirmation: this.form.password_confirmation,
                };

                if (!payload.password) {
                    delete payload.password;
                    delete payload.password_confirmation;
                }

                if (this.selectedProfileImage) {
                    const formData = new FormData();
                    formData.append('_method', 'PUT');
                    Object.entries(payload).forEach(([key, value]) => {
                        if (value !== null && value !== undefined) {
                            formData.append(key, value);
                        }
                    });
                    formData.append('profile_image', this.selectedProfileImage);

                    await api.post('/profile', formData, {
                        headers: {
                            'Content-Type': 'multipart/form-data',
                        },
                    });
                } else {
                    await api.put('/profile', payload);
                }

                this.form.password = '';
                this.form.password_confirmation = '';
                this.selectedProfileImage = null;
                this.profileImagePreview = '';
                await this.fetchProfile();
                this.showBanner('success', 'Profile updated successfully.');
            } catch (error) {
                console.error('Update failed', error?.response?.data || error);
                const validation = error?.response?.data?.errors;
                const validationMessage = validation
                    ? Object.values(validation).flat().join(' ')
                    : null;
                this.showBanner('error', validationMessage || error?.response?.data?.message || 'Failed to update profile.');
            } finally {
                this.saving = false;
            }
        },
        async handleLogout() {
            this.loggingOut = true;
            try {
                await api.post('/logout');
            } catch (error) {
                console.error('Logout failed', error);
            } finally {
                    clearUser();
                this.loggingOut = false;
                this.$router.push('/login');
            }
        },
        showBanner(type, message) {
            this.banner = { type, message };
            setTimeout(() => {
                if (this.banner.message === message) {
                    this.banner = { type: '', message: '' };
                }
            }, type === 'success' ? 2200 : 3200);
        },
    },
};
</script>

<style scoped>
.field {
    width: 100%;
    border-radius: 0.75rem;
    border: 1px solid rgb(203 213 225);
    background: white;
    padding: 0.65rem 0.8rem;
    font-size: 0.9rem;
    color: rgb(15 23 42);
    transition: border-color 0.2s, box-shadow 0.2s;
}

.field:focus {
    outline: none;
    border-color: rgb(56 189 248);
    box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.15);
}

.avatar-shell {
    position: relative;
    width: fit-content;
}

.avatar-glow {
    position: absolute;
    inset: -8px;
    border-radius: 1.1rem;
    background: radial-gradient(circle at top, rgba(56, 189, 248, 0.24), rgba(148, 163, 184, 0.08));
    z-index: 0;
}

.avatar-shell > :last-child {
    position: relative;
    z-index: 1;
}

.fade-slide-enter-active,
.fade-slide-leave-active {
    transition: opacity 0.22s, transform 0.22s;
}

.fade-slide-enter-from,
.fade-slide-leave-to {
    opacity: 0;
    transform: translateY(-4px);
}
</style>
