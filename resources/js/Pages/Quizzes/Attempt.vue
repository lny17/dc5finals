<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted } from 'vue';
import axios from 'axios';

const props = defineProps({
    attempt: Object,
    questions: Array,
    timeRemaining: Number,
    savedAnswers: Object
});

const answers = ref({});
const currentQuestion = ref(0);
const timeLeft = ref(props.timeRemaining || 0);
const isSubmitting = ref(false);
const showSubmitModal = ref(false);
const submitError = ref('');
let timerInterval = null;

const formattedTime = computed(() => {
    const minutes = Math.floor(timeLeft.value / 60);
    const seconds = timeLeft.value % 60;
    return `${minutes}:${seconds.toString().padStart(2, '0')}`;
});

const answeredCount = computed(() => {
    return Object.values(answers.value).filter(answer => answer !== null && answer !== '').length;
});

// Load saved answers
const initializeAnswers = () => {
    if (props.savedAnswers) {
        answers.value = { ...props.savedAnswers };
    }
};

// Select answer
const selectAnswer = async (index, answer) => {
    answers.value[index] = answer;

    try {
        await axios.post(`/quiz/attempt/${props.attempt.id}/auto-save`, {
            answers: answers.value
        });
    } catch (error) {
        console.error('Save error:', error);
    }
};

const updateIdentificationAnswer = async (index, event) => {
    answers.value[index] = event.target.value;

    try {
        await axios.post(`/quiz/attempt/${props.attempt.id}/auto-save`, {
            answers: answers.value
        });
    } catch (error) {
        console.error('Save error:', error);
    }
};

// Timer
const startTimer = () => {
    if (timerInterval) clearInterval(timerInterval);
    if (timeLeft.value <= 0) {
        submitQuiz();
        return;
    }

    timerInterval = setInterval(() => {
        if (timeLeft.value > 0) {
            timeLeft.value--;
            if (timeLeft.value === 0) {
                clearInterval(timerInterval);
                submitQuiz();
            }
        }
    }, 1000);
};

// Submit quiz
const submitQuiz = async () => {
    if (isSubmitting.value) return;

    if (timerInterval) clearInterval(timerInterval);
    isSubmitting.value = true;

    const answersToSubmit = {};
    if (props.questions && props.questions.length) {
        for (let i = 0; i < props.questions.length; i++) {
            answersToSubmit[i] = answers.value[i] || null;
        }
    }

    try {
        const response = await axios.post(`/quiz/attempt/${props.attempt.id}/submit`, {
            answers: answersToSubmit
        });

        if (response.data.redirect) {
            window.location.href = response.data.redirect;
        }
    } catch (error) {
        submitError.value = 'Unable to submit your quiz right now. Please try again.';
        isSubmitting.value = false;
        startTimer();
    }
};

const confirmSubmit = () => {
    showSubmitModal.value = true;
};

const nextQuestion = () => {
    if (currentQuestion.value < props.questions.length - 1) {
        currentQuestion.value++;
    }
};

const previousQuestion = () => {
    if (currentQuestion.value > 0) {
        currentQuestion.value--;
    }
};

onMounted(() => {
    initializeAnswers();
    startTimer();
});

onUnmounted(() => {
    if (timerInterval) clearInterval(timerInterval);
});
</script>

<template>
    <Head title="Taking Quiz" />
    <AuthenticatedLayout>
        <div class="py-8">
            <div class="container mx-auto px-4">
                <div class="max-w-3xl mx-auto">
                    <div v-if="isSubmitting" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
                        <div class="bg-white rounded-lg p-8 text-center">
                            <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto mb-4"></div>
                            <p>Submitting...</p>
                        </div>
                    </div>

                    <div v-if="submitError" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-700">
                        <div class="flex items-center justify-between gap-4">
                            <p>{{ submitError }}</p>
                            <button @click="submitError = ''" class="text-sm font-semibold">Close</button>
                        </div>
                    </div>

                    <div v-if="!questions || questions.length === 0" class="bg-red-100 border border-red-400 rounded-lg p-8 text-center">
                        <h3 class="text-xl font-bold text-red-800">No Questions Available</h3>
                        <a href="/quizzes" class="mt-4 inline-block bg-blue-600 text-white px-6 py-2 rounded-lg">Back to Quizzes</a>
                    </div>

                    <div v-else>
                        <!-- Progress Bar -->
                        <div class="bg-white rounded-lg shadow-md mb-6 p-6">
                            <div class="flex justify-between items-center mb-4">
                                <div>
                                    <h3 class="text-lg font-semibold">Question {{ currentQuestion + 1 }} of {{ questions.length }}</h3>
                                    <p class="text-sm text-gray-500">{{ answeredCount }} of {{ questions.length }} answered</p>
                                </div>
                                <div class="text-2xl font-bold text-red-600">⏱️ {{ formattedTime }}</div>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2">
                                <div class="bg-blue-600 h-2 rounded-full" :style="{ width: ((currentQuestion + 1) / questions.length) * 100 + '%' }"></div>
                            </div>
                        </div>

                        <!-- Question -->
                        <div class="bg-white rounded-lg shadow-md p-6">
                            <h3 class="text-xl font-bold mb-4">{{ questions[currentQuestion].question_text }}</h3>

                            <div v-if="questions[currentQuestion].question_type === 'identification'" class="space-y-3">
                                <label class="block text-sm font-medium text-gray-700">Your Answer</label>
                                <input
                                    type="text"
                                    :value="answers[currentQuestion] || ''"
                                    @input="updateIdentificationAnswer(currentQuestion, $event)"
                                    class="w-full border rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    placeholder="Type your answer here"
                                >
                            </div>

                            <div v-else-if="questions[currentQuestion].question_type === 'true_false'" class="space-y-3">
                                <div v-for="option in ['A', 'B']" :key="option"
                                     class="flex items-center p-3 border rounded-lg cursor-pointer hover:bg-gray-50"
                                     :class="{ 'border-green-500 bg-green-50': answers[currentQuestion] === option }"
                                     @click="selectAnswer(currentQuestion, option)">
                                    <input type="radio" :checked="answers[currentQuestion] === option" class="mr-3">
                                    <label class="cursor-pointer flex-1">
                                        {{ questions[currentQuestion][`option_${option.toLowerCase()}`] }}
                                    </label>
                                </div>
                            </div>

                            <div v-else class="space-y-3">
                                <div v-for="option in ['A', 'B', 'C', 'D']" :key="option"
                                     class="flex items-center p-3 border rounded-lg cursor-pointer hover:bg-gray-50"
                                     :class="{ 'border-green-500 bg-green-50': answers[currentQuestion] === option }"
                                     @click="selectAnswer(currentQuestion, option)">
                                    <input type="radio" :checked="answers[currentQuestion] === option" class="mr-3">
                                    <label class="cursor-pointer flex-1">
                                        <strong>{{ option }}.</strong> {{ questions[currentQuestion][`option_${option.toLowerCase()}`] }}
                                    </label>
                                </div>
                            </div>

                            <div class="flex justify-between mt-8">
                                <button @click="previousQuestion" :disabled="currentQuestion === 0"
                                        class="bg-gray-500 text-white px-6 py-2 rounded-lg">← Previous</button>
                                <button v-if="currentQuestion < questions.length - 1" @click="nextQuestion"
                                        class="bg-blue-600 text-white px-6 py-2 rounded-lg">Next →</button>
                                <button v-else @click="confirmSubmit"
                                        class="bg-green-600 text-white px-6 py-2 rounded-lg">Submit Quiz</button>
                            </div>
                        </div>

                        <!-- Navigator -->
                        <div class="bg-white rounded-lg shadow-md mt-6 p-6">
                            <h4 class="font-semibold mb-3">Question Navigator</h4>
                            <div class="flex flex-wrap gap-2">
                                <button v-for="(q, idx) in questions" :key="idx"
                                    @click="currentQuestion = idx"
                                    class="w-10 h-10 rounded-lg font-bold"
                                    :class="{
                                        'bg-blue-600 text-white': currentQuestion === idx,
                                        'bg-green-500 text-white': answers[idx],
                                        'bg-gray-300': !answers[idx]
                                    }">
                                    {{ idx + 1 }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="showSubmitModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h2 class="text-xl font-bold text-gray-900">Submit quiz?</h2>
                <p class="mt-3 text-sm text-gray-600">
                    You are about to finish this quiz and send your answers for checking.
                </p>
                <div class="mt-6 flex justify-end gap-3">
                    <button
                        @click="showSubmitModal = false"
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                    >
                        Review Again
                    </button>
                    <button
                        @click="showSubmitModal = false; submitQuiz()"
                        class="rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700"
                    >
                        Submit Quiz
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
