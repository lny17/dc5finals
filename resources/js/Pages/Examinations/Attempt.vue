<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted } from 'vue';
import axios from 'axios';

const props = defineProps({
    attempt: Object,
    questions: Array,
    timeRemaining: Number,
    duration: Number,
    isProctored: Boolean,
    savedAnswers: Object
});

const answers = ref({});
const currentQuestion = ref(0);
const timeLeft = ref(props.timeRemaining);
const isSubmitting = ref(false);
let timerInterval = null;

const formattedTime = computed(() => {
    const minutes = Math.floor(timeLeft.value / 60);
    const seconds = timeLeft.value % 60;
    return `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
});

const answeredCount = computed(() => {
    return Object.keys(answers.value).length;
});

const currentPrompt = computed(() => props.questions[currentQuestion.value]);

const selectAnswer = async (questionId, answer) => {
    answers.value[questionId] = answer;

    try {
        await axios.post(`/examination/attempt/${props.attempt.id}/auto-save`, {
            answers: answers.value
        });
    } catch (error) {
        console.error('Save error:', error);
    }
};

const startTimer = () => {
    if (timerInterval) clearInterval(timerInterval);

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

const submitQuiz = async () => {
    if (isSubmitting.value) return;

    if (timerInterval) clearInterval(timerInterval);
    isSubmitting.value = true;

    try {
        const response = await axios.post(`/examination/attempt/${props.attempt.id}/submit`, {
            answers: answers.value
        });

        if (response.data.redirect) {
            window.location.href = response.data.redirect;
        }
    } catch (error) {
        console.error('Submit error:', error);
        alert('Error submitting examination.');
        isSubmitting.value = false;
        startTimer();
    }
};

const confirmSubmit = () => {
    if (confirm(`Submit your answers?`)) {
        submitQuiz();
    }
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
    if (props.savedAnswers) {
        answers.value = { ...props.savedAnswers };
    }
    startTimer();
});

onUnmounted(() => {
    if (timerInterval) clearInterval(timerInterval);
});
</script>

<template>
    <Head title="Taking Examination" />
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

                    <div class="bg-white rounded-lg shadow-md mb-6 p-6">
                        <div class="flex justify-between items-center mb-4">
                            <div>
                                <h3 class="text-lg font-semibold">
                                    Question {{ currentQuestion + 1 }} of {{ questions.length }}
                                </h3>
                                <p class="text-sm text-gray-500">
                                    {{ answeredCount }} of {{ questions.length }} answered
                                </p>
                            </div>
                            <div class="text-2xl font-bold text-red-600">
                                ⏱️ {{ formattedTime }}
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h3 class="text-xl font-bold mb-4">{{ questions[currentQuestion].question_text }}</h3>

                        <div v-if="currentPrompt.question_type === 'identification'" class="space-y-3">
                            <label class="block text-sm font-medium text-gray-700">Type your answer</label>
                            <input
                                :value="answers[currentPrompt.id] || ''"
                                type="text"
                                class="w-full rounded-lg border border-gray-300 px-4 py-3"
                                placeholder="Enter your answer"
                                @input="selectAnswer(currentPrompt.id, $event.target.value)"
                            >
                        </div>

                        <div v-else class="space-y-3">
                            <div v-for="option in ['A', 'B', 'C', 'D']" :key="option"
                                 v-show="questions[currentQuestion][`option_${option.toLowerCase()}`]"
                                 class="flex items-center p-3 border rounded-lg cursor-pointer hover:bg-gray-50"
                                 :class="{ 'border-green-500 bg-green-50': answers[questions[currentQuestion].id] === option }"
                                 @click="selectAnswer(questions[currentQuestion].id, option)">
                                <input type="radio" :checked="answers[questions[currentQuestion].id] === option" class="mr-3">
                                <label class="cursor-pointer flex-1">
                                    <strong>{{ option }}.</strong> {{ questions[currentQuestion][`option_${option.toLowerCase()}`] }}
                                </label>
                            </div>
                        </div>

                        <div class="flex justify-between mt-8">
                            <button @click="previousQuestion" :disabled="currentQuestion === 0"
                                    class="bg-gray-500 text-white px-6 py-2 rounded-lg disabled:opacity-50">
                                ← Previous
                            </button>
                            <button v-if="currentQuestion < questions.length - 1" @click="nextQuestion"
                                    class="bg-blue-600 text-white px-6 py-2 rounded-lg">
                                Next →
                            </button>
                            <button v-else @click="confirmSubmit"
                                    class="bg-green-600 text-white px-6 py-2 rounded-lg">
                                Submit
                            </button>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg shadow-md mt-6 p-6">
                        <h4 class="font-semibold mb-3">Question Navigator</h4>
                        <div class="flex flex-wrap gap-2">
                            <button v-for="(q, idx) in questions" :key="q.id"
                                @click="currentQuestion = idx"
                                class="w-10 h-10 rounded-lg font-bold"
                                :class="{
                                    'bg-blue-600 text-white': currentQuestion === idx,
                                    'bg-green-500 text-white': answers[q.id] && currentQuestion !== idx,
                                    'bg-gray-300': !answers[q.id] && currentQuestion !== idx
                                }">
                                {{ idx + 1 }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
