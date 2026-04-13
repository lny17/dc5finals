<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    attempt: Object,
    maxScore: Number,
    questionsWithAnswers: Array,
    correctCount: Number,
    totalQuestions: Number
});

const showAnswers = ref(false);

const scoreDisplay = computed(() => {
    return `${props.attempt.score}/${props.maxScore}`;
});

const isPassed = computed(() => {
    return props.attempt.is_passed;
});
</script>

<template>
    <Head title="Examination Results" />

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
                    <!-- Results Card -->
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-6">
                        <!-- Card Header -->
                        <div
                            class="px-6 py-5 text-center"
                            style="background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);"
                        >
                            <div class="text-5xl mb-3">{{ isPassed ? '🎉' : '📚' }}</div>
                            <h2 class="text-xl font-bold text-white mb-1">{{ attempt.examination.title }}</h2>
                            <p class="text-sm text-slate-200">Examination Results</p>
                        </div>

                        <!-- Score Display -->
                        <div class="p-6">
                            <div class="text-center mb-6">
                                <div class="text-6xl font-bold mb-2" :class="isPassed ? 'text-emerald-600' : 'text-rose-600'">
                                    {{ scoreDisplay }}
                                </div>
                                <span
                                    class="inline-flex rounded-full px-4 py-1.5 text-sm font-semibold"
                                    :class="isPassed ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'"
                                >
                                    {{ isPassed ? '✓ PASSED' : '✗ FAILED' }}
                                </span>
                            </div>

                            <!-- Correct/Incorrect Stats -->
                            <div class="grid grid-cols-2 gap-4 mb-6">
                                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-center">
                                    <div class="text-3xl font-bold text-emerald-600">{{ correctCount }}</div>
                                    <div class="text-xs text-emerald-700">Correct</div>
                                </div>
                                <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-center">
                                    <div class="text-3xl font-bold text-rose-600">{{ totalQuestions - correctCount }}</div>
                                    <div class="text-xs text-rose-700">Incorrect</div>
                                </div>
                            </div>

                            <!-- Details Grid -->
                            <div class="grid grid-cols-3 gap-3">
                                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-center">
                                    <p class="text-xs text-slate-500">Your Score</p>
                                    <p class="text-lg font-bold" style="color: #0f766e;">{{ scoreDisplay }}</p>
                                </div>
                                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-center">
                                    <p class="text-xs text-slate-500">Total Questions</p>
                                    <p class="text-lg font-bold" style="color: #0f766e;">{{ totalQuestions }}</p>
                                </div>
                                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-center">
                                    <p class="text-xs text-slate-500">Passing Score</p>
                                    <p class="text-lg font-bold" style="color: #0f766e;">{{ attempt.examination.passing_score }}/{{ totalQuestions }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex flex-wrap gap-3 justify-center mb-6">
                        <button
                            @click="showAnswers = !showAnswers"
                            class="rounded-full px-6 py-2.5 text-sm font-medium text-white transition hover:opacity-90"
                            style="background: linear-gradient(135deg, #0f766e 0%, #0e7490 100%);"
                        >
                            {{ showAnswers ? 'Hide Answers' : 'Show Answers' }}
                        </button>
                        <Link
                            href="/examinations"
                            class="rounded-full border px-6 py-2.5 text-sm font-medium transition"
                            style="border-color: #cadbe5; color: #123b5d; background-color: #ffffff;"
                        >
                            Back to Examinations
                        </Link>
                    </div>

                    <!-- Detailed Answers -->
                    <div v-if="showAnswers && questionsWithAnswers" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                        <div class="border-b border-slate-200 px-6 py-4" style="background-color: #f8fbfd;">
                            <h3 class="text-lg font-semibold text-slate-800">Detailed Answers</h3>
                        </div>
                        <div class="p-6">
                            <div
                                v-for="(item, index) in questionsWithAnswers"
                                :key="index"
                                class="mb-5 pb-5 border-b border-slate-200 last:border-0 last:mb-0 last:pb-0"
                            >
                                <div class="flex justify-between gap-4 mb-3">
                                    <h4 class="font-semibold text-slate-800">
                                        Q{{ index + 1 }}: {{ item.question.question_text }}
                                    </h4>
                                    <span
                                        class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold"
                                        :class="item.is_correct ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'"
                                    >
                                        {{ item.is_correct ? '✓ Correct' : '✗ Incorrect' }}
                                    </span>
                                </div>
                                <div class="ml-4 space-y-1">
                                    <p class="text-sm">
                                        <span class="font-medium text-slate-600">Your Answer:</span>
                                        <span :class="item.is_correct ? 'text-emerald-600' : 'text-rose-600'">
                                            {{ item.user_answer || 'Not answered' }}
                                        </span>
                                    </p>
                                    <p v-if="!item.is_correct" class="text-sm">
                                        <span class="font-medium text-slate-600">Correct Answer:</span>
                                        <span class="text-emerald-600">{{ item.correct_answer }}</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
