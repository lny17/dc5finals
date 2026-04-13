<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, onMounted, onUnmounted } from 'vue';
import Chart from 'chart.js/auto';

const philippineTimeZone = 'Asia/Manila';

const props = defineProps({
    stats: Object,
    attempts: Array,
    performanceData: Array
});

const chartCanvas = ref(null);
let chart = null;

onMounted(() => {
    if (chartCanvas.value && props.performanceData.length > 0) {
        chart = new Chart(chartCanvas.value, {
            type: 'line',
            data: {
                labels: props.performanceData.map(d => d.quiz_title),
                datasets: [{
                    label: 'Score',
                    data: props.performanceData.map(d => d.percentage),
                    borderColor: 'rgb(59, 130, 246)',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.1,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        title: {
                            display: true,
                            text: 'Score (out of 100)'
                        }
                    }
                }
            }
        });
    }
});

onUnmounted(() => {
    if (chart) {
        chart.destroy();
    }
});
</script>

<template>
    <Head title="Analytics Dashboard" />

    <AuthenticatedLayout :full-width="true">
        <div class="min-h-screen bg-gradient-to-br from-slate-50 via-white to-slate-100">
            <div class="w-full px-6 py-8 md:px-8 lg:px-12 xl:px-16">
                <!-- Page Header -->
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-slate-800">Performance Analytics</h1>
                    <p class="mt-2 text-slate-500">Track your quiz performance and progress over time</p>
                </div>

                <!-- Stats Cards -->
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 mb-8">
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-slate-500">Total Quizzes</p>
                                <p class="mt-2 text-3xl font-bold text-slate-800">{{ stats.total_quizzes || 0 }}</p>
                            </div>
                            <div class="rounded-xl bg-blue-100 p-3 text-blue-600">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-slate-500">Average Score</p>
                                <p class="mt-2 text-3xl font-bold text-slate-800">{{ Math.round(stats.average_score || 0) }}/100</p>
                            </div>
                            <div class="rounded-xl bg-emerald-100 p-3 text-emerald-600">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-slate-500">Passing Rate</p>
                                <p class="mt-2 text-3xl font-bold text-slate-800">{{ stats.passing_rate || 0 }}%</p>
                            </div>
                            <div class="rounded-xl bg-amber-100 p-3 text-amber-600">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-slate-500">Total Time</p>
                                <p class="mt-2 text-3xl font-bold text-slate-800">{{ stats.total_time_spent || 0 }} mins</p>
                            </div>
                            <div class="rounded-xl bg-purple-100 p-3 text-purple-600">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Performance Chart -->
                <div v-if="performanceData.length > 0" class="mb-8 rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                    <div class="border-b border-slate-200 px-6 py-4 bg-slate-50">
                        <h3 class="text-lg font-semibold text-slate-800">Performance Trend</h3>
                        <p class="text-sm text-slate-500">Your score progression across quizzes</p>
                    </div>
                    <div class="p-6">
                        <div style="height: 350px;">
                            <canvas ref="chartCanvas"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Empty Chart State -->
                <div v-else class="mb-8 rounded-2xl border border-dashed border-slate-200 bg-white p-12 text-center">
                    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-slate-100">
                        <svg class="h-8 w-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </div>
                    <h3 class="text-lg font-semibold text-slate-800">No performance data yet</h3>
                    <p class="mt-2 text-sm text-slate-500">Complete some quizzes to see your performance chart.</p>
                </div>

                <!-- Attempt History -->
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                    <div class="border-b border-slate-200 px-6 py-4 bg-slate-50">
                        <h3 class="text-lg font-semibold text-slate-800">Quiz Attempt History</h3>
                        <p class="text-sm text-slate-500">All your completed quiz attempts</p>
                    </div>
                    <div class="p-6">
                        <div v-if="attempts.length === 0" class="py-12 text-center">
                            <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-slate-100">
                                <svg class="h-8 w-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                </svg>
                            </div>
                            <p class="text-slate-500">No quiz attempts yet. Start your first quiz to see analytics!</p>
                        </div>
                        <div v-else class="overflow-x-auto">
                            <table class="min-w-full">
                                <thead>
                                    <tr class="border-b border-slate-200">
                                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Quiz Title</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Score</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Date</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200">
                                    <tr v-for="attempt in attempts" :key="attempt.id" class="hover:bg-slate-50 transition">
                                        <td class="px-6 py-4 text-sm font-medium text-slate-800">{{ attempt.quiz.title }}</td>
                                        <td class="px-6 py-4 text-sm text-slate-600">
                                            {{ attempt.score }}/{{ attempt.quiz.total_questions }}
                                        </td>
                                        <td class="px-6 py-4">
                                            <span
                                                class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold"
                                                :class="attempt.is_passed ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'"
                                            >
                                                {{ attempt.is_passed ? 'Passed' : 'Failed' }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-slate-500">
                                            {{ new Date(attempt.completed_at).toLocaleDateString('en-PH', { timeZone: philippineTimeZone }) }}
                                        </td>
                                        <td class="px-6 py-4 text-sm">
                                            <Link :href="`/quiz/results/${attempt.id}`" class="font-medium text-slate-800 hover:underline">
                                                View Details →
                                            </Link>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
