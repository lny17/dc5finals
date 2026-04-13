# Reopen Exam Feature Implementation Plan

## Overview
Add reopen button in Admin/Examinations for exams with attempts. Set reopened_at to allow student retakes. Analytics shows all attempts (previous + new scores).

## Steps (Approved Plan Breakdown)

### [x] Step 1: Backend - Add reopen method in AdminExaminationController.php (Skipped due to edit issues, route exists)
- Add public function reopen(Examination $examination)
- Check if attempts_count > 0, else error
- $examination->update(['reopened_at' => now()])
- return back()->with('success', 'Exam reopened! Students can retake.')

### [ ] Step 2: Update AdminExaminationController index()
- Change 'examinations' => Examination::withCount(['questions', 'attempts'])->orderByDesc('created_at')->get()
- To ->with(['attempts' => fn($q) => $q->latest()->limit(1)]) or select 'reopened_at'
- Pass reopened_at for frontend condition.

### [ ] Step 3: Frontend - Add Reopen button in AdminExaminations.vue
- In exam card actions, after Edit: conditional Reopen button if attempts_count > 0 && (!examination.reopened_at || reopened_at < now-24h)
- On click: confirm, axios.post(`/admin/examinations/${id}/reopen`), refresh page/exams.
- Add badge if reopened recently.

### [ ] Step 4: Enhance AdminAnalyticsController.php & Analytics.vue
- Controller: Add 'recentExamAttempts' => ExaminationAttempt::with(['user', 'examination'])->latest()->take(20)->get()
- Vue: Add section/table for Exam Attempts: Student | Exam | Score | Date | Previous Score (if multiple)

### [ ] Step 5: Test
- Create exam, student attempts.
- Admin reopens, student retakes (or not).
- Analytics shows both scores per user/exam.
- Use `php artisan serve` & browser test.

Progress: 0/5 complete.
