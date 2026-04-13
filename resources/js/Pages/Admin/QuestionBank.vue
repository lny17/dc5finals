<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

const props = defineProps({
    questions: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
    subjects: {
        type: Array,
        default: () => [],
    },
    topics: {
        type: Array,
        default: () => [],
    },
    quizzes: {
        type: Array,
        default: () => [],
    },
    examinations: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const editingId = ref(null);
const editForms = reactive({});

const questionTypes = [
    { value: 'multiple_choice', label: 'Multiple Choice' },
    { value: 'true_false', label: 'True / False' },
    { value: 'identification', label: 'Identification' },
];

const difficulties = [
    { value: 'easy', label: 'Easy' },
    { value: 'medium', label: 'Medium' },
    { value: 'hard', label: 'Hard' },
];

const createForm = useForm({
    quiz_id: '',
    examination_id: '',
    question_text: '',
    question_type: 'multiple_choice',
    option_a: '',
    option_b: '',
    option_c: '',
    option_d: '',
    correct_answer: 'A',
    correct_text_answer: '',
    points: 1,
    difficulty: 'medium',
    subject: '',
    topic: '',
});

const flashMessage = computed(() => page.props.flash?.success || page.props.flash?.error || '');
const flashType = computed(() => (page.props.flash?.error ? 'error' : 'success'));

const normalizeQuestion = (question) => ({
    quiz_id: question.quiz_id ?? '',
    examination_id: question.examination_id ?? '',
    question_text: question.question_text ?? '',
    question_type: question.question_type ?? 'multiple_choice',
    option_a: question.option_a ?? '',
    option_b: question.option_b ?? '',
    option_c: question.option_c ?? '',
    option_d: question.option_d ?? '',
    correct_answer: question.correct_answer ?? 'A',
    correct_text_answer: question.correct_text_answer ?? '',
    points: question.points ?? 1,
    difficulty: question.difficulty ?? 'medium',
    subject: question.subject ?? '',
    topic: question.topic ?? '',
});

const getEditForm = (question) => {
    if (!editForms[question.id]) {
        editForms[question.id] = useForm(normalizeQuestion(question));
    }

    return editForms[question.id];
};

const typeLabel = (type) => questionTypes.find((item) => item.value === type)?.label ?? type;

const isMultipleChoice = (form) => form.question_type === 'multiple_choice';
const isTrueFalse = (form) => form.question_type === 'true_false';
const isIdentification = (form) => form.question_type === 'identification';

const syncAssessmentTarget = (form, field) => {
    if (field === 'quiz_id' && form.quiz_id) {
        form.examination_id = '';
    }

    if (field === 'examination_id' && form.examination_id) {
        form.quiz_id = '';
    }
};

const prepareFormForSubmit = (form) => {
    if (form.question_type === 'true_false') {
        form.option_a = 'True';
        form.option_b = 'False';
        form.option_c = '';
        form.option_d = '';
        form.correct_text_answer = '';
    }

    if (form.question_type === 'identification') {
        form.option_a = '';
        form.option_b = '';
        form.option_c = '';
        form.option_d = '';
        form.correct_answer = '';
    }

    if (form.question_type === 'multiple_choice') {
        form.correct_text_answer = '';
    }
};

const createQuestion = () => {
    prepareFormForSubmit(createForm);

    createForm.post('/admin/question-bank', {
        preserveScroll: true,
        onSuccess: () => {
            createForm.reset();
            createForm.question_type = 'multiple_choice';
            createForm.correct_answer = 'A';
            createForm.points = 1;
            createForm.difficulty = 'medium';
        },
    });
};

const updateQuestion = (question) => {
    const form = getEditForm(question);
    prepareFormForSubmit(form);

    form.put(`/admin/question-bank/${question.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editingId.value = null;
        },
    });
};

const deleteQuestion = (question) => {
    if (!window.confirm('Delete this question?')) {
        return;
    }

    getEditForm(question).delete(`/admin/question-bank/${question.id}`, {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Question Bank" />

    <AuthenticatedLayout :full-width="true">
        <div class="min-h-screen bg-slate-50 px-6 py-8 md:px-8 lg:px-12 xl:px-16">
            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-[0.24em] text-slate-400">Question bank</p>
                    <h1 class="mt-2 text-3xl font-bold text-slate-900">Manage question types for quizzes and exams</h1>
                    <p class="mt-3 max-w-3xl text-sm leading-7 text-slate-600">
                        Create and maintain Multiple Choice, True/False, and Identification items, then assign them to either a quiz or an examination.
                    </p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <Link href="/admin/quizzes" class="rounded-2xl border px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-white">
                        Back to quizzes
                    </Link>
                    <Link href="/admin/examinations" class="rounded-2xl border px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-white">
                        Back to exams
                    </Link>
                </div>
            </div>

            <div
                v-if="flashMessage"
                class="mt-6 rounded-2xl border px-5 py-4 text-sm font-medium"
                :class="flashType === 'error' ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700'"
            >
                {{ flashMessage }}
            </div>

            <section class="mt-8 rounded-3xl border bg-white p-6 shadow-sm" style="border-color: #d9e6ee;">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-slate-400">New question</p>
                        <h2 class="mt-2 text-2xl font-bold text-slate-800">Add question</h2>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <span v-for="type in questionTypes" :key="type.value" class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                            {{ type.label }}
                        </span>
                    </div>
                </div>

                <form class="mt-6 grid gap-4 md:grid-cols-2" @submit.prevent="createQuestion">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">Assign to quiz</label>
                        <select v-model="createForm.quiz_id" class="w-full rounded-2xl border px-4 py-3 text-sm" @change="syncAssessmentTarget(createForm, 'quiz_id')">
                            <option value="">None</option>
                            <option v-for="quiz in quizzes" :key="quiz.id" :value="quiz.id">{{ quiz.title }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">Assign to exam</label>
                        <select v-model="createForm.examination_id" class="w-full rounded-2xl border px-4 py-3 text-sm" @change="syncAssessmentTarget(createForm, 'examination_id')">
                            <option value="">None</option>
                            <option v-for="exam in examinations" :key="exam.id" :value="exam.id">{{ exam.title }}</option>
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <label class="mb-2 block text-sm font-medium text-slate-700">Question text</label>
                        <textarea v-model="createForm.question_text" rows="3" class="w-full rounded-2xl border px-4 py-3 text-sm"></textarea>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">Question type</label>
                        <select v-model="createForm.question_type" class="w-full rounded-2xl border px-4 py-3 text-sm">
                            <option v-for="type in questionTypes" :key="type.value" :value="type.value">{{ type.label }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">Difficulty</label>
                        <select v-model="createForm.difficulty" class="w-full rounded-2xl border px-4 py-3 text-sm">
                            <option v-for="difficulty in difficulties" :key="difficulty.value" :value="difficulty.value">{{ difficulty.label }}</option>
                        </select>
                    </div>

                    <template v-if="isMultipleChoice(createForm)">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">Option A</label>
                            <input v-model="createForm.option_a" type="text" class="w-full rounded-2xl border px-4 py-3 text-sm" />
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">Option B</label>
                            <input v-model="createForm.option_b" type="text" class="w-full rounded-2xl border px-4 py-3 text-sm" />
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">Option C</label>
                            <input v-model="createForm.option_c" type="text" class="w-full rounded-2xl border px-4 py-3 text-sm" />
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">Option D</label>
                            <input v-model="createForm.option_d" type="text" class="w-full rounded-2xl border px-4 py-3 text-sm" />
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">Correct option</label>
                            <select v-model="createForm.correct_answer" class="w-full rounded-2xl border px-4 py-3 text-sm">
                                <option value="A">A</option>
                                <option value="B">B</option>
                                <option value="C">C</option>
                                <option value="D">D</option>
                            </select>
                        </div>
                    </template>

                    <template v-else-if="isTrueFalse(createForm)">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">Correct answer</label>
                            <select v-model="createForm.correct_answer" class="w-full rounded-2xl border px-4 py-3 text-sm">
                                <option value="A">True</option>
                                <option value="B">False</option>
                            </select>
                        </div>
                        <div class="rounded-2xl border bg-slate-50 px-4 py-3 text-sm text-slate-500">
                            True/False questions automatically save the options as True and False.
                        </div>
                    </template>

                    <template v-else>
                        <div class="md:col-span-2">
                            <label class="mb-2 block text-sm font-medium text-slate-700">Correct identification answer</label>
                            <input v-model="createForm.correct_text_answer" type="text" class="w-full rounded-2xl border px-4 py-3 text-sm" />
                        </div>
                    </template>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">Points</label>
                        <input v-model="createForm.points" type="number" min="1" max="20" class="w-full rounded-2xl border px-4 py-3 text-sm" />
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">Subject</label>
                        <input v-model="createForm.subject" type="text" list="subjects-list" class="w-full rounded-2xl border px-4 py-3 text-sm" />
                        <datalist id="subjects-list">
                            <option v-for="subject in subjects" :key="subject" :value="subject"></option>
                        </datalist>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">Topic</label>
                        <input v-model="createForm.topic" type="text" list="topics-list" class="w-full rounded-2xl border px-4 py-3 text-sm" />
                        <datalist id="topics-list">
                            <option v-for="topic in topics" :key="topic" :value="topic"></option>
                        </datalist>
                    </div>

                    <div class="md:col-span-2 flex justify-end">
                        <button type="submit" class="rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white" :disabled="createForm.processing">
                            {{ createForm.processing ? 'Saving...' : 'Add question' }}
                        </button>
                    </div>
                </form>
            </section>

            <section class="mt-8 rounded-3xl border bg-white p-6 shadow-sm" style="border-color: #d9e6ee;">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-slate-400">Stored questions</p>
                        <h2 class="mt-2 text-2xl font-bold text-slate-800">Question library</h2>
                    </div>
                    <span class="text-sm text-slate-500">{{ questions.length }} total</span>
                </div>

                <div v-if="questions.length === 0" class="mt-6 rounded-2xl border border-dashed border-slate-200 px-6 py-12 text-center text-sm text-slate-500">
                    No questions saved yet.
                </div>

                <div v-else class="mt-6 space-y-4">
                    <article
                        v-for="question in questions"
                        :key="question.id"
                        class="rounded-2xl border p-5"
                        style="border-color: #e2ebf1; background: linear-gradient(180deg, #ffffff 0%, #f9fcff 100%);"
                    >
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full bg-slate-900 px-3 py-1 text-xs font-semibold text-white">{{ typeLabel(question.question_type) }}</span>
                                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{{ question.difficulty }}</span>
                                    <span class="rounded-full bg-cyan-100 px-3 py-1 text-xs font-semibold text-cyan-700">{{ question.points }} pt{{ question.points === 1 ? '' : 's' }}</span>
                                </div>
                                <h3 class="mt-3 text-lg font-bold text-slate-800">{{ question.question_text }}</h3>
                                <p class="mt-2 text-sm text-slate-500">
                                    {{ question.quiz?.title || question.examination?.title || 'Unassigned' }}
                                </p>
                                <p class="mt-2 text-sm text-slate-600">
                                    Correct answer:
                                    <span class="font-semibold text-slate-800">
                                        {{ question.question_type === 'identification' ? question.correct_text_answer : question.answer_label }}
                                    </span>
                                </p>
                            </div>

                            <div class="flex flex-wrap gap-3">
                                <button type="button" class="rounded-2xl border px-4 py-2 text-sm font-semibold text-slate-700" @click="editingId = question.id">
                                    Edit
                                </button>
                                <button type="button" class="rounded-2xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white" @click="deleteQuestion(question)">
                                    Delete
                                </button>
                            </div>
                        </div>

                        <form
                            v-if="editingId === question.id"
                            class="mt-6 grid gap-4 border-t pt-6 md:grid-cols-2"
                            @submit.prevent="updateQuestion(question)"
                        >
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">Assign to quiz</label>
                                <select v-model="getEditForm(question).quiz_id" class="w-full rounded-2xl border px-4 py-3 text-sm" @change="syncAssessmentTarget(getEditForm(question), 'quiz_id')">
                                    <option value="">None</option>
                                    <option v-for="quiz in quizzes" :key="quiz.id" :value="quiz.id">{{ quiz.title }}</option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">Assign to exam</label>
                                <select v-model="getEditForm(question).examination_id" class="w-full rounded-2xl border px-4 py-3 text-sm" @change="syncAssessmentTarget(getEditForm(question), 'examination_id')">
                                    <option value="">None</option>
                                    <option v-for="exam in examinations" :key="exam.id" :value="exam.id">{{ exam.title }}</option>
                                </select>
                            </div>

                            <div class="md:col-span-2">
                                <label class="mb-2 block text-sm font-medium text-slate-700">Question text</label>
                                <textarea v-model="getEditForm(question).question_text" rows="3" class="w-full rounded-2xl border px-4 py-3 text-sm"></textarea>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">Question type</label>
                                <select v-model="getEditForm(question).question_type" class="w-full rounded-2xl border px-4 py-3 text-sm">
                                    <option v-for="type in questionTypes" :key="type.value" :value="type.value">{{ type.label }}</option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">Difficulty</label>
                                <select v-model="getEditForm(question).difficulty" class="w-full rounded-2xl border px-4 py-3 text-sm">
                                    <option v-for="difficulty in difficulties" :key="difficulty.value" :value="difficulty.value">{{ difficulty.label }}</option>
                                </select>
                            </div>

                            <template v-if="isMultipleChoice(getEditForm(question))">
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-slate-700">Option A</label>
                                    <input v-model="getEditForm(question).option_a" type="text" class="w-full rounded-2xl border px-4 py-3 text-sm" />
                                </div>
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-slate-700">Option B</label>
                                    <input v-model="getEditForm(question).option_b" type="text" class="w-full rounded-2xl border px-4 py-3 text-sm" />
                                </div>
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-slate-700">Option C</label>
                                    <input v-model="getEditForm(question).option_c" type="text" class="w-full rounded-2xl border px-4 py-3 text-sm" />
                                </div>
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-slate-700">Option D</label>
                                    <input v-model="getEditForm(question).option_d" type="text" class="w-full rounded-2xl border px-4 py-3 text-sm" />
                                </div>
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-slate-700">Correct option</label>
                                    <select v-model="getEditForm(question).correct_answer" class="w-full rounded-2xl border px-4 py-3 text-sm">
                                        <option value="A">A</option>
                                        <option value="B">B</option>
                                        <option value="C">C</option>
                                        <option value="D">D</option>
                                    </select>
                                </div>
                            </template>

                            <template v-else-if="isTrueFalse(getEditForm(question))">
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-slate-700">Correct answer</label>
                                    <select v-model="getEditForm(question).correct_answer" class="w-full rounded-2xl border px-4 py-3 text-sm">
                                        <option value="A">True</option>
                                        <option value="B">False</option>
                                    </select>
                                </div>
                                <div class="rounded-2xl border bg-slate-50 px-4 py-3 text-sm text-slate-500">
                                    True/False questions automatically keep the fixed True and False options.
                                </div>
                            </template>

                            <template v-else>
                                <div class="md:col-span-2">
                                    <label class="mb-2 block text-sm font-medium text-slate-700">Correct identification answer</label>
                                    <input v-model="getEditForm(question).correct_text_answer" type="text" class="w-full rounded-2xl border px-4 py-3 text-sm" />
                                </div>
                            </template>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">Points</label>
                                <input v-model="getEditForm(question).points" type="number" min="1" max="20" class="w-full rounded-2xl border px-4 py-3 text-sm" />
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">Subject</label>
                                <input v-model="getEditForm(question).subject" type="text" class="w-full rounded-2xl border px-4 py-3 text-sm" />
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">Topic</label>
                                <input v-model="getEditForm(question).topic" type="text" class="w-full rounded-2xl border px-4 py-3 text-sm" />
                            </div>

                            <div class="md:col-span-2 flex justify-end gap-3">
                                <button type="button" class="rounded-2xl border px-4 py-3 text-sm font-semibold text-slate-700" @click="editingId = null">
                                    Cancel
                                </button>
                                <button type="submit" class="rounded-2xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white" :disabled="getEditForm(question).processing">
                                    {{ getEditForm(question).processing ? 'Saving...' : 'Save changes' }}
                                </button>
                            </div>
                        </form>
                    </article>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
