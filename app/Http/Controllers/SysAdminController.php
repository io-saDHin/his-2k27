<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Backup;
use App\Models\Branch;
use App\Models\LoginAttempt;
use App\Models\NotificationTemplate;
use App\Models\PerfMetric;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SysAdminController extends Controller
{
    // ------------------------------------------------------------- dashboard
    public function index()
    {
        return view('admin.dashboard', [
            'users' => User::with('role')->count(),
            'activeUsers' => User::where('is_active', true)->count(),
            'roles' => Role::count(),
            'auditToday' => AuditLog::whereDate('created_at', today())->count(),
            'failedLogins' => LoginAttempt::where('success', false)->whereDate('created_at', today())->count(),
            'backups' => Backup::latest()->limit(5)->get(),
            'sessions' => DB::table('sessions')->count(),
        ]);
    }

    // ----------------------------------------------------------------- users
    public function users()
    {
        return view('admin.users', [
            'users' => User::with('role')->latest()->get(),
            'roles' => Role::orderBy('name')->get(),
        ]);
    }

    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:'.(int) Setting::get('security.min_password_length', 8),
            'role_id' => 'nullable|exists:roles,id',
        ]);
        $this->checkPasswordPolicy($data['password']);

        User::create([
            'name' => $data['name'], 'email' => $data['email'],
            'password' => $data['password'], 'role_id' => $data['role_id'] ?? null,
            'is_active' => true, 'must_reset_password' => true,
            'password_changed_at' => now(),
        ]);
        AuditLog::create(['user_id' => $request->user()->id, 'module' => 'users', 'action' => 'create',
            'new_values' => json_encode(['email' => $data['email'], 'role_id' => $data['role_id'] ?? null]),
            'ip' => $request->ip()]);

        return back()->with('success', 'User created — forced password reset on first login.');
    }

    public function updateUser(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email,'.$user->id,
            'role_id' => 'nullable|exists:roles,id',
            'is_active' => 'nullable|boolean',
            'two_factor_enabled' => 'nullable|boolean',
            'password' => 'nullable|string|min:'.(int) Setting::get('security.min_password_length', 8),
        ]);
        if (! empty($data['password'])) {
            $this->checkPasswordPolicy($data['password']);
        }

        $old = $user->only(['name', 'email', 'role_id', 'is_active', 'two_factor_enabled']);
        $user->update([
            'name' => $data['name'], 'email' => $data['email'],
            'role_id' => $data['role_id'] ?? null,
            'is_active' => $request->boolean('is_active'),
            'two_factor_enabled' => $request->boolean('two_factor_enabled'),
            'password' => $data['password'] ?? $user->password,
            'password_changed_at' => isset($data['password']) ? now() : $user->password_changed_at,
        ]);
        AuditLog::create(['user_id' => $request->user()->id, 'module' => 'users', 'action' => 'update',
            'record_id' => $user->id, 'old_values' => json_encode($old),
            'new_values' => json_encode($user->fresh()->only(array_keys($old))),
            'ip' => $request->ip()]);

        return back()->with('success', 'User updated.');
    }

    public function toggleUser(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 422, 'Cannot deactivate yourself.');
        $user->update(['is_active' => ! $user->is_active]);
        AuditLog::create(['user_id' => $request->user()->id, 'module' => 'users',
            'action' => $user->is_active ? 'activate' : 'deactivate', 'record_id' => $user->id,
            'ip' => $request->ip()]);

        return back()->with('success', 'User '.($user->is_active ? 'activated' : 'deactivated').'.');
    }

    public function forceReset(Request $request, User $user)
    {
        $user->update(['must_reset_password' => true]);

        return back()->with('success', "Password reset forced for {$user->name}.");
    }

    protected function checkPasswordPolicy(string $password): void
    {
        $min = (int) Setting::get('security.min_password_length', 8);
        $problems = [];
        if (strlen($password) < $min) {
            $problems[] = "at least {$min} characters";
        }
        if (Setting::get('security.require_upper', '1') && ! preg_match('/[A-Z]/', $password)) {
            $problems[] = 'an uppercase letter';
        }
        if (Setting::get('security.require_lower', '1') && ! preg_match('/[a-z]/', $password)) {
            $problems[] = 'a lowercase letter';
        }
        if (Setting::get('security.require_number', '1') && ! preg_match('/\d/', $password)) {
            $problems[] = 'a number';
        }
        if (Setting::get('security.require_symbol', '0') && ! preg_match('/[^A-Za-z0-9]/', $password)) {
            $problems[] = 'a symbol';
        }
        abort_if($problems, 422, 'Password must contain '.implode(', ', $problems).'.');
    }

    // ----------------------------------------------------------------- roles
    public function roles()
    {
        return view('admin.roles', [
            'roles' => Role::withCount('users')->orderBy('name')->get(),
            'modules' => config('his.modules'),
            'actions' => ['view', 'add', 'edit', 'delete', 'approve', 'report'],
        ]);
    }

    public function storeRole(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:60|unique:roles,name',
            'description' => 'nullable|string|max:255',
        ]);
        $role = Role::create($data);
        $this->saveRolePerms($request, $role);

        return back()->with('success', 'Role created.');
    }

    public function updateRole(Request $request, Role $role)
    {
        $data = $request->validate([
            'name' => 'required|string|max:60|unique:roles,name,'.$role->id,
            'description' => 'nullable|string|max:255',
        ]);
        $role->update($data);
        $this->saveRolePerms($request, $role);

        return back()->with('success', 'Role updated.');
    }

    public function destroyRole(Role $role)
    {
        abort_if($role->is_system, 422, 'System roles cannot be deleted.');
        abort_if($role->users()->exists(), 422, 'Role has assigned users.');
        $role->delete();

        return back()->with('success', 'Role deleted.');
    }

    protected function saveRolePerms(Request $request, Role $role): void
    {
        $perms = [];
        foreach (array_keys(config('his.modules')) as $mod) {
            $perms[$mod] = array_values(array_intersect(
                (array) $request->input("perms.{$mod}", []),
                ['view', 'add', 'edit', 'delete', 'approve', 'report']));
        }
        // custom pages get implicit view for everyone with a role
        $role->update(['permissions' => $perms]);
    }

    // -------------------------------------------------------------- security
    public function security()
    {
        return view('admin.security', [
            's' => fn ($k, $d = '') => Setting::get("security.$k", $d),
            'attempts' => LoginAttempt::latest('created_at')->limit(30)->get(),
        ]);
    }

    public function saveSecurity(Request $request)
    {
        $keys = ['min_password_length', 'password_expiry_days', 'max_failed_attempts',
            'lockout_minutes', 'session_timeout_minutes', 'ip_whitelist',
            'require_upper', 'require_lower', 'require_number', 'require_symbol'];
        foreach ($keys as $k) {
            $v = $request->input("sec.$k");
            Setting::set("security.$k", is_bool($v) ? ($v ? '1' : '0') : (string) $v, 'security');
        }
        foreach (['require_upper', 'require_lower', 'require_number', 'require_symbol'] as $k) {
            Setting::set("security.$k", $request->boolean("sec.$k") ? '1' : '0', 'security');
        }

        return back()->with('success', 'Security settings saved.');
    }

    // ------------------------------------------------------------------ audit
    public function audit(Request $request)
    {
        $q = AuditLog::with('user')->latest('created_at');
        if ($request->filled('user_id')) {
            $q->where('user_id', $request->user_id);
        }
        if ($request->filled('module')) {
            $q->where('module', $request->module);
        }
        if ($request->filled('action')) {
            $q->where('action', $request->action);
        }
        if ($request->filled('from')) {
            $q->whereDate('created_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $q->whereDate('created_at', '<=', $request->to);
        }
        if ($request->filled('q')) {
            $q->where(fn ($w) => $w->where('module', 'like', "%{$request->q}%")
                ->orWhere('new_values', 'like', "%{$request->q}%")
                ->orWhere('old_values', 'like', "%{$request->q}%"));
        }

        return view('admin.audit', [
            'logs' => $q->paginate(50)->withQueryString(),
            'users' => User::orderBy('name')->get(['id', 'name']),
            'modules' => AuditLog::select('module')->distinct()->orderBy('module')->pluck('module'),
            'filters' => $request->only(['user_id', 'module', 'action', 'from', 'to', 'q']),
        ]);
    }

    // --------------------------------------------------------------- backups
    public function backups()
    {
        return view('admin.backups', [
            'backups' => Backup::with('creator')->latest()->get(),
            'dbPath' => database_path('database.sqlite'),
        ]);
    }

    public function runBackup(Request $request)
    {
        [$file, $size] = $this->doBackup('manual');
        Backup::create(['filename' => $file, 'size_bytes' => $size, 'type' => 'manual',
            'status' => 'ok', 'created_by' => $request->user()->id]);
        AuditLog::create(['user_id' => $request->user()->id, 'module' => 'backups',
            'action' => 'create', 'new_values' => json_encode(['file' => $file]), 'ip' => $request->ip()]);

        return back()->with('success', "Backup created: {$file} (".round($size / 1048576, 2).' MB)');
    }

    public function restoreBackup(Request $request, Backup $backup)
    {
        $path = storage_path('app/backups/'.basename($backup->filename));
        abort_unless(is_file($path), 404, 'Backup file missing.');
        // safety copy of current db before restore
        $this->doBackup('pre-restore');
        copy($path, database_path('database.sqlite'));
        AuditLog::create(['user_id' => $request->user()->id, 'module' => 'backups',
            'action' => 'restore', 'record_id' => $backup->id,
            'new_values' => json_encode(['restored' => $backup->filename]), 'ip' => $request->ip()]);

        return back()->with('success', "Restored from {$backup->filename}. A safety backup was taken first.");
    }

    public function downloadBackup(Backup $backup): StreamedResponse
    {
        $path = storage_path('app/backups/'.basename($backup->filename));
        abort_unless(is_file($path), 404);

        return response()->download($path, $backup->filename);
    }

    protected function doBackup(string $type): array
    {
        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $file = 'his-'.$type.'-'.now()->format('Ymd-His').'.sqlite';
        $dest = "$dir/$file";
        // consistent copy via SQLite backup API when possible
        try {
            $src = new \SQLite3(database_path('database.sqlite'));
            $dst = new \SQLite3($dest);
            $src->backup($dst);
            $dst->close();
            $src->close();
        } catch (\Throwable) {
            copy(database_path('database.sqlite'), $dest);
        }
        // cloud upload hook — configure s3_* settings to enable
        if (Setting::get('backup.cloud_enabled') === '1' && Setting::get('backup.s3_bucket')) {
            // TODO: aws-sdk upload when credentials configured
        }

        return [$file, filesize($dest) ?: 0];
    }

    // -------------------------------------------------------------- settings
    public function settings()
    {
        return view('admin.settings', [
            's' => fn ($k, $d = '') => Setting::get("hospital.$k", Setting::get("integrations.$k", Setting::get("finance.$k", $d))),
            'branches' => Branch::orderByDesc('is_headquarter')->get(),
            'templates' => NotificationTemplate::orderBy('event')->orderBy('channel')->get(),
            'events' => ['appointment_reminder', 'report_ready', 'report_delivered', 'prescription', 'payment_receipt', 'custom'],
            'g' => fn ($k, $d = '') => Setting::get($k, $d),
        ]);
    }

    public function saveSettings(Request $request)
    {
        foreach ((array) $request->input('settings', []) as $groupKey => $vals) {
            foreach ((array) $vals as $k => $v) {
                Setting::set("$groupKey.$k", is_array($v) ? json_encode($v) : (string) $v, $groupKey);
            }
        }

        return back()->with('success', 'Settings saved.');
    }

    public function storeBranch(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'code' => 'nullable|string|max:20',
            'address' => 'nullable|string', 'phone' => 'nullable|string|max:40']);
        Branch::create($data + ['is_headquarter' => Branch::count() === 0]);

        return back()->with('success', 'Branch added.');
    }

    public function updateBranch(Request $request, Branch $branch)
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'code' => 'nullable|string|max:20',
            'address' => 'nullable|string', 'phone' => 'nullable|string|max:40', 'status' => 'nullable|in:active,inactive']);
        $branch->update($data);

        return back()->with('success', 'Branch updated.');
    }

    public function destroyBranch(Branch $branch)
    {
        abort_if($branch->is_headquarter, 422, 'Headquarters cannot be deleted.');
        $branch->delete();

        return back()->with('success', 'Branch deleted.');
    }

    public function saveTemplate(Request $request)
    {
        $data = $request->validate([
            'event' => 'required|string|max:60', 'channel' => 'required|in:sms,email',
            'subject' => 'nullable|string|max:160', 'body' => 'required|string|max:2000',
        ]);
        NotificationTemplate::updateOrCreate(
            ['event' => $data['event'], 'channel' => $data['channel']],
            ['subject' => $data['subject'] ?? null, 'body' => $data['body']]);

        return back()->with('success', 'Template saved.');
    }

    public function destroyTemplate(NotificationTemplate $template)
    {
        $template->delete();

        return back()->with('success', 'Template deleted.');
    }

    // ---------------------------------------------------------------- health
    public function health()
    {
        // CPU from /proc/stat delta
        $cpu = $this->cpuPercent();
        $mem = $this->memInfo();
        $diskTotal = @disk_total_space(base_path());
        $diskFree = @disk_free_space(base_path());

        return view('admin.health', [
            'cpu' => $cpu,
            'mem' => $mem,
            'diskTotal' => $diskTotal, 'diskFree' => $diskFree,
            'sessions' => DB::table('sessions')->count(),
            'slowQueries' => PerfMetric::where('slow', true)->latest('created_at')->limit(20)->get(),
            'avgMs' => PerfMetric::where('created_at', '>=', now()->subHour())->avg('ms'),
            'reqToday' => PerfMetric::whereDate('created_at', today())->count(),
            'errorLines' => $this->errorLogTail(),
        ]);
    }

    protected function cpuPercent(): ?float
    {
        $a = @file('/proc/stat');
        if (! $a || ! preg_match('/^cpu\s+(.+)/', $a[0], $m)) {
            return null;
        }
        $t1 = array_sum(array_map('intval', preg_split('/\s+/', trim($m[1]))));
        $idle1 = (int) preg_split('/\s+/', trim($m[1]))[3];
        usleep(200000);
        clearstatcache();
        $a = @file('/proc/stat');
        preg_match('/^cpu\s+(.+)/', $a[0], $m);
        $parts = array_map('intval', preg_split('/\s+/', trim($m[1])));
        $t2 = array_sum($parts);
        $idle2 = $parts[3];
        $dt = $t2 - $t1;

        return $dt > 0 ? round((1 - ($idle2 - $idle1) / $dt) * 100, 1) : null;
    }

    protected function memInfo(): array
    {
        $info = ['total' => 0, 'available' => 0];
        foreach ((array) @file('/proc/meminfo') as $line) {
            if (preg_match('/MemTotal:\s+(\d+)/', $line, $m)) {
                $info['total'] = (int) $m[1] * 1024;
            }
            if (preg_match('/MemAvailable:\s+(\d+)/', $line, $m)) {
                $info['available'] = (int) $m[1] * 1024;
            }
        }

        return $info;
    }

    protected function errorLogTail(): array
    {
        $file = storage_path('logs/laravel.log');
        if (! is_file($file)) {
            return [];
        }
        $lines = array_slice(file($file, FILE_IGNORE_NEW_LINES) ?: [], -400);

        return array_values(array_slice(array_filter($lines,
            fn ($l) => str_contains($l, 'ERROR') || str_contains($l, 'CRITICAL')), -30));
    }
}
