<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    quizzes: Array,
    attempts: Array,
    serverNow: String,
    creatingQuiz: {
        type: Boolean,
        default: false
    }
});

const searchQuery = ref('');
const currentTime = ref(props.serverNow ? new Date(props.serverNow).getTime() : Date.now());
let clockInterval = null;
const philippineTimeZone = 'Asia/Manila';

const filteredQuizzes = computed(() => {
    if (!searchQuery.value) return props.quizzes;
    return props.quizzes.filter((quiz) =>
        quiz.title.toLowerCase().includes(searchQuery.value.toLowerCase())
    );
});

const getQuizWindow = (quiz) => {
    const start = new Date(quiz.start_date).getTime();
    const end = new Date(quiz.end_date).getTime();
    const now = currentTime.value;

    return {
        startsAt: start,
        endsAt: end,
        hasStarted: now >= start,
        hasEnded: now > end,
        canStart: quiz.is_active && now >= start && now <= end,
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
    const quizzes = props.quizzes || [];
    const attempts = props.attempts || [];

    const activeCount = quizzes.filter((quiz) => quiz.is_active).length;
    const averageDuration = quizzes.length
        ? Math.round(quizzes.reduce((sum, quiz) => sum + (quiz.duration_minutes || 0), 0) / quizzes.length)
        : 0;
    const passedAttempts = attempts.filter((attempt) => attempt.is_passed).length;

    return {
        totalQuizzes: quizzes.length,
        activeCount,
        averageDuration,
        passedAttempts
    };
});

const form = useForm({
    title: '',
    description: '',
    duration_minutes: 30,
    total_questions: 10,
    passing_score: 7,
    start_date: '',
    end_date: '',
    is_active: true
});

const showCreateModal = () => {
    router.visit('/quizzes/create', {
        preserveState: true,
        preserveScroll: true
    });
};

const submitForm = () => {
    form.post('/quizzes', {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            router.visit(route('quizzes.index'), {
                preserveState: true,
                preserveScroll: true
            });
        }
    });
};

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
    <Head title="Quizzes" />

    <AuthenticatedLayout :full-width="true">
        <div
            class="min-h-screen w-full"
            style="
                background:
                    radial-gradient(circle at top left, rgba(12, 74, 110, 0.10), transparent 28%),
                    radial-gradient(circle at top right, rgba(15, 118, 110, 0.12), transparent 25%),
                    linear-gradient(180deg, #f4f8fb 0%, #edf4f7 45%, #f8fbfd 100%);
            "
        >
            <!-- Hero Section -->
            <section
                class="relative w-full overflow-hidden border-b border-white/20"
                style="background: linear-gradient(135deg, #0f2742 0%, #123b5d 45%, #0f766e 100%);"
            >
                <div class="absolute inset-0 opacity-25">
                    <div class="absolute -left-10 top-8 h-40 w-40 rounded-full bg-white blur-3xl"></div>
                    <div class="absolute right-10 top-0 h-52 w-52 rounded-full bg-cyan-200 blur-3xl"></div>
                    <div class="absolute bottom-0 left-1/3 h-40 w-40 rounded-full bg-amber-200 blur-3xl"></div>
                </div>

                <div class="relative w-full px-6 py-12 md:px-8 lg:px-12 xl:px-16">
                    <div class="grid gap-8 lg:grid-cols-[1.4fr_0.9fr] lg:items-center">
                        <div>
                            <div
                                class="inline-flex items-center gap-2 rounded-full border px-4 py-1.5 text-sm font-medium text-white/90"
                                style="border-color: rgba(255,255,255,0.22); background-color: rgba(255,255,255,0.08);"
                            >
                                <span class="text-amber-300">●</span>
                                School Quiz Center
                            </div>

                            <h1 class="mt-5 max-w-3xl text-3xl font-bold leading-tight text-white md:text-4xl lg:text-5xl">
                                Creative and elegant quizzes designed for a modern academic experience
                            </h1>

                            <p class="mt-4 max-w-2xl text-sm leading-7 text-slate-200 md:text-base lg:text-lg">
                                Discover assessments in a polished learning space that reflects trust, academic excellence,
                                and clarity—using the same school-ready visual identity as your dashboard.
                            </p>


                        </div>

                        <div
                            class="rounded-2xl border p-6 backdrop-blur-xl lg:p-8"
                            style="border-color: rgba(255,255,255,0.16); background-color: rgba(255,255,255,0.10);"
                        >
                            <p class="text-sm uppercase tracking-[0.3em] text-cyan-100">Academic overview</p>

                            <div class="mt-5 grid grid-cols-2 gap-3">
                                <div class="rounded-xl bg-white/10 p-4">
                                    <p class="text-xs uppercase tracking-wider text-cyan-100">Quizzes</p>
                                    <p class="mt-2 text-2xl font-bold text-white lg:text-3xl">{{ featuredStats.totalQuizzes }}</p>
                                </div>
                                <div class="rounded-xl bg-white/10 p-4">
                                    <p class="text-xs uppercase tracking-wider text-cyan-100">Active</p>
                                    <p class="mt-2 text-2xl font-bold text-white lg:text-3xl">{{ featuredStats.activeCount }}</p>
                                </div>
                                <div class="rounded-xl bg-white/10 p-4">
                                    <p class="text-xs uppercase tracking-wider text-cyan-100">Avg. Time</p>
                                    <p class="mt-2 text-2xl font-bold text-white lg:text-3xl">{{ featuredStats.averageDuration }}m</p>
                                </div>
                                <div class="rounded-xl bg-white/10 p-4">
                                    <p class="text-xs uppercase tracking-wider text-cyan-100">Passed</p>
                                    <p class="mt-2 text-2xl font-bold text-white lg:text-3xl">{{ featuredStats.passedAttempts }}</p>
                                </div>
                            </div>


                        </div>
                    </div>
                </div>
            </section>

            <!-- Main Content Container -->
            <div class="w-full px-6 py-8 md:px-8 lg:px-12 xl:px-16">
                <!-- Section Header -->
                <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between mb-6">
                    <div>
                        <h2 class="text-2xl font-bold text-slate-800">Available Quizzes</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ filteredQuizzes.length }} quiz{{ filteredQuizzes.length === 1 ? '' : 'zes' }} available
                        </p>
                    </div>

                    <div
                        class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold"
                        style="background-color: #ecfeff; color: #0f766e;"
                    >
                        <span>●</span>
                        {{ filteredQuizzes.length }} matching
                    </div>
                </div>

                <!-- Empty State -->
                <div v-if="filteredQuizzes.length === 0" class="py-14 text-center">
                    <h3 class="mt-4 text-2xl font-bold text-slate-800">No quizzes available</h3>
                    <p class="mt-2 text-sm text-slate-500">There are no matching quizzes right now. Please check back later.</p>
                </div>

                <!-- Quiz Grid - No outer card -->
                <div v-else class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                    <div
                        v-for="quiz in filteredQuizzes"
                        :key="quiz.id"
                        class="group overflow-hidden rounded-xl border shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl bg-white"
                        style="border-color: #dce7ee;"
                    >
                        <div
                            class="relative overflow-hidden px-5 py-5 text-white"
                            style="background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);"
                        >
                            <div class="absolute right-0 top-0 h-24 w-24 rounded-full bg-white/10 blur-2xl"></div>
                            <div class="relative flex items-start justify-between gap-4">
                                <div>
                                    <p class="text-xs uppercase tracking-[0.25em] text-cyan-100">Quiz module</p>
                                    <h3 class="mt-2 text-xl font-bold">{{ quiz.title }}</h3>
                                </div>
                                <div class="rounded-xl bg-white/10 px-3 py-2 text-xl">🎓</div>
                            </div>
                        </div>

                        <div class="p-5">
                            <p class="min-h-[72px] text-sm leading-6 text-slate-600">
                                {{ quiz.description ? `${quiz.description.substring(0, 100)}${quiz.description.length > 100 ? '...' : ''}` : 'A structured academic quiz prepared for focused student assessment.' }}
                            </p>

                            <div class="mt-5 grid gap-3">
                                <div class="flex items-center justify-between rounded-xl px-3 py-3" style="background-color: #f8fbfd;">
                                    <span class="text-sm text-slate-500">Questions</span>
                                    <span class="rounded-full px-3 py-1 text-xs font-semibold text-sky-700" style="background-color: #e0f2fe;">
                                        {{ quiz.questions_count }} items
                                    </span>
                                </div>

                                <div class="flex items-center justify-between rounded-xl px-3 py-3" style="background-color: #f8fbfd;">
                                    <span class="text-sm text-slate-500">Duration</span>
                                    <span class="rounded-full px-3 py-1 text-xs font-semibold text-cyan-700" style="background-color: #cffafe;">
                                        {{ quiz.duration_minutes }} mins
                                    </span>
                                </div>

                                <div class="flex items-center justify-between rounded-xl px-3 py-3" style="background-color: #f8fbfd;">
                                    <span class="text-sm text-slate-500">Passing Score</span>
                                    <span class="rounded-full px-3 py-1 text-xs font-semibold text-emerald-700" style="background-color: #dcfce7;">
                                        {{ quiz.passing_score }}/{{ quiz.total_questions }}
                                    </span>
                                </div>

                                <div class="flex items-center justify-between rounded-xl px-3 py-3" style="background-color: #f8fbfd;">
                                    <span class="text-sm text-slate-500">Starts</span>
                                    <span class="rounded-full px-3 py-1 text-xs font-semibold text-amber-700" style="background-color: #fef3c7;">
                                        {{ formatDateTime(quiz.start_date) }}
                                    </span>
                                </div>

                                <div class="flex items-center justify-between rounded-xl px-3 py-3" style="background-color: #f8fbfd;">
                                    <span class="text-sm text-slate-500">Ends</span>
                                    <span class="rounded-full px-3 py-1 text-xs font-semibold text-rose-700" style="background-color: #ffe4e6;">
                                        {{ formatDateTime(quiz.end_date) }}
                                    </span>
                                </div>
                            </div>

                            <div class="mt-5 rounded-2xl border px-4 py-4" style="border-color: #dce7ee; background-color: #f8fbfd;">
                                <template v-if="getQuizWindow(quiz).hasEnded || !quiz.is_active">
                                    <p class="text-sm font-semibold text-rose-700">Quiz unavailable</p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ quiz.is_active ? 'This quiz schedule has ended.' : 'This quiz is currently inactive.' }}
                                    </p>
                                </template>
                                <template v-else-if="!getQuizWindow(quiz).hasStarted">
                                    <p class="text-sm font-semibold text-amber-700">Starts in {{ formatCountdown(getQuizWindow(quiz).secondsUntilStart) }}</p>
                                    <p class="mt-1 text-xs text-slate-500">The start button will unlock automatically at the scheduled time.</p>
                                </template>
                                <template v-else>
                                    <p class="text-sm font-semibold text-emerald-700">Ends in {{ formatCountdown(getQuizWindow(quiz).secondsUntilEnd) }}</p>
                                    <p class="mt-1 text-xs text-slate-500">Start as soon as you are ready. The schedule closes automatically at the end time.</p>
                                </template>
                            </div>

                            <Link
                                :href="`/quizzes/${quiz.id}`"
                                class="mt-4 inline-flex w-full items-center justify-center rounded-full px-5 py-3 text-sm font-semibold text-white transition hover:opacity-90"
                                style="background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);"
                            >
                                {{
                                    getQuizWindow(quiz).canStart
                                        ? 'Start Quiz'
                                        : (!getQuizWindow(quiz).hasStarted ? 'View Schedule' : 'View Quiz')
                                }}
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Previous Attempts Table -->
                <section v-if="attempts.length > 0" class="mt-8 rounded-xl border bg-white shadow-sm" style="border-color: #d9e6ee;">
                    <div class="flex flex-col gap-3 border-b px-6 py-5 md:flex-row md:items-center md:justify-between" style="border-color: #e6eef4;">
                        <div>
                            <p class="text-sm font-semibold uppercase tracking-[0.25em] text-slate-400">Student records</p>
                            <h2 class="mt-2 text-2xl font-bold text-slate-800">Your Previous Attempts</h2>
                        </div>

                        <div class="rounded-full px-4 py-2 text-sm font-semibold" style="background-color: #eff6ff; color: #123b5d;">
                            {{ attempts.length }} record{{ attempts.length === 1 ? '' : 's' }}
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full">
                            <thead style="background-color: #f8fbfd;">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Quiz Title</th>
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
                                    <td class="px-6 py-4 text-sm font-semibold text-slate-800">{{ attempt.quiz.title }}</td>
                                    <td class="px-6 py-4 text-sm text-slate-700">
                                        {{ attempt.score }}/{{ attempt.quiz.questions_count || attempt.quiz.total_questions || '?' }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <span
                                            class="inline-flex rounded-full px-3 py-1 text-xs font-semibold"
                                            :class="attempt.is_passed ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'"
                                        >
                                            {{ attempt.is_passed ? 'Passed' : 'Failed' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-slate-500">{{ new Date(attempt.completed_at).toLocaleDateString('en-PH', { timeZone: philippineTimeZone }) }}</td>
                                    <td class="px-6 py-4 text-sm">
                                        <Link :href="`/quiz/results/${attempt.id}`" class="font-semibold hover:underline" style="color: #0f766e;">
                                            View Results →
                                        </Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <!-- Footer -->
            <footer
                class="w-full border-t shadow-sm mt-8"
                style="border-color: #d6e3ea; background: linear-gradient(135deg, #0f2742 0%, #123b5d 45%, #134e4a 100%);"
            >
                <div class="w-full px-6 py-8 md:px-8 lg:px-12 xl:px-16">
                    <div class="grid gap-6 md:grid-cols-[1.1fr_0.9fr_0.9fr]">
                        <div>
                            <div
                                class="inline-flex items-center gap-2 rounded-full border px-4 py-1.5 text-xs font-semibold uppercase tracking-[0.25em] text-cyan-100"
                                style="border-color: rgba(255,255,255,0.18); background-color: rgba(255,255,255,0.08);"
                            >
                                Academic Assessment Space
                            </div>
                            <h4 class="mt-4 text-2xl font-bold text-white">A refined quiz environment for schools that value excellence.</h4>
                            <p class="mt-3 max-w-md text-sm leading-7 text-slate-200">
                                Built to feel elegant, trustworthy, and inspiring—this interface supports students and educators
                                with a professional design system based on the dashboard's navy, teal, and gold palette.
                            </p>
                        </div>

                        <div>
                            <h5 class="text-sm font-semibold uppercase tracking-[0.25em] text-cyan-100">Quick links</h5>
                            <div class="mt-4 space-y-3 text-sm text-slate-200">
                                <Link href="/dashboard" class="block transition hover:text-white">Dashboard</Link>
                                <Link href="/quizzes" class="block transition hover:text-white">Quizzes</Link>
                                <Link href="/analytics" class="block transition hover:text-white">Analytics</Link>
                            </div>
                        </div>

                        <div>
                            <h5 class="text-sm font-semibold uppercase tracking-[0.25em] text-cyan-100">Design values</h5>
                            <div class="mt-4 space-y-3 text-sm text-slate-200">
                                <p>Professional school branding</p>
                                <p>Clear and focused assessment flow</p>
                                <p>Elegant student-centered experience</p>
                            </div>
                        </div>
                    </div>

                    <div
                        class="mt-8 flex flex-col gap-3 border-t pt-6 text-xs text-slate-300 md:flex-row md:items-center md:justify-between"
                        style="border-color: rgba(255,255,255,0.12);"
                    >
                        <p>© 2026 School Assessment System. Designed for a calm, modern, and polished campus experience.</p>
                        <p>Theme palette: Navy · Teal · Gold</p>
                    </div>
                </div>
            </footer>
        </div>

        <!-- Create Quiz Modal -->
        <div v-if="creatingQuiz" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl border bg-white shadow-2xl" style="border-color: #d9e6ee;">
                <div
                    class="border-b px-6 py-5"
                    style="border-color: #e6eef4; background: linear-gradient(135deg, #f8fbfd 0%, #eef7fb 100%);"
                >
                    <h2 class="text-2xl font-bold text-slate-800">Create New Quiz</h2>
                    <p class="mt-2 text-sm text-slate-500">Set up a polished academic quiz for students and school assessments.</p>
                </div>

                <form @submit.prevent="submitForm" class="space-y-6 p-6">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">Title</label>
                        <input v-model="form.title" type="text" class="w-full rounded-xl border px-4 py-3 text-sm text-slate-700" style="border-color: #cbdbe5; background-color: #f8fbfd;" placeholder="Enter quiz title" required>
                        <div v-if="form.errors.title" class="mt-1 text-sm text-red-500">{{ form.errors.title }}</div>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">Description</label>
                        <textarea v-model="form.description" rows="3" class="w-full rounded-xl border px-4 py-3 text-sm text-slate-700" style="border-color: #cbdbe5; background-color: #f8fbfd;" placeholder="Describe the quiz..."></textarea>
                        <div v-if="form.errors.description" class="mt-1 text-sm text-red-500">{{ form.errors.description }}</div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">Duration (minutes)</label>
                            <input v-model="form.duration_minutes" type="number" min="1" max="300" class="w-full rounded-xl border px-4 py-3 text-sm text-slate-700" style="border-color: #cbdbe5; background-color: #f8fbfd;">
                            <div v-if="form.errors.duration_minutes" class="mt-1 text-sm text-red-500">{{ form.errors.duration_minutes }}</div>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">Total Questions</label>
                            <input v-model="form.total_questions" type="number" min="1" max="200" class="w-full rounded-xl border px-4 py-3 text-sm text-slate-700" style="border-color: #cbdbe5; background-color: #f8fbfd;">
                            <div v-if="form.errors.total_questions" class="mt-1 text-sm text-red-500">{{ form.errors.total_questions }}</div>
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-3">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">Passing Score</label>
                            <input v-model="form.passing_score" type="number" min="1" :max="form.total_questions" step="1" class="w-full rounded-xl border px-4 py-3 text-sm text-slate-700" style="border-color: #cbdbe5; background-color: #f8fbfd;">
                            <div v-if="form.errors.passing_score" class="mt-1 text-sm text-red-500">{{ form.errors.passing_score }}</div>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">Start Date</label>
                            <input v-model="form.start_date" type="date" class="w-full rounded-xl border px-4 py-3 text-sm text-slate-700" style="border-color: #cbdbe5; background-color: #f8fbfd;">
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">End Date</label>
                            <input v-model="form.end_date" type="date" class="w-full rounded-xl border px-4 py-3 text-sm text-slate-700" style="border-color: #cbdbe5; background-color: #f8fbfd;">
                        </div>
                    </div>

                    <div class="flex items-center rounded-xl border px-4 py-3" style="border-color: #dce7ee; background-color: #f8fbfd;">
                        <input id="is_active" v-model="form.is_active" type="checkbox" class="rounded border-gray-300">
                        <label for="is_active" class="ml-2 text-sm text-slate-700">Set this quiz as active</label>
                    </div>

                    <div class="flex gap-3 pt-4">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="flex-1 rounded-full px-6 py-3 text-sm font-semibold text-white"
                            style="background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);"
                        >
                            {{ form.processing ? 'Creating...' : 'Create Quiz' }}
                        </button>

                        <button
                            type="button"
                            @click="router.visit('/quizzes')"
                            class="rounded-full border px-6 py-3 text-sm font-semibold"
                            style="border-color: #cbdbe5; color: #123b5d; background-color: #ffffff;"
                        >
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
