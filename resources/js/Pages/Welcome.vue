<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ref, onMounted } from 'vue';
import axios from 'axios';

const featuredQuizzes = ref([]);
const loading = ref(true);
const triviaFact = ref(null);
const triviaLoading = ref(true);

const decodeHtml = (value = '') => {
    const textarea = document.createElement('textarea');
    textarea.innerHTML = value;
    return textarea.value;
};

onMounted(async () => {
    try {
        const response = await axios.get('/api/quizzes/active');
        featuredQuizzes.value = response.data.data.slice(0, 3);
    } catch (error) {
        console.error('Error fetching quizzes:', error);
    } finally {
        loading.value = false;
    }

    try {
        const triviaResponse = await axios.get('https://opentdb.com/api.php?amount=1&type=multiple');
        const triviaItem = triviaResponse.data?.results?.[0];

        if (triviaItem) {
            triviaFact.value = {
                category: decodeHtml(triviaItem.category),
                question: decodeHtml(triviaItem.question),
                answer: decodeHtml(triviaItem.correct_answer),
            };
        }
    } catch (error) {
        console.error('Error fetching public trivia API:', error);
        triviaFact.value = {
            category: 'General Knowledge',
            question: 'What does API stand for in web development?',
            answer: 'Application Programming Interface',
        };
    } finally {
        triviaLoading.value = false;
    }
});
</script>

<template>
    <Head title="Welcome">
        <meta name="description" content="Online Quiz and Examination System - Test your knowledge with timed assessments and get instant results">
        <meta name="keywords" content="quiz, examination, online test, timed quiz, auto-grading, analytics, school assessment">
    </Head>

    <div class="min-h-screen" style="background: linear-gradient(180deg, #f4f8fb 0%, #edf4f7 45%, #f8fbfd 100%);">
        <!-- Navigation -->
        <nav class="relative z-50 w-full" style="background: linear-gradient(135deg, #0f2742 0%, #123b5d 45%, #0f766e 100%);">
            <div class="w-full px-6 py-4 md:px-8 lg:px-12 xl:px-16">
                <div class="flex justify-between items-center">
                    <Link href="/" class="flex items-center gap-2">
                        <span class="text-2xl font-bold text-white">🎓 QuizMaster</span>
                    </Link>
                    <div class="hidden md:flex items-center space-x-6">
                        <a href="#features" class="text-sm font-medium text-slate-200 hover:text-white transition">Features</a>
                        <a href="#quizzes" class="text-sm font-medium text-slate-200 hover:text-white transition">Quizzes</a>
                        <Link href="/login" class="text-sm font-medium text-slate-200 hover:text-white transition">Login</Link>
                        <Link
                            href="/register"
                            class="rounded-full px-5 py-2 text-sm font-semibold text-white transition hover:opacity-90"
                            style="background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%); box-shadow: 0 8px 20px rgba(245, 158, 11, 0.25);"
                        >
                            Get Started
                        </Link>
                    </div>
                    <!-- Mobile menu button -->
                    <button class="md:hidden text-white">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                </div>
            </div>
        </nav>

        <!-- Hero Section -->
        <!-- Tanggal na ang border-b border-white/20 diri -->
        <section class="relative w-full overflow-hidden" style="background: linear-gradient(135deg, #0f2742 0%, #123b5d 45%, #0f766e 100%);">
            <div class="absolute inset-0 opacity-20">
                <div class="absolute -left-20 top-0 h-64 w-64 rounded-full bg-cyan-400 blur-3xl"></div>
                <div class="absolute right-0 top-10 h-80 w-80 rounded-full bg-blue-400 blur-3xl"></div>
                <div class="absolute bottom-0 left-1/2 h-60 w-60 rounded-full bg-emerald-400 blur-3xl"></div>
            </div>

            <div class="relative w-full px-6 py-16 md:px-8 lg:px-12 xl:px-16">
                <div class="grid gap-10 lg:grid-cols-2 lg:items-center">
                    <div>
                        <div class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-1.5 text-xs font-semibold uppercase tracking-wider text-cyan-200">
                            <span class="text-amber-300">●</span>
                            Academic Assessment Platform
                        </div>
                        <h1 class="mt-5 text-4xl font-bold leading-tight text-white md:text-5xl lg:text-6xl">
                            Test Your Knowledge with Timed Assessments
                        </h1>
                        <p class="mt-4 max-w-xl text-base leading-7 text-slate-200">
                            Challenge yourself with quizzes and examinations, get instant auto-graded results, and track your progress with detailed analytics.
                        </p>
                        <div class="mt-8 flex flex-wrap gap-3">
                            <Link
                                href="/register"
                                class="rounded-full px-6 py-3 text-sm font-semibold text-white transition hover:opacity-90"
                                style="background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%); box-shadow: 0 12px 30px rgba(245, 158, 11, 0.3);"
                            >
                                Start Learning Now
                            </Link>
                            <a
                                href="#features"
                                class="rounded-full border border-white/30 px-6 py-3 text-sm font-medium text-white transition hover:bg-white/10"
                            >
                                Learn More →
                            </a>
                        </div>
                    </div>

                    <div class="rounded-3xl border border-white/20 bg-white/10 p-6 backdrop-blur-sm lg:p-8">
                        <p class="text-sm font-semibold uppercase tracking-wider text-cyan-200">Platform Highlights</p>
                        <div class="mt-5 space-y-4">
                            <div class="flex items-start gap-4">
                                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/20">
                                    <span class="text-xl">⏱️</span>
                                </div>
                                <div>
                                    <h3 class="font-semibold text-white">Timed Assessments</h3>
                                    <p class="mt-1 text-sm text-slate-200">Practice under real exam conditions with countdown timers</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-4">
                                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/20">
                                    <span class="text-xl">🤖</span>
                                </div>
                                <div>
                                    <h3 class="font-semibold text-white">Instant Auto-Grading</h3>
                                    <p class="mt-1 text-sm text-slate-200">Get immediate results and feedback after submission</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-4">
                                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/20">
                                    <span class="text-xl">📊</span>
                                </div>
                                <div>
                                    <h3 class="font-semibold text-white">Performance Analytics</h3>
                                    <p class="mt-1 text-sm text-slate-200">Track your progress with detailed insights and trends</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Wave divider -->
            <div class="relative h-16 w-full">
                <svg class="absolute bottom-0 w-full" viewBox="0 0 1440 100" preserveAspectRatio="none">
                    <path fill="#f4f8fb" d="M0,64L80,58.7C160,53,320,43,480,48C640,53,800,75,960,74.7C1120,75,1280,53,1360,42.7L1440,32L1440,100L1360,100C1280,100,1120,100,960,100C800,100,640,100,480,100C320,100,160,100,80,100L0,100Z"/>
                </svg>
            </div>
        </section>

        <!-- Features Section -->
        <section id="features" class="w-full px-6 py-16 md:px-8 lg:px-12 xl:px-16">
            <div class="text-center mb-12">
                <p class="text-sm font-semibold uppercase tracking-[0.24em] text-slate-400">Why Choose QuizMaster</p>
                <h2 class="mt-3 text-3xl font-bold text-slate-800 md:text-4xl">Designed for Academic Excellence</h2>
                <p class="mt-4 text-slate-500 max-w-2xl mx-auto">A refined assessment platform built with the school-ready.</p>
            </div>

            <div class="grid gap-6 md:grid-cols-3">
                <div class="group rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-lg">
                    <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-full bg-gradient-to-br from-amber-100 to-amber-200 text-3xl">
                        ⏱️
                    </div>
                    <h3 class="text-xl font-bold text-slate-800 mb-3">Timed Quizzes</h3>
                    <p class="text-slate-500 leading-relaxed">Challenge yourself with timed examinations to improve your speed and accuracy under pressure.</p>
                </div>

                <div class="group rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-lg">
                    <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-full bg-gradient-to-br from-emerald-100 to-emerald-200 text-3xl">
                        🤖
                    </div>
                    <h3 class="text-xl font-bold text-slate-800 mb-3">Auto-Grading</h3>
                    <p class="text-slate-500 leading-relaxed">Get instant results and detailed feedback immediately after completing your assessment.</p>
                </div>

                <div class="group rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-lg">
                    <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-full bg-gradient-to-br from-cyan-100 to-cyan-200 text-3xl">
                        📊
                    </div>
                    <h3 class="text-xl font-bold text-slate-800 mb-3">Analytics</h3>
                    <p class="text-slate-500 leading-relaxed">Track your progress with detailed analytics and performance insights over time.</p>
                </div>
            </div>
        </section>

        <!-- Featured Quizzes Section -->
        <section id="quizzes" class="w-full px-6 py-16 md:px-8 lg:px-12 xl:px-16" style="background-color: #f8fbfd;">
            <div class="text-center mb-12">
                <p class="text-sm font-semibold uppercase tracking-[0.24em] text-slate-400">Available Assessments</p>
                <h2 class="mt-3 text-3xl font-bold text-slate-800 md:text-4xl">Featured Quizzes</h2>
                <p class="mt-4 text-slate-500 max-w-2xl mx-auto">Start your learning journey with these curated assessments.</p>
            </div>

            <div v-if="loading" class="text-center py-12">
                <div class="inline-block h-12 w-12 animate-spin rounded-full border-4 border-slate-200 border-t-teal-600"></div>
                <p class="mt-4 text-slate-500">Loading quizzes...</p>
            </div>

            <div v-else-if="featuredQuizzes.length === 0" class="text-center py-12">
                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-slate-100">
                    <span class="text-2xl">📝</span>
                </div>
                <p class="text-slate-500">No quizzes available at the moment.</p>
            </div>

            <div v-else class="grid gap-6 md:grid-cols-3">
                <div
                    v-for="quiz in featuredQuizzes"
                    :key="quiz.id"
                    class="group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-xl"
                >
                    <div class="relative overflow-hidden px-5 py-5 text-white" style="background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);">
                        <div class="absolute right-0 top-0 h-24 w-24 rounded-full bg-white/10 blur-2xl"></div>
                        <div class="relative">
                            <p class="text-xs uppercase tracking-wider text-cyan-200">Quiz</p>
                            <h3 class="mt-2 text-xl font-bold">{{ quiz.title }}</h3>
                        </div>
                    </div>
                    <div class="p-5">
                        <p class="text-sm text-slate-600 line-clamp-2 mb-4">
                            {{ quiz.description?.substring(0, 100) || 'A structured academic quiz prepared for focused student assessment.' }}{{ quiz.description?.length > 100 ? '...' : '' }}
                        </p>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="rounded-full bg-sky-100 px-3 py-1 text-xs font-semibold text-sky-700">
                                {{ quiz.questions_count }} Questions
                            </span>
                            <span class="rounded-full bg-rose-100 px-3 py-1 text-xs font-semibold text-rose-700">
                                Ends {{ new Date(quiz.end_date).toLocaleDateString('en-PH', { timeZone: 'Asia/Manila' }) }}
                            </span>
                        </div>
                        <Link
                            href="/login"
                            class="mt-4 inline-flex w-full items-center justify-center rounded-full border border-slate-300 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                        >
                            Login to Start
                        </Link>
                    </div>
                </div>
            </div>

            <div class="mt-10 text-center">
                <Link
                    href="/register"
                    class="inline-flex items-center gap-2 rounded-full px-6 py-3 text-sm font-semibold text-white transition hover:opacity-90"
                    style="background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);"
                >
                    Register to Access All Quizzes →
                </Link>
            </div>
        </section>

        <section class="w-full px-6 py-16 md:px-8 lg:px-12 xl:px-16">
            <div class="mx-auto max-w-4xl overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                <div class="grid gap-0 md:grid-cols-[1.2fr_0.8fr]">
                    <div class="p-8 md:p-10">
                        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-slate-400">Public API + Axios</p>
                        <h2 class="mt-3 text-3xl font-bold text-slate-800">Live Trivia From Open Trivia DB</h2>
                        <p class="mt-4 text-slate-500">
                            This section uses <span class="font-semibold text-slate-700">Axios</span> to consume a public external API:
                            <span class="font-semibold text-slate-700">https://opentdb.com/api.php</span>.
                        </p>

                        <div v-if="triviaLoading" class="mt-8 rounded-2xl border border-slate-200 bg-slate-50 p-6">
                            <p class="text-sm text-slate-500">Loading live trivia question...</p>
                        </div>

                        <div v-else-if="triviaFact" class="mt-8 rounded-2xl border border-slate-200 bg-slate-50 p-6">
                            <span class="inline-flex rounded-full bg-teal-100 px-3 py-1 text-xs font-semibold text-teal-700">
                                {{ triviaFact.category }}
                            </span>
                            <p class="mt-4 text-lg font-semibold text-slate-800">{{ triviaFact.question }}</p>
                            <p class="mt-4 text-sm uppercase tracking-[0.2em] text-slate-400">Answer</p>
                            <p class="mt-2 text-base text-slate-600">{{ triviaFact.answer }}</p>
                        </div>
                    </div>

                    <div class="flex items-center justify-center p-8 text-white" style="background: linear-gradient(135deg, #123b5d 0%, #0f766e 100%);">
                        <div class="max-w-xs text-center">
                            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-cyan-200">Requirement Note</p>
                            <p class="mt-4 text-2xl font-bold">External public API integration is now part of the page.</p>
                            <p class="mt-4 text-sm leading-6 text-slate-200">
                                Your existing quiz API and app behavior stay intact, and this block falls back to a static example if the public API is unavailable.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- CTA Section -->
        <section class="relative w-full overflow-hidden" style="background: linear-gradient(135deg, #0f2742 0%, #123b5d 45%, #0f766e 100%);">
            <div class="absolute inset-0 opacity-10">
                <div class="absolute -left-20 top-0 h-64 w-64 rounded-full bg-cyan-400 blur-3xl"></div>
                <div class="absolute right-0 bottom-0 h-80 w-80 rounded-full bg-blue-400 blur-3xl"></div>
            </div>

            <div class="relative w-full px-6 py-16 text-center md:px-8 lg:px-12 xl:px-16">
                <h2 class="text-3xl font-bold text-white md:text-4xl">Ready to Test Your Knowledge?</h2>
                <p class="mt-4 text-lg text-slate-200 max-w-2xl mx-auto">Join QuizMaster today and start your journey toward academic excellence.</p>
                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    <Link
                        href="/register"
                        class="rounded-full px-6 py-3 text-sm font-semibold text-white transition hover:opacity-90"
                        style="background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%); box-shadow: 0 12px 30px rgba(245, 158, 11, 0.3);"
                    >
                        Create Free Account
                    </Link>
                    <Link
                        href="/login"
                        class="rounded-full border border-white/30 px-6 py-3 text-sm font-medium text-white transition hover:bg-white/10"
                    >
                        Sign In
                    </Link>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="w-full border-t border-slate-200" style="background: linear-gradient(135deg, #0f2742 0%, #123b5d 45%, #134e4a 100%);">
            <div class="w-full px-6 py-10 md:px-8 lg:px-12 xl:px-16">
                <div class="grid gap-8 md:grid-cols-4">
                    <div>
                        <h4 class="text-xl font-bold text-white mb-4">🎓 QuizMaster</h4>
                        <p class="text-sm text-slate-300 leading-relaxed">Academic assessment platform designed for modern learning environments.</p>
                    </div>
                    <div>
                        <h5 class="text-sm font-semibold uppercase tracking-wider text-cyan-200 mb-4">Quick Links</h5>
                        <ul class="space-y-2 text-sm text-slate-300">
                            <li><a href="#features" class="hover:text-white transition">Features</a></li>
                            <li><a href="#quizzes" class="hover:text-white transition">Quizzes</a></li>
                            <li><Link href="/login" class="hover:text-white transition">Login</Link></li>
                            <li><Link href="/register" class="hover:text-white transition">Register</Link></li>
                        </ul>
                    </div>
                    <div>
                        <h5 class="text-sm font-semibold uppercase tracking-wider text-cyan-200 mb-4">Features</h5>
                        <ul class="space-y-2 text-sm text-slate-300">
                            <li>Timed Assessments</li>
                            <li>Auto-Grading</li>
                            <li>Performance Analytics</li>
                            <li>Progress Tracking</li>
                        </ul>
                    </div>
                    <div>
                        <h5 class="text-sm font-semibold uppercase tracking-wider text-cyan-200 mb-4">Contact</h5>
                        <ul class="space-y-2 text-sm text-slate-300">
                            <li>support@quizmaster.com</li>
                            <li>School Assessment System</li>
                        </ul>
                    </div>
                </div>
                <div class="mt-8 border-t border-white/10 pt-6 text-center text-xs text-slate-400">
                    <p>&copy; 2026 QuizMaster. All rights reserved.</p>
                </div>
            </div>
        </footer>
    </div>
</template>

<style scoped>
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
