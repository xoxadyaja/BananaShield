<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class MonitoringAccountController extends Controller
{
    public function index(Request $request)
    {
        $accountScope = $request->validate([
            'scope' => 'nullable|in:active,archived',
        ])['scope'] ?? 'active';

        $monitoringAccounts = User::query()
            ->where('role', 'monitoring_personnel')
            ->when($accountScope === 'active', fn ($query) => $query->whereNull('archived_at'))
            ->when($accountScope === 'archived', fn ($query) => $query->whereNotNull('archived_at'))
            ->withCount(['submittedCases' => fn ($query) => $query->reportable()])
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('accounts.index', compact('monitoringAccounts', 'accountScope'));
    }

    public function store(Request $request, AuditLogger $audit)
    {
        $data = $request->validate([
            'monitor_name' => 'required|string|max:120',
            'monitor_email' => 'required|email|max:255|unique:users,email',
            'monitor_password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'monitor_password.confirmed' => 'The password confirmation does not match.',
        ]);

        $user = User::create([
            'name' => $data['monitor_name'],
            'email' => $data['monitor_email'],
            'password' => $data['monitor_password'],
            'role' => 'monitoring_personnel',
            'status' => 'active',
        ]);

        $audit->record('farm.monitoring_account_created', $user, metadata: ['role' => $user->role]);

        return back()->with('success', 'Monitoring Personnel account created and ready to sign in.');
    }

    public function show(User $account)
    {
        $this->ensureMonitoringAccount($account);
        $account->loadCount([
            'submittedCases' => fn ($query) => $query->reportable(),
            'followUps',
        ]);
        $latestCase = $account->submittedCases()->reportable()->latest('observed_at')->first();

        return view('accounts.show', compact('account', 'latestCase'));
    }

    public function update(Request $request, User $account, AuditLogger $audit)
    {
        $this->ensureMonitoringAccount($account);
        abort_if($account->isArchived(), 422, 'Restore this archived account before editing it.');

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($account->id)],
            'status' => 'required|in:active,inactive',
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ], [
            'password.confirmed' => 'The password confirmation does not match.',
        ]);

        $updates = [
            'name' => $data['name'],
            'email' => $data['email'],
            'status' => $data['status'],
        ];
        if (! empty($data['password'])) {
            $updates['password'] = $data['password'];
        }

        $account->update($updates);
        $audit->record('farm.monitoring_account_updated', $account, metadata: [
            'status' => $account->status,
            'password_changed' => isset($updates['password']),
        ]);

        return back()->with('success', 'Monitoring Personnel account updated.');
    }

    public function archive(Request $request, User $account, AuditLogger $audit)
    {
        abort_if($account->is($request->user()), 422, 'You cannot archive your current account.');
        $this->ensureMonitoringAccount($account);
        abort_if($account->isArchived(), 422, 'This account is already archived.');

        $account->archive();
        $audit->record('farm.monitoring_account_archived', $account, metadata: [
            'name' => $account->name,
            'role' => $account->role,
        ]);

        return redirect()->route('accounts.index')->with('success', 'Monitoring Personnel account archived. Login access has been revoked and historical records remain available.');
    }

    public function restore(User $account, AuditLogger $audit)
    {
        $this->ensureMonitoringAccount($account);
        abort_unless($account->isArchived(), 422, 'This account is not archived.');

        $account->restore();
        $audit->record('farm.monitoring_account_restored', $account, metadata: [
            'name' => $account->name,
            'role' => $account->role,
        ]);

        return redirect()->route('accounts.index', ['scope' => 'archived'])->with('success', 'Monitoring Personnel account restored and can sign in again.');
    }

    private function ensureMonitoringAccount(User $account): void
    {
        abort_unless($account->role === 'monitoring_personnel', 404);
    }
}
