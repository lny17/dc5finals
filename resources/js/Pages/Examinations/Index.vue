<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    examinations: Array,
    attempts: Array,
    serverNow: String,
});

const searchQuery = ref('');
const currentTime = ref(props.serverNow ? new Date(props.serverNow).getTime() : Date.now());
let clockInterval = null;
const philippineTimeZone = 'Asia/Manila';

const filteredExaminations = computed(() => {
    if (!searchQuery.value) return props.examinations;
    return props.examinations.filter((exam) =>
        exam.title.toLowerCase().includes(searchQuery.value.toLowerCase())
    );
});

const getExamWindow = (exam) => {
    const start = new Date(exam.start_date).getTime();
    const end = new Date(exam.end_date).getTime();
    const now = currentTime.value;

    return {
        hasStarted: now >= start,
        hasEnded: now > end,
        canStart: exam.is_active && now >= start && now <= end,
        secondsUntilStart: Math.max(0, Math.floor((start - now) / 1000)),
        secondsUntilEnd: Math.max(0, Math.floor((end - now) / 1000)),
    };
};

const formatDateTime = (value) => new Date(value).toLocaleString('en-PH', {
    timeZone: philippineTimeZone,
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
});

const formatCountdown = (seconds) => {
    if (seconds <= 0) return '0m 0s';

    const days = Math.floor(seconds / 86400);
    const hours = Math.floor((seconds % 86400) / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    const remainingSeconds = seconds % 60;

    if (days > 0) return `${days}d ${hours}h ${minutes}m`;
    if (hours > 0) return `${hours}h ${minutes}m ${remainingSeconds}s`;
    return `${minutes}m ${remainingSeconds}s`;
};

const featuredStats = computed(() => {
    const exams = props.examinations || [];
    const attempts = props.attempts || [];

    const activeCount = exams.filter((exam) => exam.is_active).length;
    const passedAttempts = attempts.filter((attempt) => attempt.is_passed).length;

    return {
        totalExams: exams.length,
        activeCount,
        passedAttempts,
    };
});

onMounted(() => {
    clockInterval = window.setInterval(() => {
        currentTime.value = Date.now();
    }, 1000);
});

onUnmounted(() => {
    if (clockInterval) {
        window.clearInterval(clockInterval);
    }
});
</script>

<template>
    <Head title="Examinations" />

    <AuthenticatedLayout :full-width="true">
        <div
            class="min-h-screen w-full"
            style="
                background:
                    radial-gradient(circle at top left, rgba(12, 74, 110, 0.10), transparent 30%),
                    radial-gradient(circle at top right, rgba(14, 116, 144, 0.12), transparent 25%),
                    linear-gradient(180deg, #f4f8fb 0%, #edf4f7 45%, #f8fbfd 100%);
            "
        >
            <!-- Hero Section -->
            <section
                class="relative w-full overflow-hidden border-b border-white/20"
                style="background: linear-gradient(135deg, #0f2742 0%, #123b5d 45%, #0f766e 100%);"
            >
                <div class="absolute inset-0 opacity-20">
                    <div class="absolute -left-16 top-10 h-40 w-40 rounded-full bg-white blur-3xl"></div>
                    <div class="absolute right-0 top-0 h-56 w-56 rounded-full bg-cyan-200 blur-3xl"></div>
                    <div class="absolute bottom-0 left-1/3 h-36 w-36 rounded-full bg-amber-200 blur-3xl"></div>
                </div>

                <div class="relative w-full px-6 py-8 md:px-8 lg:px-12 xl:px-16">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                        <div>
                            <div
                                class="inline-flex items-center gap-2 rounded-full border px-4 py-1.5 text-sm font-medium text-white/90"
                                style="border-color: rgba(255,255,255,0.24); background-color: rgba(255,255,255,0.08);"
                            >
                                <span class="text-amber-300">●</span>
                                Examination Center
                            </div>
                            <h1 class="mt-4 text-3xl font-bold leading-tight text-white md:text-4xl lg:text-5xl">
                                Formal Examinations
                            </h1>
                            <p class="mt-2 max-w-2xl text-base leading-7 text-slate-200">
                                Browse scheduled examinations, check opening and closing windows, and access your assessment records.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-4">
                            <div
                                class="flex items-center gap-6 rounded-full border px-6 py-3 backdrop-blur-sm"
                                style="border-color: rgba(255,255,255,0.20); background-color: rgba(255,255,255,0.10);"
                            >
                                <div class="text-center">
                                    <p class="text-2xl font-bold text-white">{{ featuredStats.totalExams }}</p>
                                    <p class="text-xs text-cyan-100">Total</p>
                                </div>
                                <div class="h-8 w-px bg-white/20"></div>
                                <div class="text-center">
                                    <p class="text-2xl font-bold text-white">{{ featuredStats.activeCount }}</p>
                                    <p class="text-xs text-cyan-100">Active</p>
                                </div>
                                <div class="h-8 w-px bg-white/20"></div>
                                <div class="text-center">
                                    <p class="text-2xl font-bold text-white">{{ featuredStats.passedAttempts }}</p>
                                    <p class="text-xs text-cyan-100">Passed</p>
                                </div>
                            </div>


                        </div>
                    </div>

                    <!-- Search Bar -->
                    <div class="mt-6">
                        <div class="relative w-full max-w-md">
                            <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                            </span>
                            <input
                                v-model="searchQuery"
                                type="text"
                                placeholder="Search examinations..."
                                class="w-full rounded-xl border border-white/30 bg-white/95 py-3 pl-12 pr-4 text-sm text-slate-700 shadow-sm outline-none backdrop-blur-sm transition focus:border-white/50 focus:ring-2 focus:ring-white/30"
                            >
                        </div>
                    </div>
                </div>
            </section>

            <!-- Main Content -->
            <div class="w-full px-6 py-8 md:px-8 lg:px-12 xl:px-16">
                <!-- Results Count -->
                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h2 class="text-2xl font-bold text-slate-800">Available Examinations</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ filteredExaminations.length }} examination{{ filteredExaminations.length === 1 ? '' : 's' }} found
                        </p>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-if="filteredExaminations.length === 0" class="rounded-2xl border border-dashed border-slate-200 bg-white py-16 text-center">
                    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-slate-100">
                        <svg class="h-8 w-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <h3 class="text-lg font-semibold text-slate-800">No examinations found</h3>
                    <p class="mt-2 text-sm text-slate-500">Try adjusting your search or check back later.</p>
                </div>

                <!-- Examination Grid -->
                <div v-else class="grid gap-5 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    <div
                        v-for="exam in filteredExaminations"
                        :key="exam.id"
                        class="group flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-lg"
                    >
                        <!-- Card Header -->
                        <div
                            class="relative overflow-hidden px-5 py-5"
                            style="background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);"
                        >
                            <div class="absolute right-0 top-0 h-24 w-24 rounded-full bg-white/10 blur-2xl"></div>
                            <div class="relative">
                                <div class="mb-3 flex items-center justify-between">
                                    <span
                                        class="rounded-full px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider"
                                        :class="exam.is_active ? 'bg-emerald-500/20 text-emerald-200' : 'bg-slate-500/20 text-slate-300'"
                                    >
                                        {{ exam.is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                    <span class="text-xs text-slate-300">{{ exam.total_questions }} items</span>
                                </div>
                                <h3 class="line-clamp-2 text-lg font-bold leading-tight text-white">
                                    {{ exam.title }}
                                </h3>
                            </div>
                        </div>

                        <!-- Card Body -->
                        <div class="flex flex-1 flex-col p-5">
                            <p class="line-clamp-2 text-sm leading-6 text-slate-600">
                                {{ exam.description || 'Formal examination schedule and instructions.' }}
                            </p>

                            <div class="mt-4 space-y-2.5">
                                <div class="flex items-center gap-3 text-sm">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    </span>
                                    <div>
                                        <p class="text-xs text-slate-500">Duration</p>
                                        <p class="font-medium text-slate-800">{{ exam.duration_minutes }} minutes</p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-3 text-sm">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                    </span>
                                    <div>
                                        <p class="text-xs text-slate-500">Starts</p>
                                        <p class="font-medium text-slate-800">{{ formatDateTime(exam.start_date) }}</p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-3 text-sm">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-rose-50 text-rose-600">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    </span>
                                    <div>
                                        <p class="text-xs text-slate-500">Ends</p>
                                        <p class="font-medium text-slate-800">{{ formatDateTime(exam.end_date) }}</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Status Indicator -->
                            <div class="mt-4 rounded-xl border p-3" :class="{
                                'border-emerald-200 bg-emerald-50': getExamWindow(exam).canStart,
                                'border-amber-200 bg-amber-50': !getExamWindow(exam).hasStarted && exam.is_active && !getExamWindow(exam).hasEnded,
                                'border-rose-200 bg-rose-50': getExamWindow(exam).hasEnded || !exam.is_active
                            }">
                                <template v-if="getExamWindow(exam).hasEnded || !exam.is_active">
                                    <p class="text-center text-sm font-medium text-rose-700">Examination unavailable</p>
                                </template>
                                <template v-else-if="!getExamWindow(exam).hasStarted">
                                    <p class="text-center text-sm font-medium text-amber-700">
                                        Starts in {{ formatCountdown(getExamWindow(exam).secondsUntilStart) }}
                                    </p>
                                </template>
                                <template v-else>
                                    <p class="text-center text-sm font-medium text-emerald-700">
                                        Closes in {{ formatCountdown(getExamWindow(exam).secondsUntilEnd) }}
                                    </p>
                                </template>
                            </div>

                            <!-- Action Button -->
                            <Link
                                :href="`/examinations/${exam.id}`"
                                class="mt-4 inline-flex w-full items-center justify-center rounded-full py-2.5 text-sm font-medium text-white transition-all"
                                :class="getExamWindow(exam).canStart
                                    ? 'hover:opacity-90'
                                    : 'opacity-60 hover:opacity-80'"
                                style="background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);"
                            >
                                {{ getExamWindow(exam).canStart ? 'Start Examination' : (!getExamWindow(exam).hasStarted ? 'View Schedule' : 'View Details') }}
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Previous Attempts Section -->
                <section v-if="attempts && attempts.length > 0" class="mt-10">
                    <div class="mb-5 flex items-center justify-between">
                        <div>
                            <h2 class="text-2xl font-bold text-slate-800">Previous Attempts</h2>
                            <p class="mt-1 text-sm text-slate-500">Your examination records</p>
                        </div>
                        <span class="rounded-full px-4 py-1.5 text-sm font-medium" style="background-color: #eff6ff; color: #123b5d;">
                            {{ attempts.length }} record{{ attempts.length === 1 ? '' : 's' }}
                        </span>
                    </div>

                    <div class="overflow-hidden rounded-2xl border bg-white shadow-sm" style="border-color: #d9e6ee;">
                        <div class="overflow-x-auto">
                            <table class="min-w-full">
                                <thead style="background-color: #f8fbfd;">
                                    <tr class="border-b" style="border-color: #e6eef4;">
                                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Examination</th>
                                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Score</th>
                                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Date</th>
                                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y" style="border-color: #e7eef3;">
                                    <tr
                                        v-for="attempt in attempts"
                                        :key="attempt.id"
                                        class="transition hover:bg-slate-50"
                                    >
                                        <td class="px-6 py-4 text-sm font-semibold text-slate-800">
                                            {{ attempt.examination?.title }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-slate-600">
                                            {{ attempt.score }}/{{ attempt.examination?.total_questions || '?' }}
                                        </td>
                                        <td class="px-6 py-4">
                                            <span
                                                class="inline-flex rounded-full px-3 py-1 text-xs font-semibold"
                                                :class="attempt.is_passed ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'"
                                            >
                                                {{ attempt.is_passed ? 'Passed' : 'Failed' }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-slate-500">
                                            {{ new Date(attempt.completed_at || attempt.created_at).toLocaleDateString('en-PH', { timeZone: philippineTimeZone }) }}
                                        </td>
                                        <td class="px-6 py-4 text-sm">
                                            <Link
                                                :href="`/examination/results/${attempt.id}`"
                                                class="font-semibold hover:underline"
                                                style="color: #0f766e;"
                                            >
                                                View Results →
                                            </Link>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
