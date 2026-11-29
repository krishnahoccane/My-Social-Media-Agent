<div>
    {{-- Numbered Stepper --}}
    <div class="mb-6 grid grid-cols-5 gap-2">
        @foreach ([1 => 'Requirements', 2 => 'Database', 3 => 'Redis', 4 => 'SMTP', 5 => 'Admin'] as $num => $label)
            <div class="flex flex-col items-center gap-1.5 text-center">
                <span class="flex size-7 items-center justify-center rounded-full font-mono text-xs font-semibold {{ $step === $num ? 'bg-volt-500 text-white' : ($step > $num ? 'bg-mint-500/20 text-mint-400 ring-1 ring-mint-500/30' : 'bg-white/[0.05] text-ink-400') }}">
                    {{ $num }}
                </span>
                <span class="text-[11px] {{ $step === $num ? 'font-medium text-white' : 'text-ink-500' }}">{{ $label }}</span>
            </div>
        @endforeach
    </div>

    @if ($step === 1)
        <div class="mb-4 flex items-center justify-between">
            <div>
                <h2 class="text-base font-semibold text-white">System requirements</h2>
                <p class="text-xs text-ink-400">Verify PHP 8.3+, extensions, permissions, and runtime limits.</p>
            </div>
            <button type="button" wire:click="refreshRequirements" class="btn btn-outline btn-sm">Re-check</button>
        </div>

        <div class="overflow-x-auto rounded-xl border hairline">
            <table class="table">
                <thead>
                    <tr>
                        <th>Requirement</th>
                        <th>Required</th>
                        <th>Current</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($requirements['checks'] ?? [] as $check)
                        <tr>
                            <td class="text-xs font-medium text-white">{{ $check['label'] }}</td>
                            <td class="font-mono text-xs text-ink-400">{{ $check['required'] }}</td>
                            <td class="font-mono text-xs">{{ $check['current'] }}</td>
                            <td>
                                <span class="badge {{ $check['status'] === 'passed' ? 'badge-mint' : ($check['status'] === 'warning' ? 'badge-amber' : 'badge-coral') }}">
                                    {{ $check['status'] }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-6 flex justify-end">
            <button type="button" wire:click="nextStep" class="btn btn-primary" @disabled(! $requirementsPassed)>
                Continue to database
            </button>
        </div>
    @elseif ($step === 2)
        <h2 class="text-base font-semibold text-white">Database configuration</h2>
        <p class="mt-0.5 text-xs text-ink-400">Supports MySQL 8+ and MariaDB 10.11+. Validate connection before continuing.</p>

        <div class="mt-4 grid gap-3 sm:grid-cols-3">
            <div>
                <label class="label">Driver</label>
                <select wire:model.live="dbDriver" class="input">
                    <option value="mysql">MySQL 8+</option>
                    <option value="mariadb">MariaDB 10.11+</option>
                </select>
            </div>
            <div>
                <label class="label">Host</label>
                <input type="text" wire:model.live="dbHost" class="input font-mono">
            </div>
            <div>
                <label class="label">Port</label>
                <input type="text" wire:model.live="dbPort" class="input font-mono">
            </div>
            <div>
                <label class="label">Database</label>
                <input type="text" wire:model.live="dbDatabase" class="input font-mono">
            </div>
            <div>
                <label class="label">Username</label>
                <input type="text" wire:model.live="dbUsername" class="input font-mono">
            </div>
            <div>
                <label class="label">Password</label>
                <input type="password" wire:model.live="dbPassword" class="input">
            </div>
        </div>

        @if ($dbTestMessage)
            <x-notice :tone="$dbTestSuccess ? 'mint' : 'coral'" class="mt-4">{{ $dbTestMessage }}</x-notice>
        @endif

        <div class="mt-6 flex justify-between">
            <button type="button" wire:click="previousStep" class="btn btn-ghost">Back</button>
            <div class="flex gap-2">
                <button type="button" wire:click="testDatabaseConnection" class="btn btn-outline">Test connection</button>
                <button type="button" wire:click="nextStep" class="btn btn-primary" @disabled(! $dbTested)>Continue</button>
            </div>
        </div>
    @elseif ($step === 3)
        <h2 class="text-base font-semibold text-white">Optional Redis configuration</h2>
        <p class="mt-0.5 text-xs text-ink-400">If skipped, database-backed queue, cache, and sessions are configured.</p>

        <label class="mt-4 flex items-center gap-2 text-sm text-ink-200">
            <input type="checkbox" wire:model.live="redisEnabled" class="size-4 accent-volt-500">
            Enable Redis for cache, queue, and sessions
        </label>

        @if ($redisEnabled)
            <div class="mt-4 grid gap-3 sm:grid-cols-4">
                <div class="sm:col-span-2"><label class="label">Host</label><input type="text" wire:model="redisHost" class="input font-mono"></div>
                <div><label class="label">Port</label><input type="text" wire:model="redisPort" class="input font-mono"></div>
                <div><label class="label">DB index</label><input type="text" wire:model="redisDatabase" class="input font-mono"></div>
            </div>
            @if ($redisTestMessage)
                <x-notice :tone="$redisTestSuccess ? 'mint' : 'coral'" class="mt-4">{{ $redisTestMessage }}</x-notice>
            @endif
        @endif

        <div class="mt-6 flex justify-between">
            <button type="button" wire:click="previousStep" class="btn btn-ghost">Back</button>
            <div class="flex gap-2">
                @if ($redisEnabled)
                    <button type="button" wire:click="testRedisConnection" class="btn btn-outline">Test Redis</button>
                @endif
                <button type="button" wire:click="skipRedis" class="btn btn-ghost">Skip</button>
                <button type="button" wire:click="nextStep" class="btn btn-primary">Continue</button>
            </div>
        </div>
    @elseif ($step === 4)
        <h2 class="text-base font-semibold text-white">SMTP configuration (optional)</h2>
        <p class="mt-0.5 text-xs text-ink-400">Configure outgoing email delivery, or skip and configure later.</p>

        <label class="mt-4 flex items-center gap-2 text-sm text-ink-200">
            <input type="checkbox" wire:model.live="smtpEnabled" class="size-4 accent-volt-500">
            Configure SMTP mail server
        </label>

        @if ($smtpEnabled)
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <div><label class="label">SMTP host</label><input type="text" wire:model="smtpHost" class="input font-mono"></div>
                <div><label class="label">Port</label><input type="text" wire:model="smtpPort" class="input font-mono"></div>
                <div><label class="label">Username</label><input type="text" wire:model="smtpUsername" class="input"></div>
                <div><label class="label">Password</label><input type="password" wire:model="smtpPassword" class="input"></div>
                <div><label class="label">Sender email</label><input type="email" wire:model="smtpFromAddress" class="input"></div>
                <div><label class="label">Test recipient</label><input type="email" wire:model="smtpTestRecipient" class="input"></div>
            </div>
            @if ($smtpTestMessage)
                <x-notice :tone="$smtpTestSuccess ? 'mint' : 'coral'" class="mt-4">{{ $smtpTestMessage }}</x-notice>
            @endif
        @endif

        <div class="mt-6 flex justify-between">
            <button type="button" wire:click="previousStep" class="btn btn-ghost">Back</button>
            <div class="flex gap-2">
                @if ($smtpEnabled)
                    <button type="button" wire:click="sendTestEmail" class="btn btn-outline">Send test email</button>
                @endif
                <button type="button" wire:click="skipSmtp" class="btn btn-ghost">Skip</button>
                <button type="button" wire:click="nextStep" class="btn btn-primary">Continue</button>
            </div>
        </div>
    @elseif ($step === 5)
        <h2 class="text-base font-semibold text-white">Super administrator</h2>
        <p class="mt-0.5 text-xs text-ink-400">Create the system-wide super administrator account and finalize setup.</p>

        @if ($installError)
            <x-notice tone="coral" class="mt-4">{{ $installError }}</x-notice>
        @endif

        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <div>
                <label class="label">Full name</label>
                <input type="text" wire:model="adminName" class="input">
                @error('adminName') <p class="mt-1 text-xs text-coral-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label">Email address</label>
                <input type="email" wire:model="adminEmail" class="input">
                @error('adminEmail') <p class="mt-1 text-xs text-coral-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label">Password</label>
                <input type="password" wire:model="adminPassword" class="input">
                @error('adminPassword') <p class="mt-1 text-xs text-coral-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label">Confirm password</label>
                <input type="password" wire:model="adminPasswordConfirmation" class="input">
            </div>
        </div>

        <div class="mt-6 flex justify-between">
            <button type="button" wire:click="previousStep" class="btn btn-ghost">Back</button>
            <button type="button" wire:click="completeInstallation" class="btn btn-primary">Complete installation</button>
        </div>
    @endif
</div>
