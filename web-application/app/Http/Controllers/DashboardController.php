<?php

namespace App\Http\Controllers;

use App\Models\FarmProfile;
use App\Models\Advisory;
use App\Models\AuditLog;
use App\Models\PlantCase;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $cases = PlantCase::query()
            ->visibleTo($user)
            ->with('latestPrediction')
            ->latest('observed_at');

        $fieldReminders = collect();
        if ($user->role === 'monitoring_personnel') {
            $preferences = array_replace([
                'advisory_updates' => true,
                'review_updates' => true,
                'follow_up_reminders' => true,
            ], $user->notification_preferences ?? []);

            if ($preferences['advisory_updates']) {
                $count = Advisory::query()->where('active', true)->where('updated_at', '>=', now()->subDays(14))->count();
                if ($count) $fieldReminders->push(['title' => 'Advisory updates', 'count' => $count, 'detail' => 'active advisory updates from the last 14 days', 'url' => route('advisories')]);
            }
            if ($preferences['review_updates']) {
                $count = (clone $cases)->where('submitted_by', $user->id)->whereNotNull('reviewed_at')->count();
                if ($count) $fieldReminders->push(['title' => 'Owner review updates', 'count' => $count, 'detail' => 'your cases have an owner review', 'url' => route('monitoring')]);
            }
            if ($preferences['follow_up_reminders']) {
                $count = (clone $cases)->where('submitted_by', $user->id)->where('review_status', 'needs_follow_up')->count();
                if ($count) $fieldReminders->push(['title' => 'Follow-up reminders', 'count' => $count, 'detail' => 'your cases need follow-up', 'url' => route('monitoring', ['review' => 'needs_follow_up'])]);
            }
        } elseif ($user->role === 'farm_owner') {
            $preferences = array_replace([
                'new_submissions' => true,
                'pending_reviews' => true,
                'case_escalations' => true,
            ], $user->notification_preferences ?? []);

            if ($preferences['new_submissions']) {
                $count = (clone $cases)->where('review_status', 'pending')->where('created_at', '>=', now()->subDays(7))->count();
                if ($count) $fieldReminders->push(['title' => 'New submissions', 'count' => $count, 'detail' => 'cases were submitted in the last 7 days', 'url' => route('monitoring', ['review' => 'pending'])]);
            }
            if ($preferences['pending_reviews']) {
                $count = (clone $cases)->where('review_status', 'pending')->count();
                if ($count) $fieldReminders->push(['title' => 'Reviews awaiting action', 'count' => $count, 'detail' => 'cases are awaiting your review', 'url' => route('monitoring', ['review' => 'pending'])]);
            }
            if ($preferences['case_escalations']) {
                $count = (clone $cases)->whereIn('review_status', ['needs_follow_up', 'referred'])->count();
                if ($count) $fieldReminders->push(['title' => 'Follow-up and referrals', 'count' => $count, 'detail' => 'cases need continued coordination', 'url' => route('monitoring')]);
            }
        } elseif ($user->role === 'system_administrator') {
            $preferences = array_replace([
                'account_activity' => true,
                'system_changes' => true,
                'audit_activity' => false,
            ], $user->notification_preferences ?? []);

            if ($preferences['account_activity']) {
                $count = AuditLog::query()->where('action', 'like', 'admin.user_%')->where('timestamp', '>=', now()->subDays(7))->count();
                if ($count) $fieldReminders->push(['title' => 'Account activity', 'count' => $count, 'detail' => 'account changes were recorded in the last 7 days', 'url' => route('admin.index')]);
            }
            if ($preferences['system_changes']) {
                $count = AuditLog::query()->where('action', 'like', 'admin.%')->where('action', 'not like', 'admin.user_%')->where('timestamp', '>=', now()->subDays(7))->count();
                if ($count) $fieldReminders->push(['title' => 'System changes', 'count' => $count, 'detail' => 'configuration changes were recorded in the last 7 days', 'url' => route('admin.index')]);
            }
            if ($preferences['audit_activity']) {
                $count = AuditLog::query()->where('timestamp', '>=', now()->subDay())->count();
                if ($count) $fieldReminders->push(['title' => 'Recent audit activity', 'count' => $count, 'detail' => 'activity records were added in the last 24 hours', 'url' => route('admin.index')]);
            }
        }

        return view('dashboard', [
            'user' => $user,
            'caseCount' => (clone $cases)->count(),
            'pendingReviewCount' => (clone $cases)->where('review_status', 'pending')->count(),
            'latestCase' => (clone $cases)->first(),
            'recentCases' => (clone $cases)->limit(5)->get(),
            'fieldReminders' => $fieldReminders,
            'farmProfile' => $user->role === 'farm_owner'
                ? FarmProfile::query()->where('managed_by', $user->id)->withCount(['sections as active_sections_count' => fn ($query) => $query->where('active', true)])->latest('updated_at')->first()
                : null,
        ]);
    }
}
