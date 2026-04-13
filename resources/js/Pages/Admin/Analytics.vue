<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    leaderboard: {
        type: Array,
        default: () => [],
    },
    metrics: {
        type: Object,
        default: () => ({
            quizAverageScore: 0,
            examAverageScore: 0,
            quizCompletionRate: 0,
            examCompletionRate: 0,
        }),
    },
    recentQuizAttempts: {
        type: Array,
        default: () => [],
    },
    recentExamAttempts: {
        type: Array,
        default: () => [],
    },
    examAttemptHistory: {
        type: Array,
        default: () => [],
    },
});

const philippineTimeZone = 'Asia/Manila';

const metricCards = computed(() => [
    {
        label: 'Avg Quiz Score',
        value: `${props.metrics.quizAverageScore ?? 0}%`,
    },
    {
        label: 'Avg Exam Score',
        value: `${props.metrics.examAverageScore ?? 0}%`,
    },
    {
        label: 'Quiz Completion',
        value: `${props.metrics.quizCompletionRate ?? 0}%`,
    },
    {
        label: 'Exam Completion',
        value: `${props.metrics.examCompletionRate ?? 0}%`,
    },
]);

const formatDateTime = (value) => {
    if (!value) return 'Not completed';
    return new Date(value).toLocaleString('en-PH', {
        timeZone: philippineTimeZone,
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });
};

const formatAverage = (value) => {
    const numericValue = Number(value ?? 0);
    if (!Number.isFinite(numericValue) || numericValue <= 0) return 'No score yet';
    return `${numericValue.toFixed(1)}% avg`;
};
</script>

<template>
    <Head title="Admin Analytics" />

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
                                Admin Analytics
                            </div>
                            <h1 class="mt-4 text-3xl font-bold leading-tight text-white md:text-4xl lg:text-5xl">
                                Monitor assessment performance
                            </h1>
                            <p class="mt-2 max-w-2xl text-base leading-7 text-slate-200">
                                Review quiz and examination averages and inspect recent attempts.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-4">
                            <div
                                class="flex items-center gap-6 rounded-full border px-6 py-3 backdrop-blur-sm"
                                style="border-color: rgba(255,255,255,0.20); background-color: rgba(255,255,255,0.10);"
                            >
                                <div class="text-center">
                                    <p class="text-2xl font-bold text-white">{{ leaderboard.length }}</p>
                                    <p class="text-xs text-cyan-100">Learners</p>
                                </div>
                                <div class="h-8 w-px bg-white/20"></div>
                                <div class="text-center">
                                    <p class="text-2xl font-bold text-white">{{ metrics.quizAverageScore ?? 0 }}%</p>
                                    <p class="text-xs text-cyan-100">Quiz Avg</p>
                                </div>
                                <div class="h-8 w-px bg-white/20"></div>
                                <div class="text-center">
                                    <p class="text-2xl font-bold text-white">{{ metrics.examAverageScore ?? 0 }}%</p>
                                    <p class="text-xs text-cyan-100">Exam Avg</p>
                                </div>
                            </div>


                        </div>
                    </div>
                </div>
            </section>

            <!-- Main Content -->
            <div class="w-full px-6 py-8 md:px-8 lg:px-12 xl:px-16">
                <!-- Metric Cards Row -->
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 mb-6">
                    <div
                        v-for="card in metricCards"
                        :key="card.label"
                        class="rounded-xl border border-slate-200 bg-white p-4 text-center"
                    >
                        <p class="text-xs text-slate-500">{{ card.label }}</p>
                        <p class="mt-1 text-xl font-bold" style="color: #0f766e;">{{ card.value }}</p>
                    </div>
                </div>

                <!-- Top Learners & Recent Quiz Activity -->
                <div class="grid gap-6 lg:grid-cols-2 mb-6">
                    <!-- Top Learners -->
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <h2 class="text-lg font-bold text-slate-800">Top Learners</h2>
                            <span class="text-xs text-slate-500">{{ leaderboard.length }} users</span>
                        </div>

                        <div v-if="leaderboard.length === 0" class="rounded-xl border border-dashed border-slate-200 bg-white p-8 text-center">
                            <p class="text-sm text-slate-500">No learner data available yet.</p>
                        </div>

                        <div v-else class="space-y-2">
                            <div
                                v-for="(entry, index) in leaderboard.slice(0, 5)"
                                :key="entry.id"
                                class="flex items-center justify-between rounded-xl border border-slate-200 bg-white p-4"
                            >
                                <div class="flex items-center gap-3">
                                    <span class="flex h-7 w-7 items-center justify-center rounded-full text-xs font-bold text-white" :style="index === 0 ? 'background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%);' : 'background-color: #cbd5e1;'">
                                        {{ index + 1 }}
                                    </span>
                                    <div>
                                        <p class="text-sm font-semibold text-slate-800">{{ entry.name }}</p>
                                        <p class="text-xs text-slate-500">{{ entry.email }}</p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm font-bold" style="color: #0f766e;">{{ formatAverage(entry.quiz_average_percentage) }}</p>
                                    <p class="text-xs text-slate-500">{{ entry.quiz_attempts_count ?? 0 }} attempts</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Quiz Activity -->
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <h2 class="text-lg font-bold text-slate-800">Recent Quiz Activity</h2>
                            <span class="text-xs text-slate-500">{{ recentQuizAttempts.length }} attempts</span>
                        </div>

                        <div v-if="recentQuizAttempts.length === 0" class="rounded-xl border border-dashed border-slate-200 bg-white p-8 text-center">
                            <p class="text-sm text-slate-500">No quiz attempts yet.</p>
                        </div>

                        <div v-else class="space-y-2">
                            <div
                                v-for="attempt in recentQuizAttempts.slice(0, 5)"
                                :key="attempt.id"
                                class="flex items-center justify-between rounded-xl border border-slate-200 bg-white p-4"
                            >
                                <div>
                                    <p class="text-sm font-semibold text-slate-800">{{ attempt.user?.name ?? 'Unknown' }}</p>
                                    <p class="text-xs text-slate-500">{{ attempt.quiz?.title ?? 'Untitled' }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm font-bold" :class="attempt.is_passed ? 'text-emerald-600' : 'text-rose-600'">
                                        {{ attempt.percentage ?? 0 }}%
                                    </p>
                                    <p class="text-xs text-slate-500">{{ formatDateTime(attempt.completed_at) }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Exam Activity & Retake History -->
                <div class="grid gap-6 lg:grid-cols-2">
                    <!-- Recent Exam Activity -->
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <h2 class="text-lg font-bold text-slate-800">Recent Exam Activity</h2>
                            <span class="text-xs text-slate-500">{{ recentExamAttempts.length }} attempts</span>
                        </div>

                        <div v-if="recentExamAttempts.length === 0" class="rounded-xl border border-dashed border-slate-200 bg-white p-8 text-center">
                            <p class="text-sm text-slate-500">No exam attempts yet.</p>
                        </div>

                        <div v-else class="space-y-2">
                            <div
                                v-for="attempt in recentExamAttempts.slice(0, 5)"
                                :key="attempt.id"
                                class="flex items-center justify-between rounded-xl border border-slate-200 bg-white p-4"
                            >
                                <div>
                                    <p class="text-sm font-semibold text-slate-800">{{ attempt.user?.name ?? 'Unknown' }}</p>
                                    <p class="text-xs text-slate-500">{{ attempt.examination?.title ?? 'Untitled' }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm font-bold" :class="attempt.is_passed ? 'text-emerald-600' : 'text-rose-600'">
                                        {{ attempt.percentage ?? 0 }}%
                                    </p>
                                    <p class="text-xs text-slate-500">{{ formatDateTime(attempt.completed_at) }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Retake History -->
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <h2 class="text-lg font-bold text-slate-800">Retake History</h2>
                            <span class="text-xs text-slate-500">{{ examAttemptHistory.length }} records</span>
                        </div>

                        <div v-if="examAttemptHistory.length === 0" class="rounded-xl border border-dashed border-slate-200 bg-white p-8 text-center">
                            <p class="text-sm text-slate-500">No retake history yet.</p>
                        </div>

                        <div v-else class="space-y-3">
                            <div
                                v-for="history in examAttemptHistory.slice(0, 3)"
                                :key="`${history.user_id}-${history.examination_id}`"
                                class="rounded-xl border border-slate-200 bg-white p-4"
                            >
                                <div class="flex items-start justify-between mb-2">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-800">{{ history.student_name }}</p>
                                        <p class="text-xs text-slate-500">{{ history.exam_title }}</p>
                                    </div>
                                    <span class="rounded-full bg-sky-100 px-2 py-0.5 text-xs font-semibold text-sky-700">
                                        {{ history.attempt_count }} attempts
                                    </span>
                                </div>
                                <div class="space-y-1">
                                    <div
                                        v-for="(attempt, idx) in history.attempts.slice(0, 2)"
                                        :key="attempt.id"
                                        class="flex items-center justify-between text-xs"
                                    >
                                        <span class="text-slate-500">{{ idx === 0 ? 'Latest' : 'Previous' }}:</span>
                                        <span :class="attempt.is_passed ? 'text-emerald-600' : 'text-rose-600'">
                                            {{ attempt.percentage ?? 0 }}%
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
