@extends('layouts.app')

@section('title', 'Approval Reminder Settings')

@section('content')
<x-page-header
    eyebrow="{{ $brand ? $brand->name . ' · Approvals' : 'Approvals' }}"
    title="Approval Reminders & Channels"
    subtitle="Configure daily brand-timezone reminder schedules, notification channels, and post-approval edit rules."
>
    <x-slot:actions>
        <a href="{{ route('approvals.index') }}" class="btn btn-outline btn-sm">Back to Approvals</a>
    </x-slot:actions>
</x-page-header>

@if(!$brand)
    <x-notice tone="neutral" title="No active brand selected.">
        Select a brand first to configure approval reminder settings.
    </x-notice>
@else
    <div class="max-w-2xl">
        <form method="POST" action="{{ route('approvals.settings.save') }}" class="card card-pad space-y-5">
            @csrf

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label class="label">Daily Reminder Time ({{ $brand->timezone ?: 'UTC' }})</label>
                    <input type="time" name="reminder_time" value="{{ old('reminder_time', $setting->reminder_time ?? '10:00') }}" required class="input">
                </div>
                <div>
                    <label class="label">Frequency</label>
                    <select name="reminder_frequency" class="input">
                        <option value="daily" @selected(old('reminder_frequency', $setting->reminder_frequency) === 'daily')>Daily</option>
                        <option value="weekdays" @selected(old('reminder_frequency', $setting->reminder_frequency) === 'weekdays')>Weekdays</option>
                    </select>
                </div>
                <div>
                    <label class="label">Deadline Warning (Hours)</label>
                    <input type="number" name="deadline_warning_hours" min="1" max="168" value="{{ old('deadline_warning_hours', $setting->deadline_warning_hours ?? 24) }}" class="input">
                </div>
            </div>

            <div class="border-t hairline pt-4 space-y-2">
                <div class="label">Enabled Notification Channels</div>
                @php($channels = old('enabled_channels', $setting->enabled_channels ?? ['in_app', 'email']))
                <div class="flex flex-wrap gap-4 text-sm text-ink-200">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="enabled_channels[]" value="in_app" @checked(in_array('in_app', $channels, true)) class="rounded border-white/20 bg-surface-900">
                        <span>In-App</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="enabled_channels[]" value="email" @checked(in_array('email', $channels, true)) class="rounded border-white/20 bg-surface-900">
                        <span>Email</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="enabled_channels[]" value="whatsapp" @checked(in_array('whatsapp', $channels, true)) class="rounded border-white/20 bg-surface-900">
                        <span>WhatsApp (when provider configured)</span>
                    </label>
                </div>
            </div>

            <div>
                <label class="label">WhatsApp Recipient (optional, E.164)</label>
                <input type="text" name="whatsapp_recipient" value="{{ old('whatsapp_recipient', $setting->whatsapp_recipient) }}" class="input" placeholder="+15551234567">
            </div>

            <div class="border-t hairline pt-4">
                <label class="flex items-center gap-3 text-sm text-ink-200 cursor-pointer">
                    <input type="hidden" name="invalidate_approval_on_edit" value="0">
                    <input type="checkbox" name="invalidate_approval_on_edit" value="1" @checked(old('invalidate_approval_on_edit', $setting->invalidate_approval_on_edit ?? true)) class="rounded border-white/20 bg-surface-900">
                    <span>Invalidate prior approval if underlying Content Studio creative is modified</span>
                </label>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="btn btn-primary">Save Settings</button>
            </div>
        </form>
    </div>
@endif
@endsection
