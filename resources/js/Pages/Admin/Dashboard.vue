<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    stats: {
        type: Object,
        required: true,
    },
    pendingItems: {
        type: Object,
        required: true,
    },
    recentQuizzes: {
        type: Array,
        default: () => [],
    },
    recentExaminations: {
        type: Array,
        default: () => [],
    },
    recentActivity: {
        type: Array,
        default: () => [],
    },
    settings: {
        type: Object,
        default: () => ({
            allowQuizReopen: true,
            allowExamReopen: true,
        }),
    },
});

const page = usePage();
const philippineTimeZone = 'Asia/Manila';

const overviewCards = computed(() => [
    {
        label: 'Total quizzes taken',
        value: props.stats.totalQuizAttempts ?? 0,
        detail: `${props.stats.totalExamAttempts ?? 0} examination attempts recorded`,
    },
    {
        label: 'Active users',
        value: props.stats.activeUsers ?? 0,
        detail: 'Currently enabled student and admin accounts',
    },
    {
        label: 'Average score',
        value: `${props.stats.averageScore ?? 0}%`,
        detail: `${props.stats.averageQuizScore ?? 0}% quizzes / ${props.stats.averageExamScore ?? 0}% examinations`,
    },
    {
        label: 'Pending actions',
        value: props.stats.pendingActionsCount ?? 0,
        detail: 'Items that need admin attention',
    },
]);

const pendingActionRows = computed(() => [
    { label: 'Inactive quizzes', value: props.pendingItems.inactive_quizzes ?? 0 },
    { label: 'Inactive examinations', value: props.pendingItems.inactive_examinations ?? 0 },
    { label: 'Users needing review', value: props.pendingItems.users_needing_review ?? 0 },
]);

const flashMessage = computed(() => page.props.flash?.success || page.props.flash?.error || '');
const flashType = computed(() => (page.props.flash?.error ? 'error' : 'success'));

const formatDate = (value) => {
    if (!value) {
        return 'N/A';
    }

    return new Date(value).toLocaleDateString('en-US', {
        timeZone: philippineTimeZone,
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
};
</script>

<template>
    <Head title="Admin Panel" />

    <AuthenticatedLayout :full-width="true">
        <div
            class="min-h-screen"
            style="
                background:
                    radial-gradient(circle at top left, rgba(15, 59, 93, 0.16), transparent 30%),
                    radial-gradient(circle at top right, rgba(15, 118, 110, 0.16), transparent 28%),
                    linear-gradient(180deg, #f5f9fc 0%, #eef5f7 45%, #f9fbfc 100%);
            "
        >
            <section
                class="overflow-hidden border-b"
                style="background: linear-gradient(135deg, #0f2742 0%, #123b5d 50%, #0f766e 100%); border-color: rgba(255, 255, 255, 0.08);"
            >
                <div class="px-6 py-12 md:px-8 lg:px-12 xl:px-16">
                    <div>
                        <p
                            class="inline-flex rounded-full border px-4 py-1.5 text-xs font-semibold uppercase tracking-[0.24em] text-cyan-100"
                            style="border-color: rgba(255, 255, 255, 0.18); background-color: rgba(255, 255, 255, 0.08);"
                        >
                            Admin panel
                        </p>
                        <h1 class="mt-5 max-w-4xl text-3xl font-bold text-white md:text-4xl lg:text-5xl">
                            Dashboard overview for monitoring quizzes and examinations
                        </h1>
                        <p class="mt-4 max-w-3xl text-sm leading-7 text-slate-200 md:text-base">
                            Track system health, review recent assessment activity, and manage quizzes and examinations.
                        </p>

                        <div class="mt-8 flex flex-wrap gap-3">
                            <Link
                                href="/admin/quizzes"
                                class="rounded-full px-5 py-3 text-sm font-semibold text-white transition hover:opacity-95"
                                style="background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%); box-shadow: 0 12px 30px rgba(245, 158, 11, 0.26);"
                            >
                                Manage quizzes
                            </Link>
                            <Link
                                href="/admin/examinations"
                                class="rounded-full px-5 py-3 text-sm font-semibold text-white transition hover:opacity-95"
                                style="background: linear-gradient(135deg, #0f766e 0%, #0e7490 100%); box-shadow: 0 12px 30px rgba(15, 118, 110, 0.26);"
                            >
                                Manage examinations
                            </Link>
                            <Link
                                href="/admin/users"
                                class="rounded-full border px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/10"
                                style="border-color: rgba(255, 255, 255, 0.2);"
                            >
                                Review users
                            </Link>
                        </div>
                    </div>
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
                        v-for="card in overviewCards"
                        :key="card.label"
                        class="rounded-3xl border p-6 shadow-sm"
                        style="border-color: #d8e5ed; background: linear-gradient(180deg, #ffffff 0%, #f8fbfd 100%);"
                    >
                        <p class="text-sm font-medium text-slate-500">{{ card.label }}</p>
                        <p class="mt-3 text-3xl font-bold text-slate-800">{{ card.value }}</p>
                        <p class="mt-3 text-sm leading-6 text-slate-500">{{ card.detail }}</p>
                    </article>
                </section>

                <section class="mt-8 grid gap-6 lg:grid-cols-[0.8fr_1.2fr]">
                    <!-- Pending Actions Card -->
                    <div class="rounded-3xl border bg-white p-6 shadow-sm" style="border-color: #d9e6ee;">
                        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-slate-400">Pending actions</p>
                        <h2 class="mt-2 text-2xl font-bold text-slate-800">Needs attention</h2>

                        <div class="mt-5 space-y-3">
                            <div
                                v-for="item in pendingActionRows"
                                :key="item.label"
                                class="flex items-center justify-between rounded-2xl bg-slate-50 px-4 py-4"
                            >
                                <span class="text-sm text-slate-600">{{ item.label }}</span>
                                <span class="rounded-full bg-slate-900 px-3 py-1 text-xs font-semibold text-white">
                                    {{ item.value }}
                                </span>
                            </div>
                        </div>

                        <!-- Quick navigation links -->
                        <div class="mt-6 space-y-3">
                            <Link
                                href="/admin/analytics"
                                class="block rounded-2xl px-4 py-3 text-sm font-semibold text-white transition hover:opacity-95"
                                style="background: linear-gradient(135deg, #0f766e 0%, #0e7490 100%);"
                            >
                                View analytics
                            </Link>
                            <Link
                                href="/admin/settings"
                                class="block rounded-2xl border px-4 py-3 text-sm font-semibold transition hover:bg-slate-50"
                                style="border-color: #cadbe5; color: #123b5d;"
                            >
                                Open settings
                            </Link>
                        </div>
                    </div>

                    <div class="rounded-3xl border bg-white p-6 shadow-sm" style="border-color: #d9e6ee;">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <p class="text-sm font-semibold uppercase tracking-[0.24em] text-slate-400">Live feed</p>
                                <h2 class="mt-2 text-2xl font-bold text-slate-800">Recent activity</h2>
                            </div>
                            <Link href="/admin/analytics" class="text-sm font-semibold" style="color: #0f766e;">
                                View reports
                            </Link>
                        </div>

                        <div v-if="recentActivity.length === 0" class="mt-8 rounded-2xl border border-dashed border-slate-200 px-6 py-12 text-center text-sm text-slate-500">
                            No recent quiz or examination activity yet.
                        </div>

                        <div v-else class="mt-6 overflow-x-auto">
                            <table class="min-w-full">
                                <thead style="background-color: #f8fbfd;">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Type</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Student</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Title</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Score</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Completed</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y" style="border-color: #e7eef3;">
                                    <tr
                                        v-for="activity in recentActivity"
                                        :key="`${activity.type}-${activity.id}`"
                                        class="transition hover:bg-slate-50"
                                    >
                                        <td class="px-4 py-4 text-sm font-medium text-slate-800">{{ activity.type }}</td>
                                        <td class="px-4 py-4 text-sm text-slate-600">{{ activity.user || 'Unknown user' }}</td>
                                        <td class="px-4 py-4 text-sm text-slate-600">{{ activity.title || 'Untitled assessment' }}</td>
                                        <td class="px-4 py-4 text-sm text-slate-600">{{ activity.score ?? '-' }}</td>
                                        <td class="px-4 py-4 text-sm text-slate-600">{{ activity.status }}</td>
                                        <td class="px-4 py-4 text-sm text-slate-600">{{ formatDate(activity.completed_at) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <!-- Recent Quizzes and Examinations -->
                <section class="mt-8 grid gap-6 xl:grid-cols-2">
                    <!-- Recent Quizzes -->
                    <div class="rounded-3xl border bg-white p-6 shadow-sm" style="border-color: #d9e6ee;">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <p class="text-sm font-semibold uppercase tracking-[0.24em] text-slate-400">Quizzes</p>
                                <h2 class="mt-2 text-2xl font-bold text-slate-800">Recent quizzes</h2>
                            </div>
                            <Link href="/admin/quizzes" class="text-sm font-semibold" style="color: #0f766e;">
                                View all quizzes →
                            </Link>
                        </div>

                        <div v-if="recentQuizzes.length === 0" class="mt-6 rounded-2xl border border-dashed border-slate-200 px-6 py-12 text-center text-sm text-slate-500">
                            No quizzes created yet.
                        </div>

                        <div v-else class="mt-6 space-y-3">
                            <article
                                v-for="quiz in recentQuizzes"
                                :key="quiz.id"
                                class="rounded-2xl border p-4 transition hover:shadow-sm"
                                style="border-color: #e2ebf1; background: linear-gradient(180deg, #ffffff 0%, #f9fcff 100%);"
                            >
                                <div class="flex items-start justify-between gap-4">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2 mb-1">
                                            <h3 class="text-base font-bold text-slate-800">{{ quiz.title }}</h3>
                                            <span
                                                class="text-xs px-2 py-0.5 rounded-full"
                                                :class="quiz.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                                            >
                                                {{ quiz.is_active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </div>
                                        <p class="text-sm text-slate-500 line-clamp-1">{{ quiz.description || 'No description' }}</p>
                                        <div class="flex flex-wrap gap-3 mt-2 text-xs text-slate-500">
                                            <span>{{ quiz.total_questions }} questions</span>
                                            <span>•</span>
                                            <span>{{ quiz.duration_minutes }} mins</span>
                                            <span>•</span>
                                            <span>Passing: {{ quiz.passing_score }}</span>
                                            <span>•</span>
                                            <span>{{ quiz.attempts_count || 0 }} attempts</span>
                                        </div>
                                    </div>
                                    <Link
                                        :href="`/admin/quizzes`"
                                        class="text-xs font-medium px-3 py-1.5 rounded-xl border hover:bg-slate-50 transition"
                                        style="border-color: #cadbe5; color: #123b5d;"
                                    >
                                        Manage
                                    </Link>
                                </div>
                            </article>
                        </div>
                    </div>

                    <!-- Recent Examinations -->
                    <div class="rounded-3xl border bg-white p-6 shadow-sm" style="border-color: #d9e6ee;">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <p class="text-sm font-semibold uppercase tracking-[0.24em] text-slate-400">Examinations</p>
                                <h2 class="mt-2 text-2xl font-bold text-slate-800">Recent examinations</h2>
                            </div>
                            <Link href="/admin/examinations" class="text-sm font-semibold" style="color: #0f766e;">
                                View all examinations →
                            </Link>
                        </div>

                        <div v-if="recentExaminations.length === 0" class="mt-6 rounded-2xl border border-dashed border-slate-200 px-6 py-12 text-center text-sm text-slate-500">
                            No examinations created yet.
                        </div>

                        <div v-else class="mt-6 space-y-3">
                            <article
                                v-for="examination in recentExaminations"
                                :key="examination.id"
                                class="rounded-2xl border p-4 transition hover:shadow-sm"
                                style="border-color: #e2ebf1; background: linear-gradient(180deg, #ffffff 0%, #f9fcff 100%);"
                            >
                                <div class="flex items-start justify-between gap-4">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2 mb-1">
                                            <h3 class="text-base font-bold text-slate-800">{{ examination.title }}</h3>
                                            <span
                                                class="text-xs px-2 py-0.5 rounded-full"
                                                :class="examination.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                                            >
                                                {{ examination.is_active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </div>
                                        <p class="text-sm text-slate-500 line-clamp-1">{{ examination.description || 'No description' }}</p>
                                        <div class="flex flex-wrap gap-3 mt-2 text-xs text-slate-500">
                                            <span>{{ examination.total_questions }} questions</span>
                                            <span>•</span>
                                            <span>{{ examination.duration_minutes }} mins</span>
                                            <span>•</span>
                                            <span>Passing: {{ examination.passing_score }}</span>
                                            <span>•</span>
                                            <span>{{ examination.attempts_count || 0 }} attempts</span>
                                        </div>
                                    </div>
                                    <Link
                                        :href="`/admin/examinations`"
                                        class="text-xs font-medium px-3 py-1.5 rounded-xl border hover:bg-slate-50 transition"
                                        style="border-color: #cadbe5; color: #123b5d;"
                                    >
                                        Manage
                                    </Link>
                                </div>
                            </article>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.line-clamp-1 {
    display: -webkit-box;
    -webkit-line-clamp: 1;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
