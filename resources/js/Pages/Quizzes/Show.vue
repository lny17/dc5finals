<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, onMounted, onUnmounted, watch } from 'vue';

const props = defineProps({
    quiz: Object,
    serverNow: String,
});

const page = usePage();
const isStarting = ref(false);
const showStartModal = ref(false);
const serverOffset = ref(props.serverNow ? new Date(props.serverNow).getTime() - Date.now() : 0);
const currentTime = ref(Date.now() + serverOffset.value);
const philippineTimeZone = 'Asia/Manila';
const notification = ref({
    show: false,
    type: 'error',
    title: '',
    message: '',
});
let clockInterval = null;

const schedule = computed(() => {
    const start = new Date(props.quiz.start_date).getTime();
    const end = new Date(props.quiz.end_date).getTime();
    const now = currentTime.value;

    return {
        hasStarted: now >= start,
        hasEnded: now > end,
        canStart: props.quiz.is_active && now >= start && now <= end,
        secondsUntilStart: Math.max(0, Math.floor((start - now) / 1000)),
        secondsUntilEnd: Math.max(0, Math.floor((end - now) / 1000)),
    };
});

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

const openStartModal = () => {
    if (!schedule.value.canStart) return;
    showStartModal.value = true;
};

const closeStartModal = () => {
    if (!isStarting.value) {
        showStartModal.value = false;
    }
};

const showNotification = (type, title, message) => {
    notification.value = { show: true, type, title, message };
};

const hideNotification = () => {
    notification.value.show = false;
};

const flashError = computed(() => page.props.flash?.error || '');
const flashSuccess = computed(() => page.props.flash?.success || '');

const startQuiz = () => {
    isStarting.value = true;

    router.post(route('quiz.start', props.quiz.id), {}, {
        preserveState: false,
        preserveScroll: false,
        onSuccess: () => {
            showStartModal.value = false;
        },
        onError: () => {
            showStartModal.value = false;
            showNotification('error', 'Unable to start quiz', 'Your session may have expired. Please refresh the page and try again.');
        },
        onFinish: () => {
            isStarting.value = false;
        },
    });
};

onMounted(() => {
    clockInterval = window.setInterval(() => {
        currentTime.value = Date.now() + serverOffset.value;
    }, 1000);
});

onUnmounted(() => {
    if (clockInterval) {
        window.clearInterval(clockInterval);
    }
});

watch(() => props.serverNow, (value) => {
    if (!value) return;
    serverOffset.value = new Date(value).getTime() - Date.now();
    currentTime.value = Date.now() + serverOffset.value;
}, { immediate: true });

watch(flashError, (message) => {
    if (!message) return;
    showNotification('error', 'Unable to start quiz', message);
}, { immediate: true });

watch(flashSuccess, (message) => {
    if (!message) return;
    showNotification('success', 'Success', message);
}, { immediate: true });
</script>

<template>
    <Head :title="quiz.title" />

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
            <div class="w-full px-6 py-8 md:px-8 lg:px-12 xl:px-16">
                <div class="max-w-3xl mx-auto">
                    <!-- Back Button -->
                    <div class="mb-6">
                        <Link
                            href="/quizzes"
                            class="inline-flex items-center gap-2 text-sm font-medium text-slate-600 hover:text-slate-800 transition"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                            </svg>
                            Back to Quizzes
                        </Link>
                    </div>

                    <!-- Notification -->
                    <div
                        v-if="notification.show"
                        class="mb-6 rounded-xl border px-4 py-4 shadow-sm"
                        :class="notification.type === 'error'
                            ? 'border-rose-200 bg-rose-50 text-rose-800'
                            : 'border-emerald-200 bg-emerald-50 text-emerald-800'"
                    >
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="font-semibold">{{ notification.title }}</p>
                                <p class="mt-1 text-sm">{{ notification.message }}</p>
                            </div>
                            <button @click="hideNotification" class="text-sm font-semibold opacity-70 hover:opacity-100">
                                Close
                            </button>
                        </div>
                    </div>

                    <!-- Main Content Card -->
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                        <!-- Card Header -->
                        <div
                            class="px-6 py-5"
                            style="background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);"
                        >
                            <h1 class="text-2xl font-bold text-white">{{ quiz.title }}</h1>
                        </div>

                        <!-- Card Body -->
                        <div class="p-6">
                            <p class="text-slate-600 mb-6">{{ quiz.description || 'A structured academic quiz prepared for focused student assessment.' }}</p>

                            <!-- Info Grid -->
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-center">
                                    <div class="text-2xl font-bold" style="color: #0f766e;">{{ quiz.total_questions }}</div>
                                    <div class="text-xs text-slate-500">Questions</div>
                                </div>
                                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-center">
                                    <div class="text-2xl font-bold" style="color: #0f766e;">{{ quiz.passing_score }}/{{ quiz.total_questions }}</div>
                                    <div class="text-xs text-slate-500">Passing Score</div>
                                </div>
                                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-center">
                                    <div class="text-2xl font-bold" style="color: #0f766e;">
                                        {{ new Date(quiz.end_date).toLocaleDateString('en-PH', { timeZone: philippineTimeZone }) }}
                                    </div>
                                    <div class="text-xs text-slate-500">Deadline</div>
                                </div>
                                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-center">
                                    <div class="text-2xl font-bold" style="color: #0f766e;">
                                        {{ new Date(quiz.start_date).toLocaleDateString('en-PH', { timeZone: philippineTimeZone }) }}
                                    </div>
                                    <div class="text-xs text-slate-500">Starts</div>
                                </div>
                            </div>

                            <!-- Schedule Status -->
                            <div class="mb-6 rounded-xl border p-4" :class="{
                                'border-emerald-200 bg-emerald-50': schedule.canStart,
                                'border-amber-200 bg-amber-50': !schedule.hasStarted && quiz.is_active && !schedule.hasEnded,
                                'border-rose-200 bg-rose-50': schedule.hasEnded || !quiz.is_active
                            }">
                                <div class="flex items-start gap-3">
                                    <div class="flex h-8 w-8 items-center justify-center rounded-full bg-white">
                                        <svg class="h-4 w-4" :class="{
                                            'text-emerald-600': schedule.canStart,
                                            'text-amber-600': !schedule.hasStarted && quiz.is_active && !schedule.hasEnded,
                                            'text-rose-600': schedule.hasEnded || !quiz.is_active
                                        }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="font-semibold" :class="{
                                            'text-emerald-800': schedule.canStart,
                                            'text-amber-800': !schedule.hasStarted && quiz.is_active && !schedule.hasEnded,
                                            'text-rose-800': schedule.hasEnded || !quiz.is_active
                                        }">
                                            {{
                                                !quiz.is_active
                                                    ? 'This quiz is inactive.'
                                                    : schedule.hasEnded
                                                        ? 'This quiz has ended.'
                                                        : schedule.canStart
                                                            ? `Closes in ${formatCountdown(schedule.secondsUntilEnd)}`
                                                            : `Starts in ${formatCountdown(schedule.secondsUntilStart)}`
                                            }}
                                        </p>
                                        <p class="mt-1 text-sm text-slate-600">
                                            {{ formatDateTime(quiz.start_date) }} — {{ formatDateTime(quiz.end_date) }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Instructions -->
                            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 mb-6">
                                <div class="flex items-start gap-3">
                                    <div class="flex h-8 w-8 items-center justify-center rounded-full bg-amber-100">
                                        <svg class="h-4 w-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    </div>
                                    <div class="text-sm text-amber-800">
                                        <p class="font-semibold mb-1">Important Instructions:</p>
                                        <ul class="list-disc list-inside space-y-1">
                                            <li>Once started, the timer cannot be paused</li>
                                            <li>You must answer all questions before submitting</li>
                                            <li>Get {{ quiz.passing_score }}/{{ quiz.total_questions }} correct to pass</li>
                                            <li>Each question carries 1 point</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- Action Button -->
                            <button
                                @click="openStartModal"
                                :disabled="isStarting || !schedule.canStart"
                                class="w-full rounded-full py-3.5 text-base font-semibold text-white transition disabled:cursor-not-allowed disabled:opacity-50"
                                :class="schedule.canStart ? 'hover:opacity-90' : ''"
                                style="background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);"
                            >
                                <span v-if="!isStarting">
                                    {{
                                        schedule.canStart
                                            ? 'Start Quiz'
                                            : (!quiz.is_active ? 'Quiz Inactive' : (schedule.hasEnded ? 'Quiz Closed' : 'Not Available'))
                                    }}
                                </span>
                                <span v-else>Starting...</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Start Quiz Modal -->
        <div
            v-if="showStartModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4"
        >
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h2 class="text-xl font-bold text-slate-800">Start this quiz?</h2>
                <p class="mt-3 text-sm text-slate-600">
                    The timer will begin immediately and cannot be paused.
                </p>
                <div class="mt-6 flex justify-end gap-3">
                    <button
                        @click="closeStartModal"
                        :disabled="isStarting"
                        class="rounded-full border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-50"
                    >
                        Cancel
                    </button>
                    <button
                        @click="startQuiz"
                        :disabled="isStarting"
                        class="rounded-full px-5 py-2.5 text-sm font-semibold text-white hover:opacity-90 disabled:opacity-50"
                        style="background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);"
                    >
                        {{ isStarting ? 'Starting...' : 'Start Now' }}
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
