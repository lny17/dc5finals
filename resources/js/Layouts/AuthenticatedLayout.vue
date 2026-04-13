<script setup>
import { Link, usePage, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    fullWidth: {
        type: Boolean,
        default: false,
    },
});

const user = usePage().props.auth.user;
const mobileMenuOpen = ref(false);
const dropdownOpen = ref(false);
const dashboardHref = computed(() => (user?.is_admin ? '/admin' : '/dashboard'));
const quizzesHref = computed(() => (user?.is_admin ? '/admin/quizzes' : '/quizzes'));
const examinationsHref = computed(() => (user?.is_admin ? '/admin/examinations' : '/examinations'));
const analyticsHref = computed(() => (user?.is_admin ? '/admin/analytics' : '/analytics'));
const usersHref = computed(() => (user?.is_admin ? '/admin/users' : null));

const contentWrapperClass = computed(() =>
    props.fullWidth
        ? 'w-screen max-w-none -mx-4 border-0 rounded-none backdrop-blur-none md:-mx-6 lg:-mx-8'
        : 'mx-auto max-w-7xl rounded-[28px] border backdrop-blur-xl',
);

const contentWrapperStyle = computed(() =>
    props.fullWidth
        ? 'background: transparent; border-color: transparent; box-shadow: none;'
        : `
            background: rgba(255, 255, 255, 0.42);
            border-color: rgba(172, 200, 162, 0.3);
            box-shadow: 0 20px 60px rgba(26, 37, 23, 0.08);
        `,
);

const logout = () => {
    router.post('/logout');
};

const toggleDropdown = () => {
    dropdownOpen.value = !dropdownOpen.value;
};
</script>

<template>
    <div
        class="min-h-screen"
        style="
            background:
                radial-gradient(circle at top left, rgba(21, 101, 192, 0.12), transparent 35%),
                radial-gradient(circle at top right, rgba(13, 71, 161, 0.08), transparent 30%),
                linear-gradient(135deg, #f8fafc 0%, #eef4f7 100%);
        "
    >
        <!-- Navigation -->
        <nav
            class="sticky top-0 z-50 border-b shadow-lg backdrop-blur-xl"
            style="
                background: linear-gradient(135deg, rgba(10, 25, 47, 0.82), rgba(12, 74, 110, 0.78));
                border-color: rgba(245, 200, 66, 0.18);
                box-shadow: 0 12px 30px rgba(10, 25, 47, 0.25);
            "
        >
            <div class="container mx-auto px-4 max-w-7xl">
                <div class="flex justify-between items-center py-4">
                    <!-- Logo -->
                        <Link
                            :href="dashboardHref"
                            class="text-xl md:text-2xl font-bold transition-opacity hover:opacity-80"
                            style="color: #F5C842; text-shadow: 0 4px 18px rgba(245, 200, 66, 0.28);"
                        >
                            QuizMaster
                        </Link>

                    <!-- Desktop Menu -->
                    <div class="hidden md:flex items-center space-x-1 lg:space-x-2">
                        <Link :href="dashboardHref" class="px-3 py-2 rounded-lg text-sm font-medium transition-colors hover:opacity-80" style="color: #D9F3F0;">
                            Dashboard
                        </Link>
                        <Link :href="quizzesHref" class="px-3 py-2 rounded-lg text-sm font-medium transition-colors hover:opacity-80" style="color: #D9F3F0;">
                            Quizzes
                        </Link>
                        <Link :href="examinationsHref" class="px-3 py-2 rounded-lg text-sm font-medium transition-colors hover:opacity-80" style="color: #D9F3F0;">
                            Examinations
                        </Link>
                        <Link :href="analyticsHref" class="px-3 py-2 rounded-lg text-sm font-medium transition-colors hover:opacity-80" style="color: #D9F3F0;">
                            Analytics
                        </Link>
                        <Link v-if="user?.is_admin" :href="usersHref" class="px-3 py-2 rounded-lg text-sm font-medium transition-colors hover:opacity-80" style="color: #D9F3F0;">
                            Users
                        </Link>

                        <!-- User Dropdown -->
                        <div class="relative ml-2">
                            <button
                                @click="toggleDropdown"
                                class="flex items-center space-x-2 px-3 py-2 rounded-lg transition-colors hover:opacity-80"
                                style="color: #D9F3F0;"
                            >
                                <span class="text-sm font-medium">{{ user.name }}</span>
                                <svg class="w-4 h-4 transition-transform" :class="{ 'rotate-180': dropdownOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>
                            <div
                                v-show="dropdownOpen"
                                class="absolute right-0 z-50 mt-2 w-48 rounded-2xl border py-2 shadow-xl backdrop-blur-xl"
                                style="
                                    background: rgba(255, 255, 255, 0.72);
                                    border-color: rgba(172, 200, 162, 0.35);
                                    box-shadow: 0 18px 40px rgba(26, 37, 23, 0.16);
                                "
                            >
                                <Link
                                    href="/profile"
                                    class="mx-2 block rounded-xl px-4 py-2 text-sm transition-all duration-200"
                                    style="color: #1A2517;"
                                    @click="dropdownOpen = false"
                                    @mouseenter="(e) => e.target.style.backgroundColor = 'rgba(172, 200, 162, 0.18)'"
                                    @mouseleave="(e) => e.target.style.backgroundColor = 'transparent'"
                                >
                                    Profile Settings
                                </Link>
                                <hr class="my-1 border-0 border-t" style="border-color: rgba(26, 37, 23, 0.08);">
                                <button
                                    @click="logout"
                                    class="mx-2 block w-auto rounded-xl px-4 py-2 text-left text-sm transition-all duration-200"
                                    style="color: #1A2517;"
                                    @mouseenter="(e) => e.target.style.backgroundColor = 'rgba(172, 200, 162, 0.18)'"
                                    @mouseleave="(e) => e.target.style.backgroundColor = 'transparent'"
                                >
                                    Sign Out
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Mobile Menu Button -->
                    <button @click="mobileMenuOpen = !mobileMenuOpen" class="md:hidden focus:outline-none transition-opacity hover:opacity-80" style="color: #F5C842;">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>
                </div>

                <!-- Mobile Menu -->
                <div
                    v-show="mobileMenuOpen"
                    class="mt-2 space-y-1 border-t py-4 md:hidden"
                    style="border-color: rgba(245, 200, 66, 0.14);"
                >
                    <Link
                        :href="dashboardHref"
                        class="block px-3 py-2 rounded-lg text-sm transition-colors hover:opacity-80"
                        style="color: #D9F3F0;"
                        @click="mobileMenuOpen = false"
                    >
                        Dashboard
                    </Link>
                    <Link
                        :href="quizzesHref"
                        class="block px-3 py-2 rounded-lg text-sm transition-colors hover:opacity-80"
                        style="color: #D9F3F0;"
                        @click="mobileMenuOpen = false"
                    >
                        Quizzes
                    </Link>
                    <Link
                        :href="examinationsHref"
                        class="block px-3 py-2 rounded-lg text-sm transition-colors hover:opacity-80"
                        style="color: #D9F3F0;"
                        @click="mobileMenuOpen = false"
                    >
                        Examinations
                    </Link>
                    <Link
                        :href="analyticsHref"
                        class="block px-3 py-2 rounded-lg text-sm transition-colors hover:opacity-80"
                        style="color: #D9F3F0;"
                        @click="mobileMenuOpen = false"
                    >
                        Analytics
                    </Link>
                    <Link
                        v-if="user?.is_admin"
                        :href="usersHref"
                        class="block px-3 py-2 rounded-lg text-sm transition-colors hover:opacity-80"
                        style="color: #D9F3F0;"
                        @click="mobileMenuOpen = false"
                    >
                        Users
                    </Link>
                    <Link
                        href="/profile"
                        class="block px-3 py-2 rounded-lg text-sm transition-colors hover:opacity-80"
                        style="color: #D9F3F0;"
                        @click="mobileMenuOpen = false"
                    >
                        Profile Settings
                    </Link>
                    <button
                        @click="logout"
                        class="block w-full text-left px-3 py-2 rounded-lg text-sm transition-colors hover:opacity-80"
                        style="color: #D9F3F0;"
                    >
                        Sign Out
                    </button>
                </div>
            </div>
        </nav>

        <!-- Main Content -->
        <main class="px-4 py-0 md:px-6 lg:px-8">
            <div
                :class="contentWrapperClass"
                :style="contentWrapperStyle"
            >
                <slot />
            </div>
        </main>
    </div>
</template>
