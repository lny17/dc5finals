<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    examination: Object,
    serverNow: String,
});

const isStarting = ref(false);
const currentTime = ref(props.serverNow ? new Date(props.serverNow).getTime() : Date.now());
let clockInterval = null;
const philippineTimeZone = 'Asia/Manila';

const schedule = computed(() => {
    const start = new Date(props.examination.start_date).getTime();
    const end = new Date(props.examination.end_date).getTime();
    const now = currentTime.value;

    return {
        hasStarted: now >= start,
        hasEnded: now > end,
        canStart: props.examination.is_active && now >= start && now <= end,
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

const startExamination = () => {
    if (!schedule.value.canStart) {
        return;
    }

    if (!confirm('Are you ready to start the examination?')) {
        return;
    }

    isStarting.value = true;

    router.post(route('examination.start', props.examination.id), {}, {
        preserveState: false,
        preserveScroll: false,
        onFinish: () => {
            isStarting.value = false;
        },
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
    <Head :title="examination.title" />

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
                <!-- Back Button -->
                <div class="mb-6">
                    <Link
                        href="/examinations"
                        class="inline-flex items-center gap-2 text-sm font-medium text-slate-600 hover:text-slate-800 transition"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        Back to Examinations
                    </Link>
                </div>

                <!-- Main Content Card -->
                <div class="max-w-3xl mx-auto">
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                        <!-- Card Header -->
                        <div
                            class="px-6 py-5"
                            style="background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);"
                        >
                            <h1 class="text-2xl font-bold text-white">{{ examination.title }}</h1>
                        </div>

                        <!-- Card Body -->
                        <div class="p-6">
                            <p class="text-slate-600 mb-6">{{ examination.description || 'Formal examination.' }}</p>

                            <!-- Info Grid -->
                            <div class="grid grid-cols-2 gap-4 mb-6">
                                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-center">
                                    <div class="text-2xl font-bold" style="color: #0f766e;">{{ examination.total_questions }}</div>
                                    <div class="text-xs text-slate-500">Questions</div>
                                </div>
                                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-center">
                                    <div class="text-2xl font-bold" style="color: #0f766e;">{{ examination.passing_score }}/{{ examination.total_questions }}</div>
                                    <div class="text-xs text-slate-500">Passing Score</div>
                                </div>
                                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-center">
                                    <div class="text-2xl font-bold" style="color: #0f766e;">{{ examination.max_attempts }}</div>
                                    <div class="text-xs text-slate-500">Max Attempts</div>
                                </div>
                                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-center">
                                    <div class="text-2xl font-bold" style="color: #0f766e;">
                                        {{ new Date(examination.end_date).toLocaleDateString('en-PH', { timeZone: philippineTimeZone }) }}
                                    </div>
                                    <div class="text-xs text-slate-500">Deadline</div>
                                </div>
                            </div>

                            <!-- Schedule Status -->
                            <div class="mb-6 rounded-xl border p-4" :class="{
                                'border-emerald-200 bg-emerald-50': schedule.canStart,
                                'border-amber-200 bg-amber-50': !schedule.hasStarted && examination.is_active && !schedule.hasEnded,
                                'border-rose-200 bg-rose-50': schedule.hasEnded || !examination.is_active
                            }">
                                <div class="flex items-start gap-3">
                                    <div class="flex h-8 w-8 items-center justify-center rounded-full bg-white">
                                        <svg class="h-4 w-4" :class="{
                                            'text-emerald-600': schedule.canStart,
                                            'text-amber-600': !schedule.hasStarted && examination.is_active && !schedule.hasEnded,
                                            'text-rose-600': schedule.hasEnded || !examination.is_active
                                        }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="font-semibold" :class="{
                                            'text-emerald-800': schedule.canStart,
                                            'text-amber-800': !schedule.hasStarted && examination.is_active && !schedule.hasEnded,
                                            'text-rose-800': schedule.hasEnded || !examination.is_active
                                        }">
                                            {{
                                                !examination.is_active
                                                    ? 'This examination is inactive.'
                                                    : schedule.hasEnded
                                                        ? 'This examination has ended.'
                                                        : schedule.canStart
                                                            ? `Closes in ${formatCountdown(schedule.secondsUntilEnd)}`
                                                            : `Starts in ${formatCountdown(schedule.secondsUntilStart)}`
                                            }}
                                        </p>
                                        <p class="mt-1 text-sm text-slate-600">
                                            {{ formatDateTime(examination.start_date) }} — {{ formatDateTime(examination.end_date) }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Action Button -->
                            <button
                                @click="startExamination"
                                :disabled="isStarting || !schedule.canStart"
                                class="w-full rounded-full py-3.5 text-base font-semibold text-white transition disabled:cursor-not-allowed disabled:opacity-50"
                                :class="schedule.canStart ? 'hover:opacity-90' : ''"
                                style="background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);"
                            >
                                {{
                                    isStarting
                                        ? 'Starting...'
                                        : (schedule.canStart ? 'Start Examination' : 'Not Available')
                                }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
