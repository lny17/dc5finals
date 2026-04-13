<template>
    <Head title="Admin Examinations" />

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
                <!-- Header Section -->
                <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between mb-6">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-slate-400">Exam management</p>

                        <p class="mt-2 text-sm text-slate-500">Configure examination settings, select question types, and create questions directly.</p>
                    </div>
                    <button
                        @click="openCreateModal"
                        class="rounded-full px-5 py-2.5 text-sm font-semibold text-white transition hover:opacity-90"
                        style="background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);"
                    >
                        + Create Examination
                    </button>
                </div>

                <!-- Flash Message -->
                <Transition name="flash">
                    <div
                        v-if="flashMessage"
                        class="mb-6 flex items-center justify-between rounded-xl border px-5 py-4 text-sm font-medium"
                        :class="flashType === 'error' ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700'"
                    >
                        <span>{{ flashMessage }}</span>
                        <button @click="dismissFlash" class="ml-4 text-slate-400 hover:text-slate-600 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </Transition>

                <!-- Examinations List -->
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-xl font-bold text-slate-800">Examination List</h2>
                    <span class="text-sm text-slate-500">{{ examinations.length }} total</span>
                </div>

                <div v-if="examinations.length === 0" class="rounded-2xl border border-dashed border-slate-200 bg-white px-6 py-12 text-center">
                    <p class="text-slate-500">No examinations created yet.</p>
                    <button @click="openCreateModal" class="mt-4 font-medium hover:underline" style="color: #0f766e;">
                        Create your first examination
                    </button>
                </div>

                <div v-else class="grid gap-5 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    <article
                        v-for="examination in examinations"
                        :key="examination.id"
                        class="group flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-lg"
                    >
                        <div
                            class="relative overflow-hidden px-5 py-4 text-white"
                            style="background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);"
                        >
                            <div class="absolute -right-8 -top-8 h-20 w-20 rounded-full bg-white/5 blur-2xl"></div>
                            <div class="relative">
                                <div class="mb-2 flex items-center justify-between">
                                    <span class="text-xs uppercase tracking-wider text-cyan-200">Exam</span>
                                    <div class="flex gap-1">
                                        <span
                                            class="rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                            :class="examination.is_active ? 'bg-emerald-500/30 text-emerald-100' : 'bg-slate-500/30 text-slate-300'"
                                        >
                                            {{ examination.is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                        <span
                                            v-if="examination.is_proctored"
                                            class="rounded-full px-2 py-0.5 text-[10px] font-semibold bg-amber-500/30 text-amber-100"
                                        >
                                            Proctored
                                        </span>
                                    </div>
                                </div>
                                <h3 class="line-clamp-2 text-base font-bold leading-tight">{{ examination.title }}</h3>
                            </div>
                        </div>

                        <div class="flex flex-1 flex-col p-5">
                            <p class="line-clamp-2 text-sm text-slate-600">
                                {{ examination.description || 'No description provided.' }}
                            </p>

                            <div class="mt-4 space-y-2">
                                <div class="flex items-center justify-between text-sm">
                                    <span class="text-slate-500">Questions:</span>
                                    <span class="font-medium text-slate-700">{{ examination.total_questions }}</span>
                                </div>
                                <div class="flex items-center justify-between text-sm">
                                    <span class="text-slate-500">Passing:</span>
                                    <span class="font-medium text-slate-700">{{ examination.passing_score }}</span>
                                </div>
                                <div class="flex items-center justify-between text-sm">
                                    <span class="text-slate-500">Attempts:</span>
                                    <span class="font-medium text-slate-700">{{ examination.attempts_count || 0 }}</span>
                                </div>
                            </div>

                            <div class="mt-4 flex gap-2">
                                <button
                                    @click="editExamination(examination)"
                                    class="flex-1 rounded-full border border-slate-300 py-2 text-xs font-medium text-slate-700 transition hover:bg-slate-50"
                                >
                                    Edit
                                </button>

                                <button
                                    @click="deleteExamination(examination)"
                                    class="flex-1 rounded-full py-2 text-xs font-medium text-white transition hover:opacity-90"
                                    style="background: linear-gradient(135deg, #e11d48 0%, #be123c 100%);"
                                >
                                    Delete
                                </button>
                            </div>
                        </div>
                    </article>
                </div>
            </div>

            <!-- Create Examination Modal -->
            <div v-if="showCreateModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
                <div class="w-full max-w-5xl max-h-[90vh] overflow-y-auto rounded-3xl bg-white p-6 shadow-xl">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-2xl font-bold text-slate-800">Create New Examination</h2>
                        <button @click="closeCreateModal" class="rounded-full p-2 hover:bg-gray-100">
                            <svg class="w-6 h-6 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    <!-- Step Progress -->
                    <div class="mb-6">
                        <div class="flex items-center justify-between">
                            <div v-for="(step, index) in steps" :key="index" class="flex items-center">
                                <div
                                    class="flex items-center justify-center w-8 h-8 rounded-full text-sm font-semibold"
                                    :class="currentStep >= index ? 'text-white' : 'bg-gray-200 text-gray-500'"
                                    :style="currentStep >= index ? 'background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);' : ''"
                                >
                                    {{ index + 1 }}
                                </div>
                                <span class="ml-2 text-sm font-medium" :class="currentStep >= index ? 'text-slate-800' : 'text-gray-400'">{{ step }}</span>
                                <div v-if="index < steps.length - 1" class="w-12 md:w-24 h-0.5 mx-2" :class="currentStep > index ? 'bg-teal-600' : 'bg-gray-200'"></div>
                            </div>
                        </div>
                    </div>

                    <form @submit.prevent="handleSubmit">
                        <!-- STEP 1: Basic Information -->
                        <div v-show="currentStep === 0" class="space-y-4">
                            <h3 class="text-lg font-bold text-slate-800 mb-4">Basic Information</h3>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">Subject Name/Title <span class="text-rose-500">*</span></label>
                                <input v-model="createForm.title" type="text" placeholder="e.g., Mathematics Final Examination" class="w-full rounded-xl border px-4 py-3 text-sm" :class="errors.title ? 'border-rose-300' : ''" />
                                <p v-if="errors.title" class="mt-1 text-xs text-rose-500">{{ errors.title }}</p>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">Description</label>
                                <textarea v-model="createForm.description" rows="3" placeholder="Describe the examination purpose, coverage, etc." class="w-full rounded-xl border px-4 py-3 text-sm"></textarea>
                            </div>

                            <div>
                                <label class="mb-3 block text-sm font-medium text-slate-700">Question Types to Include <span class="text-rose-500">*</span></label>
                                <div class="flex flex-wrap gap-4">
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" v-model="createForm.question_types" value="multiple_choice" class="rounded border-slate-300" style="accent-color: #0f766e;" />
                                        <span class="text-sm">Multiple Choice</span>
                                    </label>
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" v-model="createForm.question_types" value="true_false" class="rounded border-slate-300" style="accent-color: #0f766e;" />
                                        <span class="text-sm">True / False</span>
                                    </label>
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" v-model="createForm.question_types" value="identification" class="rounded border-slate-300" style="accent-color: #0f766e;" />
                                        <span class="text-sm">Identification</span>
                                    </label>
                                </div>
                                <p v-if="errors.question_types" class="mt-1 text-xs text-rose-500">{{ errors.question_types }}</p>
                            </div>

                            <div v-if="createForm.question_types.length > 0" class="grid gap-4 md:grid-cols-3">
                                <div v-if="createForm.question_types.includes('multiple_choice')">
                                    <label class="mb-2 block text-sm font-medium text-slate-700">Number of Multiple Choice</label>
                                    <input v-model.number="createForm.questions_per_type.multiple_choice" type="number" min="0" max="100" class="w-full rounded-xl border px-4 py-3 text-sm" />
                                </div>
                                <div v-if="createForm.question_types.includes('true_false')">
                                    <label class="mb-2 block text-sm font-medium text-slate-700">Number of True/False</label>
                                    <input v-model.number="createForm.questions_per_type.true_false" type="number" min="0" max="100" class="w-full rounded-xl border px-4 py-3 text-sm" />
                                </div>
                                <div v-if="createForm.question_types.includes('identification')">
                                    <label class="mb-2 block text-sm font-medium text-slate-700">Number of Identification</label>
                                    <input v-model.number="createForm.questions_per_type.identification" type="number" min="0" max="100" class="w-full rounded-xl border px-4 py-3 text-sm" />
                                </div>
                            </div>

                            <div class="rounded-xl bg-slate-50 p-4">
                                <p class="text-sm text-slate-600">Total Questions Planned: <span class="font-bold text-slate-800">{{ totalPlannedQuestions }}</span></p>
                            </div>

                            <div class="grid gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-slate-700">Passing Score <span class="text-rose-500">*</span></label>
                                    <input v-model.number="createForm.passing_score" type="number" min="1" :max="totalPlannedQuestions" class="w-full rounded-xl border px-4 py-3 text-sm" />
                                    <p v-if="errors.passing_score" class="mt-1 text-xs text-rose-500">{{ errors.passing_score }}</p>
                                </div>
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-slate-700">Maximum Attempts <span class="text-rose-500">*</span></label>
                                    <input v-model.number="createForm.max_attempts" type="number" min="1" max="10" class="w-full rounded-xl border px-4 py-3 text-sm" />
                                </div>
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-slate-700">Start Date <span class="text-rose-500">*</span></label>
                                    <input v-model="createForm.start_date" type="datetime-local" class="w-full rounded-xl border px-4 py-3 text-sm" />
                                </div>
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-slate-700">End Date <span class="text-rose-500">*</span></label>
                                    <input v-model="createForm.end_date" type="datetime-local" class="w-full rounded-xl border px-4 py-3 text-sm" />
                                </div>
                            </div>
                            <p v-if="errors.dates" class="mt-1 text-xs text-rose-500">{{ errors.dates }}</p>

                            <div class="flex flex-wrap gap-6">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" v-model="createForm.is_proctored" class="rounded border-slate-300" style="accent-color: #0f766e;" />
                                    <span class="text-sm">Enable proctoring</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" v-model="createForm.is_active" class="rounded border-slate-300" style="accent-color: #0f766e;" />
                                    <span class="text-sm">Active and visible to students</span>
                                </label>
                            </div>
                        </div>

                        <!-- STEP 2: Create Questions -->
                        <div v-show="currentStep === 1" class="space-y-4">
                            <div class="flex items-center justify-between mb-4">
                                <div>
                                    <h3 class="text-lg font-bold text-slate-800">Create Questions for {{ createForm.title }}</h3>
                                    <p class="text-sm text-slate-600 mt-1">Subject: {{ createForm.title }}</p>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm text-slate-600">Progress: {{ createdQuestions.length }} / {{ totalPlannedQuestions }} questions</div>
                                    <div class="w-48 h-2 bg-gray-200 rounded-full mt-2">
                                        <div class="h-2 rounded-full transition-all" style="background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);" :style="{ width: `${(createdQuestions.length / totalPlannedQuestions) * 100}%` }"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-3 gap-3 mb-4">
                                <div v-if="createForm.question_types.includes('multiple_choice')" class="rounded-xl border p-3 bg-white">
                                    <div class="text-xs text-slate-500">Multiple Choice</div>
                                    <div class="text-2xl font-bold" style="color: #0f766e;">{{ getQuestionsByType('multiple_choice').length }}<span class="text-sm font-normal text-slate-500">/{{ createForm.questions_per_type.multiple_choice }}</span></div>
                                </div>
                                <div v-if="createForm.question_types.includes('true_false')" class="rounded-xl border p-3 bg-white">
                                    <div class="text-xs text-slate-500">True/False</div>
                                    <div class="text-2xl font-bold" style="color: #0f766e;">{{ getQuestionsByType('true_false').length }}<span class="text-sm font-normal text-slate-500">/{{ createForm.questions_per_type.true_false }}</span></div>
                                </div>
                                <div v-if="createForm.question_types.includes('identification')" class="rounded-xl border p-3 bg-white">
                                    <div class="text-xs text-slate-500">Identification</div>
                                    <div class="text-2xl font-bold" style="color: #0f766e;">{{ getQuestionsByType('identification').length }}<span class="text-sm font-normal text-slate-500">/{{ createForm.questions_per_type.identification }}</span></div>
                                </div>
                            </div>

                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                                <p class="text-sm text-slate-700">Add all planned questions before moving to Review.</p>
                                <p class="mt-1 text-xs text-slate-500">You currently have {{ createdQuestions.length }} of {{ totalPlannedQuestions }} required questions.</p>
                            </div>

                            <div v-if="validationErrors.length > 0" class="rounded-xl border border-rose-200 bg-rose-50 p-4">
                                <h4 class="font-semibold text-rose-800 mb-2">Review is still locked</h4>
                                <ul class="list-disc list-inside text-sm text-rose-700">
                                    <li v-for="(error, index) in validationErrors" :key="`step2-${index}`">{{ error }}</li>
                                </ul>
                            </div>

                            <!-- Question Creation Form -->
                            <div class="rounded-2xl border-2 p-5 bg-gradient-to-br from-white to-slate-50" style="border-color: #0f766e40;">
                                <div class="flex items-center gap-2 mb-4">
                                    <span class="text-lg">📝</span>
                                    <h4 class="font-semibold text-slate-800">{{ editingIndex >= 0 ? 'Edit Question' : 'Add New Question' }}</h4>
                                    <span v-if="editingIndex >= 0" class="text-xs bg-amber-100 text-amber-700 px-2 py-1 rounded-full ml-2">Editing question #{{ editingIndex + 1 }}</span>
                                </div>

                                <div class="space-y-4">
                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-slate-700">Question Type</label>
                                        <div class="flex gap-2">
                                            <button type="button" v-if="createForm.question_types.includes('multiple_choice')" @click="currentQuestion.type = 'multiple_choice'" class="flex-1 px-4 py-2 rounded-xl text-sm font-medium transition" :class="currentQuestion.type === 'multiple_choice' ? 'text-white' : 'bg-white border border-slate-300 text-slate-700 hover:bg-slate-50'" :style="currentQuestion.type === 'multiple_choice' ? 'background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);' : ''">Multiple Choice</button>
                                            <button type="button" v-if="createForm.question_types.includes('true_false')" @click="currentQuestion.type = 'true_false'" class="flex-1 px-4 py-2 rounded-xl text-sm font-medium transition" :class="currentQuestion.type === 'true_false' ? 'text-white' : 'bg-white border border-slate-300 text-slate-700 hover:bg-slate-50'" :style="currentQuestion.type === 'true_false' ? 'background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);' : ''">True / False</button>
                                            <button type="button" v-if="createForm.question_types.includes('identification')" @click="currentQuestion.type = 'identification'" class="flex-1 px-4 py-2 rounded-xl text-sm font-medium transition" :class="currentQuestion.type === 'identification' ? 'text-white' : 'bg-white border border-slate-300 text-slate-700 hover:bg-slate-50'" :style="currentQuestion.type === 'identification' ? 'background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);' : ''">Identification</button>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-slate-700">Question <span class="text-rose-500">*</span></label>
                                        <textarea v-model="currentQuestion.text" rows="3" placeholder="Enter your question here..." class="w-full rounded-xl border px-4 py-3 text-sm focus:ring-2" style="--tw-ring-color: #0f766e40;"></textarea>
                                    </div>

                                    <div v-if="currentQuestion.type === 'multiple_choice'" class="space-y-3">
                                        <label class="block text-sm font-medium text-slate-700">Options</label>
                                        <div class="space-y-2">
                                            <div v-for="opt in ['a','b','c','d']" :key="opt" class="flex items-center gap-3">
                                                <span class="w-8 h-8 rounded-full bg-slate-100 text-slate-700 flex items-center justify-center font-bold text-sm">{{ opt.toUpperCase() }}</span>
                                                <input v-model="currentQuestion.options[opt]" type="text" :placeholder="`Option ${opt.toUpperCase()}`" class="flex-1 rounded-xl border px-4 py-2 text-sm" />
                                            </div>
                                        </div>
                                        <div>
                                            <label class="mb-2 block text-sm font-medium text-slate-700">Correct Answer</label>
                                            <div class="flex gap-2">
                                                <button v-for="opt in ['A','B','C','D']" :key="opt" type="button" @click="currentQuestion.correctAnswer = opt" class="flex-1 px-4 py-2 rounded-xl text-sm font-medium transition" :class="currentQuestion.correctAnswer === opt ? 'bg-emerald-600 text-white' : 'bg-white border border-slate-300 text-slate-700'">{{ opt }}</button>
                                            </div>
                                        </div>
                                    </div>

                                    <div v-if="currentQuestion.type === 'true_false'">
                                        <label class="mb-3 block text-sm font-medium text-slate-700">Correct Answer</label>
                                        <div class="flex gap-3">
                                            <button type="button" @click="currentQuestion.correctAnswer = 'true'" class="flex-1 px-4 py-3 rounded-xl text-sm font-medium transition" :class="currentQuestion.correctAnswer === 'true' ? 'bg-emerald-600 text-white' : 'bg-white border border-slate-300 text-slate-700 hover:bg-slate-50'">✓ True</button>
                                            <button type="button" @click="currentQuestion.correctAnswer = 'false'" class="flex-1 px-4 py-3 rounded-xl text-sm font-medium transition" :class="currentQuestion.correctAnswer === 'false' ? 'bg-emerald-600 text-white' : 'bg-white border border-slate-300 text-slate-700 hover:bg-slate-50'">✗ False</button>
                                        </div>
                                    </div>

                                    <div v-if="currentQuestion.type === 'identification'">
                                        <label class="mb-2 block text-sm font-medium text-slate-700">Correct Answer <span class="text-rose-500">*</span></label>
                                        <input v-model="currentQuestion.correctAnswer" type="text" placeholder="Enter the correct answer" class="w-full rounded-xl border px-4 py-3 text-sm" />
                                        <p class="mt-1 text-xs text-slate-500">Students must type this exact answer (case-insensitive)</p>
                                    </div>

                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-slate-700">Points <span class="text-rose-500">*</span></label>
                                        <select v-model.number="currentQuestion.points" class="w-full rounded-xl border px-4 py-3 text-sm">
                                            <option :value="1">1 point</option><option :value="2">2 points</option><option :value="3">3 points</option><option :value="4">4 points</option><option :value="5">5 points</option>
                                        </select>
                                    </div>

                                    <div class="flex gap-3 pt-2">
                                        <button type="button" @click="previewQuestion" class="flex-1 rounded-xl border-2 px-4 py-3 text-sm font-semibold transition hover:bg-slate-50" style="border-color: #0f766e; color: #0f766e;">👁️ Preview</button>
                                        <button type="button" @click="addQuestion" class="flex-1 rounded-xl px-4 py-3 text-sm font-semibold text-white transition hover:opacity-90" style="background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);">{{ editingIndex >= 0 ? '✓ Update' : '➕ Add' }}</button>
                                        <button v-if="editingIndex >= 0" type="button" @click="cancelEdit" class="rounded-xl border border-slate-300 px-4 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</button>
                                    </div>
                                </div>
                            </div>

                            <!-- Created Questions List -->
                            <div v-if="createdQuestions.length > 0" class="space-y-3">
                                <div class="flex items-center justify-between"><h4 class="font-semibold text-slate-800">Created Questions</h4><span class="text-xs text-slate-500">{{ createdQuestions.length }} questions</span></div>
                                <div class="space-y-2 max-h-96 overflow-y-auto">
                                    <div v-for="(question, index) in createdQuestions" :key="index" class="rounded-xl border bg-white p-4 hover:shadow-md transition">
                                        <div class="flex items-start gap-3">
                                            <div class="flex-1">
                                                <div class="flex items-center gap-2 mb-2">
                                                    <span class="text-xs font-medium px-2 py-1 rounded-full" :class="{'bg-blue-100 text-blue-700': question.type === 'multiple_choice', 'bg-purple-100 text-purple-700': question.type === 'true_false', 'bg-amber-100 text-amber-700': question.type === 'identification'}">{{ getTypeLabel(question.type) }}</span>
                                                    <span class="text-xs px-2 py-1 rounded-full bg-slate-100 text-slate-700">{{ question.points }} {{ question.points === 1 ? 'point' : 'points' }}</span>
                                                </div>
                                                <p class="text-sm font-medium text-slate-800 mb-2">{{ index + 1 }}. {{ question.text }}</p>
                                                <div v-if="question.type === 'multiple_choice'" class="text-xs text-slate-600 space-y-0.5">
                                                    <div>A. {{ question.options.a }}</div><div>B. {{ question.options.b }}</div><div>C. {{ question.options.c }}</div><div>D. {{ question.options.d }}</div>
                                                    <div class="text-emerald-600 mt-1">✓ Correct: {{ question.correctAnswer }}</div>
                                                </div>
                                                <div v-else-if="question.type === 'true_false'" class="text-xs text-emerald-600">✓ Correct: {{ question.correctAnswer === 'true' ? 'True' : 'False' }}</div>
                                                <div v-else class="text-xs text-emerald-600">✓ Correct: {{ question.correctAnswer }}</div>
                                            </div>
                                            <div class="flex gap-1">
                                                <button type="button" @click="editQuestion(index)" class="p-2 text-slate-400 hover:text-slate-700 hover:bg-slate-50 rounded-lg" title="Edit"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg></button>
                                                <button type="button" @click="removeQuestion(index)" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg" title="Delete"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div v-else class="rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50 p-12 text-center">
                                <div class="text-4xl mb-3">📋</div><h4 class="text-lg font-medium text-slate-700 mb-1">No questions yet</h4><p class="text-sm text-slate-500">Start adding questions for your examination</p>
                            </div>
                        </div>

                        <!-- Preview Modal -->
                        <div v-if="showPreview" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
                            <div class="w-full max-w-lg rounded-2xl bg-white p-6">
                                <div class="flex items-center justify-between mb-4"><h3 class="text-lg font-bold text-slate-800">Question Preview</h3><button @click="showPreview = false" class="p-1 hover:bg-gray-100 rounded-full"><svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button></div>
                                <div class="space-y-4">
                                    <div class="flex items-center gap-2"><span class="text-xs font-medium px-2 py-1 rounded-full" :class="{'bg-blue-100 text-blue-700': previewQuestionData.type === 'multiple_choice', 'bg-purple-100 text-purple-700': previewQuestionData.type === 'true_false', 'bg-amber-100 text-amber-700': previewQuestionData.type === 'identification'}">{{ getTypeLabel(previewQuestionData.type) }}</span><span class="text-xs text-slate-500">{{ previewQuestionData.points }} points</span></div>
                                    <p class="text-base font-medium text-slate-800">{{ previewQuestionData.text }}</p>
                                    <div v-if="previewQuestionData.type === 'multiple_choice'" class="space-y-2">
                                        <div class="p-3 rounded-lg border hover:bg-gray-50 cursor-pointer">A. {{ previewQuestionData.options.a }}</div>
                                        <div class="p-3 rounded-lg border hover:bg-gray-50 cursor-pointer">B. {{ previewQuestionData.options.b }}</div>
                                        <div class="p-3 rounded-lg border hover:bg-gray-50 cursor-pointer">C. {{ previewQuestionData.options.c }}</div>
                                        <div class="p-3 rounded-lg border hover:bg-gray-50 cursor-pointer">D. {{ previewQuestionData.options.d }}</div>
                                    </div>
                                    <div v-else-if="previewQuestionData.type === 'true_false'" class="space-y-2"><div class="p-3 rounded-lg border hover:bg-gray-50 cursor-pointer">True</div><div class="p-3 rounded-lg border hover:bg-gray-50 cursor-pointer">False</div></div>
                                    <div v-else><input type="text" placeholder="Type your answer here..." class="w-full rounded-xl border px-4 py-3 text-sm bg-gray-50" disabled /></div>
                                    <div class="mt-4 p-3 rounded-lg bg-emerald-50 border border-emerald-200">
                                        <p class="text-sm font-medium text-emerald-800">✓ Correct Answer: <span v-if="previewQuestionData.type === 'multiple_choice'">Option {{ previewQuestionData.correctAnswer }}</span><span v-else-if="previewQuestionData.type === 'true_false'">{{ previewQuestionData.correctAnswer === 'true' ? 'True' : 'False' }}</span><span v-else>{{ previewQuestionData.correctAnswer }}</span></p>
                                    </div>
                                </div>
                                <button @click="showPreview = false" class="mt-6 w-full rounded-xl px-4 py-3 text-sm font-medium text-white transition hover:opacity-90" style="background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);">Close Preview</button>
                            </div>
                        </div>

                        <!-- STEP 3: Review -->
                        <div v-show="currentStep === 2" class="space-y-4">
                            <h3 class="text-lg font-bold text-slate-800 mb-4">Review Examination</h3>
                            <div class="rounded-xl border p-4 bg-slate-50">
                                <h4 class="font-semibold text-slate-800 mb-2">Basic Information</h4>
                                <dl class="space-y-2 text-sm">
                                    <div class="flex justify-between"><dt class="text-slate-600">Subject/Title:</dt><dd class="font-medium text-slate-800">{{ createForm.title }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-slate-600">Passing Score:</dt><dd class="font-medium text-slate-800">{{ createForm.passing_score }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-slate-600">Max Attempts:</dt><dd class="font-medium text-slate-800">{{ createForm.max_attempts }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-slate-600">Question Types:</dt><dd class="font-medium text-slate-800">{{ createForm.question_types.map(t => getTypeLabel(t)).join(', ') }}</dd></div>
                                </dl>
                            </div>
                            <div class="rounded-xl border p-4 bg-slate-50">
                                <h4 class="font-semibold text-slate-800 mb-2">Questions Summary</h4>
                                <p class="text-sm text-slate-600">Total Questions: {{ createdQuestions.length }}</p>
                                <div class="mt-2 space-y-1 text-sm">
                                    <div v-if="getQuestionsByType('multiple_choice').length > 0">Multiple Choice: {{ getQuestionsByType('multiple_choice').length }}</div>
                                    <div v-if="getQuestionsByType('true_false').length > 0">True/False: {{ getQuestionsByType('true_false').length }}</div>
                                    <div v-if="getQuestionsByType('identification').length > 0">Identification: {{ getQuestionsByType('identification').length }}</div>
                                </div>
                            </div>
                            <div v-if="validationErrors.length > 0" class="rounded-xl border border-rose-200 bg-rose-50 p-4">
                                <h4 class="font-semibold text-rose-800 mb-2">Please fix the following:</h4>
                                <ul class="list-disc list-inside text-sm text-rose-700"><li v-for="(error, index) in validationErrors" :key="index">{{ error }}</li></ul>
                            </div>
                        </div>

                        <!-- Navigation -->
                        <div class="flex justify-between mt-6">
                            <button type="button" @click="prevStep" v-if="currentStep > 0" class="rounded-full border px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-gray-50">← Previous</button>
                            <div v-else></div>
                            <div class="flex gap-3">
                                <button type="button" @click="closeCreateModal" class="rounded-full border px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-gray-50">Cancel</button>
                                <button type="button" @click="nextStep" v-if="currentStep < steps.length - 1" class="rounded-full px-5 py-2.5 text-sm font-semibold text-white hover:opacity-90" style="background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);">Next →</button>
                                <button type="submit" v-if="currentStep === steps.length - 1" :disabled="!isFormValid || createForm.processing" class="rounded-full px-5 py-2.5 text-sm font-semibold text-white disabled:opacity-50" style="background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);">{{ createForm.processing ? 'Creating...' : 'Create Examination' }}</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Edit Examination Modal -->
            <div v-if="showEditModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
                <div class="w-full max-w-3xl max-h-[90vh] overflow-y-auto rounded-3xl bg-white p-6 shadow-xl">
                    <div class="mb-6 flex items-center justify-between">
                        <h2 class="text-2xl font-bold text-slate-800">Edit Examination</h2>
                        <button @click="closeEditModal" class="rounded-full p-2 hover:bg-gray-100"><svg class="h-6 w-6 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
                    </div>
                    <form @submit.prevent="handleEditSubmit" class="space-y-4">
                        <div><label class="mb-2 block text-sm font-medium text-slate-700">Subject Name/Title <span class="text-rose-500">*</span></label><input v-model="editForm.title" type="text" class="w-full rounded-xl border px-4 py-3 text-sm" /><p v-if="editForm.errors.title" class="mt-1 text-xs text-rose-500">{{ editForm.errors.title }}</p></div>
                        <div><label class="mb-2 block text-sm font-medium text-slate-700">Description</label><textarea v-model="editForm.description" rows="3" class="w-full rounded-xl border px-4 py-3 text-sm"></textarea></div>
                        <div class="grid gap-4 md:grid-cols-2">
                            <div><label class="mb-2 block text-sm font-medium text-slate-700">Passing Score</label><input v-model.number="editForm.passing_score" type="number" min="1" :max="editForm.total_questions || 1" class="w-full rounded-xl border px-4 py-3 text-sm" /></div>
                            <div><label class="mb-2 block text-sm font-medium text-slate-700">Total Questions</label><input v-model.number="editForm.total_questions" type="number" min="1" class="w-full rounded-xl border px-4 py-3 text-sm" /></div>
                            <div><label class="mb-2 block text-sm font-medium text-slate-700">Maximum Attempts</label><input v-model.number="editForm.max_attempts" type="number" min="1" max="10" class="w-full rounded-xl border px-4 py-3 text-sm" /></div>
                            <div><label class="mb-2 block text-sm font-medium text-slate-700">Start Date</label><input v-model="editForm.start_date" type="datetime-local" class="w-full rounded-xl border px-4 py-3 text-sm" /></div>
                            <div><label class="mb-2 block text-sm font-medium text-slate-700">End Date</label><input v-model="editForm.end_date" type="datetime-local" class="w-full rounded-xl border px-4 py-3 text-sm" /></div>
                        </div>
                        <div class="flex flex-wrap gap-6">
                            <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" v-model="editForm.is_proctored" class="rounded border-slate-300" style="accent-color: #0f766e;" /><span class="text-sm">Enable proctoring</span></label>
                            <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" v-model="editForm.is_active" class="rounded border-slate-300" style="accent-color: #0f766e;" /><span class="text-sm">Active and visible to students</span></label>
                        </div>
                        <div class="flex justify-end gap-3 pt-2">
                            <button type="button" @click="closeEditModal" class="rounded-full border px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-gray-50">Cancel</button>
                            <button type="submit" :disabled="editForm.processing" class="rounded-full px-5 py-2.5 text-sm font-semibold text-white disabled:opacity-50 hover:opacity-90" style="background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);">{{ editForm.processing ? 'Saving...' : 'Save Changes' }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch, onUnmounted } from 'vue';
import axios from 'axios';

const props = defineProps({
    examinations: { type: Array, default: () => [] },
    questionBank: { type: Array, default: () => [] },
    subjects: { type: Array, default: () => [] },
    topics: { type: Array, default: () => [] },
});

const page = usePage();
const showCreateModal = ref(false);
const showEditModal = ref(false);
const editingExaminationId = ref(null);
const currentStep = ref(0);
const steps = ['Basic Info', 'Create Questions', 'Review'];
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

// Flash message with auto-dismiss
const flashMessage = ref(page.props.flash?.success || page.props.flash?.error || '');
const flashType = ref(page.props.flash?.error ? 'error' : 'success');
let flashTimeout = null;

watch(() => page.props.flash, (newFlash) => {
    if (newFlash?.success || newFlash?.error) {
        flashMessage.value = newFlash.success || newFlash.error || '';
        flashType.value = newFlash.error ? 'error' : 'success';
        if (flashTimeout) clearTimeout(flashTimeout);
        flashTimeout = setTimeout(() => { flashMessage.value = ''; }, 5000);
    }
}, { deep: true, immediate: true });

onUnmounted(() => { if (flashTimeout) clearTimeout(flashTimeout); });

const dismissFlash = () => { flashMessage.value = ''; if (flashTimeout) clearTimeout(flashTimeout); };

const getDefaultPassingScore = (totalQuestions) => {
    if (!Number.isFinite(totalQuestions) || totalQuestions <= 0) return 1;
    return Math.max(1, Math.ceil(totalQuestions * 0.6));
};

const createForm = useForm({
    _token: csrfToken, title: '', description: '', duration_minutes: 60,
    passing_score: getDefaultPassingScore(10), max_attempts: 1, start_date: '', end_date: '',
    is_proctored: false, is_active: true, question_types: ['multiple_choice'],
    questions_per_type: { multiple_choice: 10, true_false: 5, identification: 5 },
    total_questions: 0, selected_question_ids: [], questions: [],
});

const editForm = useForm({
    _token: csrfToken, title: '', description: '', duration_minutes: 60,
    total_questions: 1, passing_score: 1, start_date: '', end_date: '',
    max_attempts: 1, is_proctored: false, is_active: true,
});

const currentQuestion = ref({ type: 'multiple_choice', text: '', options: { a: '', b: '', c: '', d: '' }, correctAnswer: 'A', points: 1 });
const createdQuestions = ref([]);
const showPreview = ref(false);
const previewQuestionData = ref({});
const editingIndex = ref(-1);
const errors = ref({});
const validationErrors = ref([]);

const totalPlannedQuestions = computed(() => {
    let total = 0;
    if (createForm.question_types.includes('multiple_choice')) total += createForm.questions_per_type.multiple_choice || 0;
    if (createForm.question_types.includes('true_false')) total += createForm.questions_per_type.true_false || 0;
    if (createForm.question_types.includes('identification')) total += createForm.questions_per_type.identification || 0;
    return total;
});

const isFormValid = computed(() => createForm.title.trim() !== '' && createForm.question_types.length > 0 && createdQuestions.value.length > 0 && validationErrors.value.length === 0);

const getTypeLabel = (type) => ({ multiple_choice: 'Multiple Choice', true_false: 'True/False', identification: 'Identification' }[type] || type);
const getQuestionsByType = (type) => createdQuestions.value.filter(q => q.type === type);

const validateStep = (step) => {
    errors.value = {};
    if (step === 0) {
        if (!createForm.title.trim()) errors.value.title = 'Subject/Title is required';
        if (createForm.question_types.length === 0) errors.value.question_types = 'Select at least one question type';
        if (totalPlannedQuestions.value <= 0) errors.value.question_types = 'Plan at least one question before continuing';
        if (createForm.passing_score > totalPlannedQuestions.value) errors.value.passing_score = 'Passing score cannot exceed total questions';
        if (createForm.passing_score < 1) errors.value.passing_score = 'Passing score must be at least 1';
        if (!createForm.start_date || !createForm.end_date) errors.value.dates = 'Start and end dates are required';
        if (createForm.start_date && createForm.end_date && createForm.start_date >= createForm.end_date) errors.value.dates = 'End date must be after start date';
    }
    return Object.keys(errors.value).length === 0;
};

const validateQuestions = () => {
    validationErrors.value = [];
    const mcCount = getQuestionsByType('multiple_choice').length;
    const tfCount = getQuestionsByType('true_false').length;
    const idCount = getQuestionsByType('identification').length;
    if (createForm.question_types.includes('multiple_choice') && mcCount < createForm.questions_per_type.multiple_choice) validationErrors.value.push(`Need ${createForm.questions_per_type.multiple_choice - mcCount} more Multiple Choice questions`);
    if (createForm.question_types.includes('true_false') && tfCount < createForm.questions_per_type.true_false) validationErrors.value.push(`Need ${createForm.questions_per_type.true_false - tfCount} more True/False questions`);
    if (createForm.question_types.includes('identification') && idCount < createForm.questions_per_type.identification) validationErrors.value.push(`Need ${createForm.questions_per_type.identification - idCount} more Identification questions`);
    return validationErrors.value.length === 0;
};

const syncQuestionValidation = () => { if (currentStep.value >= 1) validateQuestions(); };

const validateCurrentQuestion = () => {
    if (!currentQuestion.value.text.trim()) { alert('Please enter the question text'); return false; }
    if (currentQuestion.value.type === 'multiple_choice') {
        if (!currentQuestion.value.options.a || !currentQuestion.value.options.b || !currentQuestion.value.options.c || !currentQuestion.value.options.d) {
            alert('Please fill in all options for multiple choice question'); return false;
        }
    }
    if (currentQuestion.value.type === 'identification' && !currentQuestion.value.correctAnswer) { alert('Please enter the correct answer for identification question'); return false; }
    return true;
};

const addQuestion = () => {
    if (!validateCurrentQuestion()) return;
    const questionData = { type: currentQuestion.value.type, text: currentQuestion.value.text, options: { ...currentQuestion.value.options }, correctAnswer: currentQuestion.value.correctAnswer, points: currentQuestion.value.points, subject: createForm.title };
    if (editingIndex.value >= 0) { createdQuestions.value[editingIndex.value] = questionData; editingIndex.value = -1; }
    else { createdQuestions.value.push(questionData); }
    syncQuestionValidation(); resetCurrentQuestion();
};

const editQuestion = (index) => {
    const question = createdQuestions.value[index];
    currentQuestion.value = { type: question.type, text: question.text, options: { ...question.options }, correctAnswer: question.correctAnswer, points: question.points };
    editingIndex.value = index;
};

const removeQuestion = (index) => { createdQuestions.value.splice(index, 1); syncQuestionValidation(); };
const cancelEdit = () => { resetCurrentQuestion(); editingIndex.value = -1; };

const resetCurrentQuestion = () => {
    currentQuestion.value = {
        type: createForm.question_types[0] || 'multiple_choice', text: '', options: { a: '', b: '', c: '', d: '' },
        correctAnswer: createForm.question_types[0] === 'multiple_choice' ? 'A' : createForm.question_types[0] === 'true_false' ? 'true' : '', points: 1,
    };
};

const previewQuestion = () => {
    if (!validateCurrentQuestion()) return;
    previewQuestionData.value = { type: currentQuestion.value.type, text: currentQuestion.value.text, options: { ...currentQuestion.value.options }, correctAnswer: currentQuestion.value.correctAnswer, points: currentQuestion.value.points };
    showPreview.value = true;
};

const nextStep = () => { if (validateStep(currentStep.value)) { if (currentStep.value === 1 && !validateQuestions()) return; currentStep.value++; } };
const prevStep = () => { currentStep.value--; };

const openCreateModal = () => {
    showCreateModal.value = true; currentStep.value = 0; createdQuestions.value = [];
    const now = new Date(); const nextWeek = new Date(now.getTime() + 7 * 24 * 60 * 60 * 1000);
    createForm.start_date = now.toISOString().slice(0, 16); createForm.end_date = nextWeek.toISOString().slice(0, 16);
    createForm.passing_score = getDefaultPassingScore(totalPlannedQuestions.value);
    resetCurrentQuestion();
};

const closeCreateModal = () => {
    showCreateModal.value = false; createForm.reset(); createForm.question_types = ['multiple_choice'];
    createdQuestions.value = []; errors.value = {}; validationErrors.value = [];
};

const formatForDateTimeLocal = (value) => {
    if (!value) return '';
    const date = new Date(value); if (Number.isNaN(date.getTime())) return '';
    const offset = date.getTimezoneOffset(); const localDate = new Date(date.getTime() - offset * 60 * 1000);
    return localDate.toISOString().slice(0, 16);
};

const closeEditModal = () => { showEditModal.value = false; editingExaminationId.value = null; editForm.reset(); editForm.clearErrors(); };

const handleSubmit = () => {
    if (!validateStep(2)) return; if (!validateQuestions()) return;
    createForm._token = csrfToken;
    createForm.questions = createdQuestions.value.map(q => ({ type: q.type, text: q.text, options: { ...q.options }, correctAnswer: q.correctAnswer, points: q.points }));
    createForm.total_questions = createdQuestions.value.length; createForm.selected_question_ids = [];
    createForm.post('/admin/examinations', { preserveScroll: true, onSuccess: () => closeCreateModal() });
};

const editExamination = (examination) => {
    editingExaminationId.value = examination.id; editForm._token = csrfToken;
    editForm.title = examination.title ?? ''; editForm.description = examination.description ?? '';
    editForm.duration_minutes = examination.duration_minutes ?? 60; editForm.total_questions = examination.total_questions ?? 1;
    editForm.passing_score = examination.passing_score ?? 1; editForm.start_date = formatForDateTimeLocal(examination.start_date);
    editForm.end_date = formatForDateTimeLocal(examination.end_date); editForm.max_attempts = examination.max_attempts ?? 1;
    editForm.is_proctored = Boolean(examination.is_proctored); editForm.is_active = Boolean(examination.is_active);
    editForm.clearErrors(); showEditModal.value = true;
};

const handleEditSubmit = () => {
    if (!editingExaminationId.value) return;
    editForm.put(`/admin/examinations/${editingExaminationId.value}`, { preserveScroll: true, onSuccess: () => closeEditModal() });
};

const deleteExamination = (examination) => {
    if (!confirm(`Are you sure you want to delete "${examination.title}"?`)) return;
    useForm().delete(`/admin/examinations/${examination.id}`, { preserveScroll: true });
};

const reopenExamination = (examination) => {
    if (!confirm(`Are you sure you want to reopen "${examination.title}" for students to retake?`)) return;
    axios.post(`/admin/examinations/${examination.id}/reopen`)
        .then(() => window.location.reload())
        .catch(error => alert('Error reopening exam: ' + (error.response?.data?.message || 'Unknown error')));
};

watch(() => createForm.question_types, (newTypes) => {
    if (newTypes.length > 0 && !newTypes.includes(currentQuestion.value.type)) {
        currentQuestion.value.type = newTypes[0];
        if (newTypes[0] === 'multiple_choice') currentQuestion.value.correctAnswer = 'A';
        else if (newTypes[0] === 'true_false') currentQuestion.value.correctAnswer = 'true';
        else currentQuestion.value.correctAnswer = '';
    }
}, { deep: true });

watch(totalPlannedQuestions, (total) => {
    if (total <= 0) { createForm.passing_score = 1; syncQuestionValidation(); return; }
    if (!createForm.passing_score || createForm.passing_score > total) createForm.passing_score = getDefaultPassingScore(total);
    syncQuestionValidation();
});
</script>

<style scoped>
.line-clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.flash-enter-active, .flash-leave-active { transition: all 0.3s ease; }
.flash-enter-from, .flash-leave-to { opacity: 0; transform: translateY(-10px); }
</style>
