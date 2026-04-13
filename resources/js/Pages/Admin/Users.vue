<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

const props = defineProps({
    users: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({
            search: '',
            status: '',
        }),
    },
});

const page = usePage();
const authUser = computed(() => page.props.auth?.user ?? null);
const philippineTimeZone = 'Asia/Manila';

const filterForm = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
});

const showEditModal = ref(false);
const editingUser = ref(null);
const showDeleteConfirm = ref(false);
const userToDelete = ref(null);
const isSubmitting = ref(false);
const editErrors = ref({});

const editForm = reactive({
    name: '',
    email: '',
    is_admin: false,
    admin_role: '',
    is_active: true,
});

const flashMessage = computed(() => page.props.flash?.success || page.props.flash?.error || '');
const flashType = computed(() => (page.props.flash?.error ? 'error' : 'success'));

const summaryCards = computed(() => [
    {
        label: 'Total users',
        value: props.users.length,
        detail: 'All accounts returned by the current filter',
    },
    {
        label: 'Active accounts',
        value: props.users.filter((user) => user.is_active).length,
        detail: 'Users currently allowed to sign in',
    },
    {
        label: 'Admin accounts',
        value: props.users.filter((user) => user.is_admin).length,
        detail: 'Includes super, content, and analytics admins',
    },
    {
        label: 'Students',
        value: props.users.filter((user) => !user.is_admin).length,
        detail: 'Regular learner accounts',
    },
]);

const roleLabel = (user) => {
    if (!user.is_admin) {
        return 'Student';
    }

    const roleMap = {
        super_admin: 'Super Admin',
        content_admin: 'Content Admin',
        analytics_admin: 'Analytics Admin',
    };

    return roleMap[user.admin_role] ?? 'Admin';
};

const canDeleteUser = (user) => user.id !== authUser.value?.id;

const deleteButtonTitle = (user) => {
    if (user.id === authUser.value?.id) {
        return 'You cannot delete your own account';
    }

    return 'Delete user';
};

const formatDateTime = (value) => {
    if (!value) {
        return 'Never';
    }

    return new Date(value).toLocaleString('en-PH', {
        timeZone: philippineTimeZone,
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });
};

const applyFilters = () => {
    router.get('/admin/users', filterForm, {
        preserveState: true,
        replace: true,
        preserveScroll: true,
    });
};

const clearFilters = () => {
    filterForm.search = '';
    filterForm.status = '';
    applyFilters();
};

const openEditModal = (user) => {
    editingUser.value = user;
    editForm.name = user.name;
    editForm.email = user.email;
    editForm.is_admin = user.is_admin;
    editForm.admin_role = user.admin_role || '';
    editForm.is_active = user.is_active;
    editErrors.value = {};
    showEditModal.value = true;
};

const closeEditModal = () => {
    showEditModal.value = false;
    editingUser.value = null;
    editErrors.value = {};
    isSubmitting.value = false;
};

const updateUser = () => {
    if (!editingUser.value) return;

    isSubmitting.value = true;
    editErrors.value = {};

    router.put(`/admin/users/${editingUser.value.id}`, editForm, {
        preserveScroll: true,
        onSuccess: () => {
            closeEditModal();
            isSubmitting.value = false;
        },
        onError: (errors) => {
            editErrors.value = errors;
            isSubmitting.value = false;
        },
    });
};

const openDeleteConfirm = (user) => {
    if (user.id === authUser.value?.id) {
        alert('You cannot delete your own account.');
        return;
    }

    userToDelete.value = user;
    showDeleteConfirm.value = true;
};

const closeDeleteConfirm = () => {
    showDeleteConfirm.value = false;
    userToDelete.value = null;
};

const deleteUser = () => {
    if (!userToDelete.value) return;

    router.delete(`/admin/users/${userToDelete.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            closeDeleteConfirm();
        },
    });
};
</script>

<template>
    <Head title="Admin Users" />

    <AuthenticatedLayout :full-width="true">
        <div
            class="min-h-screen"
            style="
                background:
                    radial-gradient(circle at top left, rgba(15, 59, 93, 0.16), transparent 30%),
                    radial-gradient(circle at top right, rgba(15, 118, 110, 0.14), transparent 28%),
                    linear-gradient(180deg, #f5f9fc 0%, #eef5f7 45%, #f9fbfc 100%);
            "
        >
            <section
                class="overflow-hidden border-b"
                style="background: linear-gradient(135deg, #0f2742 0%, #123b5d 50%, #0f766e 100%); border-color: rgba(255, 255, 255, 0.08);"
            >
                <div class="px-6 py-8 md:px-8 lg:px-12 xl:px-16">
                    <h1 class="text-3xl font-bold text-white md:text-4xl">Users</h1>

                    <form class="mt-6 flex flex-wrap items-end gap-4" @submit.prevent="applyFilters">
                        <div class="flex-1 min-w-[200px]">
                            <label class="mb-2 block text-sm font-medium text-white">Search</label>
                            <input
                                v-model="filterForm.search"
                                type="text"
                                placeholder="Search by name or email"
                                class="w-full rounded-xl border px-4 py-2.5 text-sm text-slate-800"
                                style="border-color: rgba(255, 255, 255, 0.18); background-color: rgba(255, 255, 255, 0.95);"
                            >
                        </div>

                        <div class="w-48">
                            <label class="mb-2 block text-sm font-medium text-white">Status</label>
                            <select
                                v-model="filterForm.status"
                                class="w-full rounded-xl border px-4 py-2.5 text-sm text-slate-800"
                                style="border-color: rgba(255, 255, 255, 0.18); background-color: rgba(255, 255, 255, 0.95);"
                            >
                                <option value="">All statuses</option>
                                <option value="active">Active only</option>
                                <option value="inactive">Inactive only</option>
                            </select>
                        </div>

                        <div class="flex gap-3">
                            <button
                                type="submit"
                                class="rounded-xl px-5 py-2.5 text-sm font-semibold text-white transition"
                                style="background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);"
                            >
                                Apply filters
                            </button>
                            <button
                                type="button"
                                class="rounded-xl border px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-white/10"
                                style="border-color: rgba(255, 255, 255, 0.2);"
                                @click="clearFilters"
                            >
                                Clear
                            </button>
                        </div>
                    </form>
                </div>
            </section>

            <div class="px-6 py-8 md:px-8 lg:px-12 xl:px-16">
                <div
                    v-if="flashMessage"
                    class="mb-6 rounded-2xl border px-5 py-4 text-sm font-medium"
                    :class="flashType === 'error' ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700'"
                >
                    {{ flashMessage }}
                </div>

                <section class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                    <article
                        v-for="card in summaryCards"
                        :key="card.label"
                        class="rounded-3xl border p-6 shadow-sm"
                        style="border-color: #d8e5ed; background: linear-gradient(180deg, #ffffff 0%, #f8fbfd 100%);"
                    >
                        <p class="text-sm font-medium text-slate-500">{{ card.label }}</p>
                        <p class="mt-3 text-3xl font-bold text-slate-800">{{ card.value }}</p>
                        <p class="mt-3 text-sm leading-6 text-slate-500">{{ card.detail }}</p>
                    </article>
                </section>

                <section class="mt-8 rounded-3xl border bg-white p-6 shadow-sm" style="border-color: #d9e6ee;">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-slate-400">User list</p>
                            <h2 class="mt-2 text-2xl font-bold text-slate-800">Accounts</h2>
                        </div>
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                            {{ users.length }} results
                        </span>
                    </div>

                    <div v-if="users.length === 0" class="mt-8 rounded-2xl border border-dashed border-slate-200 px-6 py-12 text-center text-sm text-slate-500">
                        No users matched your filters.
                    </div>

                    <div v-else class="mt-6 overflow-x-auto">
                        <table class="min-w-full">
                            <thead style="background-color: #f8fbfd;">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Name</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Email</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Role</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Created</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y" style="border-color: #e7eef3;">
                                <tr
                                    v-for="user in users"
                                    :key="user.id"
                                    class="transition hover:bg-slate-50"
                                >
                                    <td class="px-4 py-4 text-sm font-semibold text-slate-800">{{ user.name }}</td>
                                    <td class="px-4 py-4 text-sm text-slate-600">{{ user.email }}</td>
                                    <td class="px-4 py-4 text-sm text-slate-600">{{ roleLabel(user) }}</td>
                                    <td class="px-4 py-4 text-sm">
                                        <span
                                            class="rounded-full px-3 py-1 text-xs font-semibold"
                                            :class="user.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'"
                                        >
                                            {{ user.is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-slate-500">{{ formatDateTime(user.created_at) }}</td>
                                    <td class="px-4 py-4 text-sm">
                                        <div class="flex gap-2">
                                            <button
                                                type="button"
                                                class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 transition"
                                                title="Edit user"
                                                @click="openEditModal(user)"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                            </button>
                                            <button
                                                type="button"
                                                class="rounded-lg p-2 transition"
                                                :class="canDeleteUser(user) ? 'text-rose-500 hover:bg-rose-50' : 'cursor-not-allowed text-slate-300'"
                                                :title="deleteButtonTitle(user)"
                                                :disabled="!canDeleteUser(user)"
                                                @click="openDeleteConfirm(user)"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>

        <!-- Edit User Modal -->
        <div v-if="showEditModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
            <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-bold text-slate-800">Edit User</h2>
                    <button @click="closeEditModal" class="rounded-full p-2 hover:bg-gray-100">
                        <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <form @submit.prevent="updateUser" class="space-y-4">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">Name</label>
                        <input
                            v-model="editForm.name"
                            type="text"
                            required
                            class="w-full rounded-xl border px-4 py-2.5 text-sm"
                            :class="editErrors.name ? 'border-rose-300' : ''"
                        />
                        <p v-if="editErrors.name" class="mt-1 text-xs text-rose-500">{{ editErrors.name }}</p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">Email</label>
                        <input
                            v-model="editForm.email"
                            type="email"
                            required
                            class="w-full rounded-xl border px-4 py-2.5 text-sm"
                            :class="editErrors.email ? 'border-rose-300' : ''"
                        />
                        <p v-if="editErrors.email" class="mt-1 text-xs text-rose-500">{{ editErrors.email }}</p>
                    </div>

                    <div v-if="editForm.is_admin">
                        <label class="mb-2 block text-sm font-medium text-slate-700">Admin Role</label>
                        <select
                            v-model="editForm.admin_role"
                            class="w-full rounded-xl border px-4 py-2.5 text-sm"
                            :class="editErrors.admin_role ? 'border-rose-300' : ''"
                        >
                            <option value="super_admin">Super Admin</option>
                            <option value="content_admin">Content Admin</option>
                            <option value="analytics_admin">Analytics Admin</option>
                        </select>
                        <p v-if="editErrors.admin_role" class="mt-1 text-xs text-rose-500">{{ editErrors.admin_role }}</p>
                    </div>

                    <div>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input
                                type="checkbox"
                                v-model="editForm.is_active"
                                class="rounded border-slate-300"
                            />
                            <span class="text-sm font-medium text-slate-700">Active account</span>
                        </label>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="closeEditModal" class="rounded-xl border px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="isSubmitting"
                            class="rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50"
                        >
                            {{ isSubmitting ? 'Saving...' : 'Save Changes' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <div v-if="showDeleteConfirm" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
            <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-bold text-slate-800">Delete User</h2>
                    <button @click="closeDeleteConfirm" class="rounded-full p-2 hover:bg-gray-100">
                        <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="mb-6">
                    <p class="text-slate-700">
                        Are you sure you want to delete <span class="font-semibold">{{ userToDelete?.name }}</span>?
                    </p>
                    <p class="mt-2 text-sm text-rose-600">
                        This action cannot be undone.
                    </p>
                </div>

                <div class="flex justify-end gap-3">
                    <button type="button" @click="closeDeleteConfirm" class="rounded-xl border px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        Cancel
                    </button>
                    <button type="button" @click="deleteUser" class="rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-rose-700">
                        Delete User
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
 
