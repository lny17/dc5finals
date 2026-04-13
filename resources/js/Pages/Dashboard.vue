<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    recentAttempts: {
        type: Array,
        default: () => [],
    },
    recommendedQuizzes: {
        type: Array,
        default: () => [],
    },
    stats: {
        type: Object,
        default: () => ({
            total_quizzes: 0,
            average_score: 0,
            passing_rate: 0,
            global_rank: null,
            total_points: 0,
            streak_days: 0,
            total_attempts: 0,
        }),
    },
});

const isLoading = computed(() => false);
const recentAttempts = computed(() => props.recentAttempts);
const recommendedQuizzes = computed(() => props.recommendedQuizzes);
const stats = computed(() => props.stats);

const performanceMessage = computed(() => {
    const avg = stats.value.average_score;
    if (avg >= 85) return "Outstanding! You're setting the standard for academic excellence.";
    if (avg >= 70) return 'Strong progress! Keep building your mastery one quiz at a time.';
    if (avg >= 50) return "You're moving forward well—steady practice will sharpen your results.";
    return 'Every achievement begins with one focused step. Start a quiz today.';
});

const learnerLevel = computed(() => {
    const avg = stats.value.average_score;
    if (avg >= 85) return 'Scholar Excellence';
    if (avg >= 70) return 'Honors Progress';
    if (avg >= 50) return 'Emerging Achiever';
    return 'New Learner';
});

const completionRate = computed(() => {
    const total = stats.value.total_attempts || 0;
    if (!total) return 0;
    return Math.min(100, Math.round((stats.value.passing_rate / total) * 100));
});
</script>

<template>
    <Head title="Dashboard" />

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
            <!-- Hero Section - Full Width, No Border Radius -->
            <section
                class="relative w-full overflow-hidden border-b border-white/20"
                style="background: linear-gradient(135deg, #0f2742 0%, #123b5d 45%, #0f766e 100%);"
            >
                <div class="absolute inset-0 opacity-20">
                    <div class="absolute -left-16 top-10 h-40 w-40 rounded-full bg-white blur-3xl"></div>
                    <div class="absolute right-0 top-0 h-56 w-56 rounded-full bg-cyan-200 blur-3xl"></div>
                    <div class="absolute bottom-0 left-1/3 h-36 w-36 rounded-full bg-amber-200 blur-3xl"></div>
                </div>

                <div class="relative w-full px-6 py-12 md:px-8 lg:px-12 xl:px-16">
                    <div class="grid gap-8 lg:grid-cols-[1.5fr_0.9fr] lg:items-center">
                        <div>
                            <div
                                class="mb-4 inline-flex items-center gap-2 rounded-full border px-4 py-1.5 text-sm font-medium text-white/90"
                                style="border-color: rgba(255,255,255,0.25); background-color: rgba(255,255,255,0.08);"
                            >
                                <span class="text-amber-300">●</span>
                                Academic Performance Hub
                            </div>

                            <h1 class="max-w-4xl text-3xl font-bold leading-tight text-white md:text-4xl lg:text-5xl">
                                Elegant student progress tracking designed for a modern school environment
                            </h1>

                            <p class="mt-4 max-w-3xl text-sm leading-7 text-slate-200 md:text-base lg:text-lg">
                                Monitor results, discover recommended quizzes, and keep learners motivated with a calm,
                                professional dashboard built around focus, trust, and educational excellence.
                            </p>

                            <div class="mt-8 flex flex-wrap gap-3">
                                <Link
                                    href="/quizzes"
                                    class="inline-flex items-center gap-2 rounded-full px-5 py-3 text-sm font-semibold text-white transition hover:-translate-y-0.5"
                                    style="background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%); box-shadow: 0 12px 30px rgba(245, 158, 11, 0.28);"
                                >
                                    Explore Quizzes
                                    <span>→</span>
                                </Link>

                                <Link
                                    href="/analytics"
                                    class="inline-flex items-center gap-2 rounded-full border px-5 py-3 text-sm font-semibold text-white/90 transition hover:bg-white/10"
                                    style="border-color: rgba(255,255,255,0.24);"
                                >
                                    View Analytics
                                    <span>↗</span>
                                </Link>
                            </div>
                        </div>

                        <div
                            class="rounded-2xl border p-6 backdrop-blur-xl lg:p-8"
                            style="border-color: rgba(255,255,255,0.16); background-color: rgba(255,255,255,0.10);"
                        >
                            <p class="text-sm uppercase tracking-[0.3em] text-cyan-100">Learner profile</p>
                            <div class="mt-4 flex items-start justify-between gap-4">
                                <div>
                                    <h2 class="text-2xl font-bold text-white lg:text-3xl">{{ learnerLevel }}</h2>
                                    <p class="mt-1 text-sm text-slate-200">A refined overview of the student's current academic standing.</p>
                                </div>
                                <div class="rounded-xl bg-white/10 px-4 py-3 text-right">
                                    <p class="text-xs uppercase tracking-widest text-cyan-100">Rank</p>
                                    <p class="mt-1 text-xl font-bold text-white">#{{ stats.global_rank || '—' }}</p>
                                </div>
                            </div>

                            <div class="mt-6 space-y-4">
                                <div class="rounded-xl bg-white/10 p-4">
                                    <div class="mb-2 flex items-center justify-between text-sm text-slate-100">
                                        <span>Completion quality</span>
                                        <span class="font-semibold">{{ completionRate }}%</span>
                                    </div>
                                    <div class="h-2 rounded-full bg-white/15">
                                        <div
                                            class="h-2 rounded-full"
                                            :style="`width: ${completionRate}%; background: linear-gradient(90deg, #22d3ee 0%, #fbbf24 100%);`"
                                        ></div>
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div class="rounded-xl bg-white/10 p-4">
                                        <p class="text-xs uppercase tracking-wider text-cyan-100">Average</p>
                                        <p class="mt-2 text-2xl font-bold text-white">{{ stats.average_score }}%</p>
                                    </div>
                                    <div class="rounded-xl bg-white/10 p-4">
                                        <p class="text-xs uppercase tracking-wider text-cyan-100">Streak</p>
                                        <p class="mt-2 text-2xl font-bold text-white">{{ stats.streak_days }} days</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Main Content Container with Padding -->
            <div class="w-full px-6 py-8 md:px-8 lg:px-12 xl:px-16">
                <!-- Stats Cards -->
                <section class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <div
                        class="rounded-xl border p-5 shadow-lg"
                        style="border-color: #dbe7ef; background: linear-gradient(180deg, #ffffff 0%, #f8fbfd 100%);"
                    >
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-slate-500">Total Quizzes</p>
                                <p class="mt-2 text-3xl font-bold text-slate-800">{{ stats.total_quizzes }}</p>
                            </div>
                            <div class="rounded-xl px-4 py-3 text-2xl" style="background-color: #e0f2fe;">📘</div>
                        </div>
                    </div>

                    <div
                        class="rounded-xl border p-5 shadow-lg"
                        style="border-color: #dbe7ef; background: linear-gradient(180deg, #ffffff 0%, #f8fbfd 100%);"
                    >
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-slate-500">Average Score</p>
                                <p class="mt-2 text-3xl font-bold text-slate-800">{{ stats.average_score }}/100</p>
                            </div>
                            <div class="rounded-xl px-4 py-3 text-2xl" style="background-color: #fef3c7;">⭐</div>
                        </div>
                    </div>

                    <div
                        class="rounded-xl border p-5 shadow-lg"
                        style="border-color: #dbe7ef; background: linear-gradient(180deg, #ffffff 0%, #f8fbfd 100%);"
                    >
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-slate-500">Quizzes Passed</p>
                                <p class="mt-2 text-3xl font-bold text-slate-800">{{ stats.passing_rate }}</p>
                            </div>
                            <div class="rounded-xl px-4 py-3 text-2xl" style="background-color: #dcfce7;">🏆</div>
                        </div>
                    </div>

                    <div
                        class="rounded-xl border p-5 shadow-lg"
                        style="border-color: #dbe7ef; background: linear-gradient(180deg, #ffffff 0%, #f8fbfd 100%);"
                    >
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-slate-500">Current Streak</p>
                                <p class="mt-2 text-3xl font-bold text-slate-800">{{ stats.streak_days }} days</p>
                            </div>
                            <div class="rounded-xl px-4 py-3 text-2xl" style="background-color: #cffafe;">🔥</div>
                        </div>
                    </div>
                </section>

                <!-- Action Center and Recommended Quizzes -->
                <section class="mt-8 grid gap-6 lg:grid-cols-3">
                    <div class="space-y-6">
                        <div class="rounded-xl border bg-white p-6 shadow-sm" style="border-color: #d9e6ee;">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-semibold uppercase tracking-[0.25em] text-slate-400">Quick access</p>
                                    <h3 class="mt-2 text-xl font-bold text-slate-800">Action Center</h3>
                                </div>
                                <div class="rounded-xl px-3 py-2 text-xl" style="background-color: #ecfeff;">🧭</div>
                            </div>

                            <div class="mt-5 space-y-3">
                                <Link
                                    href="/quizzes"
                                    class="flex items-center justify-between rounded-xl px-4 py-4 text-sm font-semibold text-white transition hover:opacity-95"
                                    style="background: linear-gradient(135deg, #0f766e 0%, #0e7490 100%);"
                                >
                                    <span>Browse All Quizzes</span>
                                    <span>→</span>
                                </Link>

                                <Link
                                    href="/analytics"
                                    class="flex items-center justify-between rounded-xl border px-4 py-4 text-sm font-semibold transition hover:bg-slate-50"
                                    style="border-color: #cbdbe5; color: #123b5d;"
                                >
                                    <span>View Analytics</span>
                                    <span>📊</span>
                                </Link>
                            </div>
                        </div>

                        <div
                            class="rounded-xl border p-6 shadow-sm"
                            style="border-color: #d8e4eb; background: linear-gradient(135deg, #ffffff 0%, #f0f9ff 100%);"
                        >
                            <p class="text-sm font-semibold uppercase tracking-[0.25em] text-slate-400">Student insight</p>
                            <h3 class="mt-2 text-xl font-bold text-slate-800">Performance Message</h3>
                            <p class="mt-4 text-sm leading-7 text-slate-600">{{ performanceMessage }}</p>
                        </div>
                    </div>

                    <div class="rounded-xl border bg-white p-6 shadow-sm lg:col-span-2" style="border-color: #d9e6ee;">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <p class="text-sm font-semibold uppercase tracking-[0.25em] text-slate-400">Recommended learning</p>
                                <h3 class="mt-2 text-xl font-bold text-slate-800">Curated Quizzes</h3>
                            </div>
                            <div class="hidden rounded-xl px-3 py-2 text-xl md:block" style="background-color: #eff6ff;">🎓</div>
                        </div>

                        <div class="mt-5">
                            <div v-if="isLoading" class="space-y-3">
                                <div class="h-20 rounded-xl bg-slate-100 animate-pulse"></div>
                                <div class="h-20 rounded-xl bg-slate-100 animate-pulse"></div>
                                <div class="h-20 rounded-xl bg-slate-100 animate-pulse"></div>
                            </div>

                            <div v-else-if="recommendedQuizzes.length === 0" class="rounded-xl border border-dashed border-slate-200 py-12 text-center text-slate-400">
                                No quizzes available at the moment.
                            </div>

                            <div v-else class="space-y-4">
                                <div
                                    v-for="quiz in recommendedQuizzes"
                                    :key="quiz.id"
                                    class="flex flex-col gap-4 rounded-xl border p-4 transition hover:-translate-y-0.5 md:flex-row md:items-center md:justify-between"
                                    style="border-color: #e2ebf1; background: linear-gradient(180deg, #ffffff 0%, #f9fcff 100%);"
                                >
                                    <div class="flex items-start gap-4">
                                        <div class="rounded-xl px-4 py-3 text-xl" style="background-color: #ecfeff;">📚</div>
                                        <div>
                                            <p class="text-base font-semibold text-slate-800">{{ quiz.title }}</p>
                                            <p class="mt-1 text-sm text-slate-500">
                                                {{ quiz.total_questions || quiz.questions_count || 0 }} questions
                                            </p>
                                        </div>
                                    </div>

                                    <Link
                                        :href="`/quizzes/${quiz.id}`"
                                        class="inline-flex items-center justify-center rounded-full px-5 py-2.5 text-sm font-semibold text-white transition hover:opacity-90"
                                        style="background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);"
                                    >
                                        Start Quiz
                                    </Link>
                                </div>
                            </div>

                            <div class="mt-5 border-t pt-4 text-right" style="border-color: #e5edf3;">
                                <Link href="/quizzes" class="text-sm font-semibold" style="color: #0f766e;">
                                    View all quizzes →
                                </Link>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Recent Attempts -->
                <section class="mt-8 rounded-xl border bg-white shadow-sm" style="border-color: #d9e6ee;">
                    <div class="flex flex-col gap-3 border-b px-6 py-5 md:flex-row md:items-center md:justify-between" style="border-color: #e6eef4;">
                        <div>
                            <p class="text-sm font-semibold uppercase tracking-[0.25em] text-slate-400">Assessment history</p>
                            <h3 class="mt-2 text-xl font-bold text-slate-800">Recent Attempts</h3>
                        </div>
                        <Link href="/analytics" class="text-sm font-semibold" style="color: #0f766e;">
                            View all
                        </Link>
                    </div>

                    <div class="overflow-x-auto">
                        <div v-if="isLoading" class="px-6 py-12 text-center text-slate-400">
                            Loading your attempts...
                        </div>

                        <div v-else-if="recentAttempts.length === 0" class="px-6 py-12 text-center">
                            <div class="mb-3 text-slate-400">📝 No quiz attempts yet</div>
                            <Link
                                href="/quizzes"
                                class="inline-flex items-center rounded-full px-5 py-2.5 text-sm font-semibold text-white"
                                style="background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);"
                            >
                                Start Your First Quiz
                            </Link>
                        </div>

                        <table v-else class="min-w-full">
                            <thead style="background-color: #f8fbfd;">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Quiz</th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Score</th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Date</th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Duration</th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500"></th>
                                </tr>
                            </thead>

                            <tbody class="divide-y" style="border-color: #e7eef3;">
                                <tr
                                    v-for="attempt in recentAttempts"
                                    :key="attempt.id"
                                    class="transition hover:bg-slate-50"
                                >
                                    <td class="px-6 py-4 text-sm font-semibold text-slate-800">
                                        {{ attempt.quiz_title || attempt.quiz?.title }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <span
                                            class="inline-flex rounded-full px-3 py-1 text-xs font-semibold"
                                            :class="attempt.score >= (attempt.passing_score || 70) ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'"
                                        >
                                            {{ attempt.score }}/100
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-slate-500">{{ attempt.completed_at || attempt.created_at }}</td>
                                    <td class="px-6 py-4 text-sm text-slate-500">{{ attempt.duration || 'N/A' }}</td>
                                    <td class="px-6 py-4 text-sm">
                                        <Link :href="`/quiz/results/${attempt.id}`" class="font-semibold hover:underline" style="color: #0f766e;">
                                            View Details →
                                        </Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Bottom Section -->
                <section class="mt-8 grid gap-6 lg:grid-cols-[1.2fr_0.8fr]">
                    <div
                        class="rounded-xl p-6 text-white shadow-xl"
                        style="background: linear-gradient(135deg, #123b5d 0%, #0f2742 55%, #0f766e 100%);"
                    >
                        <p class="text-sm uppercase tracking-[0.3em] text-cyan-100">School-ready design</p>
                        <h3 class="mt-3 text-2xl font-bold">A calm and trusted academic interface</h3>
                        <p class="mt-4 max-w-2xl text-sm leading-7 text-slate-200">
                            The navy, teal, and gold palette was chosen to feel credible, elegant, and suitable for a school system—
                            balancing professionalism with warmth and motivation.
                        </p>
                    </div>

                    <div
                        class="rounded-xl border p-6 shadow-sm"
                        style="border-color: #d8e4eb; background: linear-gradient(180deg, #ffffff 0%, #f9fcfe 100%);"
                    >
                        <p class="text-sm font-semibold uppercase tracking-[0.25em] text-slate-400">Progress focus</p>
                        <h3 class="mt-2 text-xl font-bold text-slate-800">Academic highlights</h3>
                        <div class="mt-5 space-y-3">
                            <div class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3">
                                <span class="text-sm text-slate-500">Global rank</span>
                                <span class="font-semibold text-slate-800">#{{ stats.global_rank || '—' }}</span>
                            </div>
                            <div class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3">
                                <span class="text-sm text-slate-500">Passed quizzes</span>
                                <span class="font-semibold text-slate-800">{{ stats.passing_rate }}</span>
                            </div>
                            <div class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3">
                                <span class="text-sm text-slate-500">Learning level</span>
                                <span class="font-semibold text-slate-800">{{ learnerLevel }}</span>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Footer - Full Width, No Border Radius -->
            <footer
                class="w-full border-t shadow-sm"
                style="border-color: #d6e3ea; background: linear-gradient(135deg, #0f2742 0%, #123b5d 45%, #134e4a 100%);"
            >
                <div class="w-full px-6 py-8 md:px-8 lg:px-12 xl:px-16">
                    <div class="grid gap-6 md:grid-cols-[1.2fr_0.8fr_0.8fr]">
                        <div>
                            <div
                                class="inline-flex items-center gap-2 rounded-full border px-4 py-1.5 text-xs font-semibold uppercase tracking-[0.25em] text-cyan-100"
                                style="border-color: rgba(255,255,255,0.18); background-color: rgba(255,255,255,0.08);"
                            >
                                School assessment system
                            </div>
                            <h4 class="mt-4 text-2xl font-bold text-white">Designed to support learning with elegance and clarity.</h4>
                            <p class="mt-3 max-w-md text-sm leading-7 text-slate-200">
                                Built for students, educators, and institutions that value thoughtful design, reliable data, and a polished academic experience.
                            </p>
                        </div>

                        <div>
                            <h5 class="text-sm font-semibold uppercase tracking-[0.25em] text-cyan-100">Navigation</h5>
                            <div class="mt-4 space-y-3 text-sm text-slate-200">
                                <Link href="/dashboard" class="block transition hover:text-white">Dashboard</Link>
                                <Link href="/quizzes" class="block transition hover:text-white">Quizzes</Link>
                                <Link href="/analytics" class="block transition hover:text-white">Analytics</Link>
                            </div>
                        </div>

                        <div>
                            <h5 class="text-sm font-semibold uppercase tracking-[0.25em] text-cyan-100">Academic values</h5>
                            <div class="mt-4 space-y-3 text-sm text-slate-200">
                                <p>Excellence in assessment</p>
                                <p>Clear progress visibility</p>
                                <p>Professional school branding</p>
                            </div>
                        </div>
                    </div>

                    <div
                        class="mt-8 flex flex-col gap-3 border-t pt-6 text-xs text-slate-300 md:flex-row md:items-center md:justify-between"
                        style="border-color: rgba(255,255,255,0.12);"
                    >
                        <p>© 2026 School Assessment System. Crafted for a refined digital campus experience.</p>
                        <p>Theme palette: Navy · Teal · Gold</p>
                    </div>
                </div>
            </footer>
        </div>
    </AuthenticatedLayout>
</template>
