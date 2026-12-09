@extends('layouts.dashboard')

@section('title', 'My Profile')
@section('breadcrumb', 'My Profile')

@section('content')
    <div class="mb-6">
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">My Profile</h1>
        <p class="mt-2 text-sm text-slate-500">Update your account information and password.</p>
    </div>
    <div class="grid max-w-4xl gap-6 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="font-bold text-slate-900">Account Details</h2>
            <dl class="mt-5 grid gap-4 border-b border-slate-100 pb-5 sm:grid-cols-2">
                <div><dt class="text-xs font-bold uppercase text-slate-400">Role</dt><dd class="mt-1 font-semibold text-slate-800">{{ $user->role }}</dd></div>
                <div><dt class="text-xs font-bold uppercase text-slate-400">Account Status</dt><dd class="mt-1 font-semibold text-slate-800">{{ $user->status }}</dd></div>
            </dl>
            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" data-alert-action="update" class="mt-5 space-y-4">
                @csrf
                @method('PATCH')
                <div class="flex items-center gap-4 rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <img
                        id="profile-photo-preview"
                        src="{{ $user->profile_photo_path ? Storage::disk('public')->url($user->profile_photo_path) : '' }}"
                        alt="{{ $user->name }} profile photo"
                        @class(['hidden' => ! $user->profile_photo_path, 'h-16 w-16 shrink-0 rounded-full object-cover ring-2 ring-white shadow-sm'])
                    >
                    <span id="profile-photo-fallback" @class(['hidden' => $user->profile_photo_path, 'flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-blue-100 text-xl font-bold text-blue-700 ring-2 ring-white shadow-sm'])>
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <label for="profile-photo" class="block text-sm font-semibold text-slate-800">Profile photo</label>
                        <p class="mt-1 text-xs text-slate-500">JPG, PNG, or WebP. Maximum file size: 2 MB.</p>
                        <input id="profile-photo" name="profile_photo" type="file" accept="image/jpeg,image/png,image/webp" data-profile-photo-input class="mt-2 block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-white file:px-3 file:py-2 file:text-xs file:font-semibold file:text-slate-700 file:shadow-sm hover:file:bg-slate-100">
                        @error('profile_photo')
                            <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="profile-first-name" class="mb-1.5 block text-sm font-semibold text-slate-700">First name</label>
                        <input id="profile-first-name" name="first_name" value="{{ old('first_name', $user->first_name) }}" maxlength="80" required class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm">
                        @error('first_name')<p class="mt-1 text-sm text-rose-600" role="alert">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="profile-middle-name" class="mb-1.5 block text-sm font-semibold text-slate-700">Middle name</label>
                        <input id="profile-middle-name" name="middle_name" value="{{ old('middle_name', $user->middle_name) }}" maxlength="80" class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm">
                        @error('middle_name')<p class="mt-1 text-sm text-rose-600" role="alert">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="profile-last-name" class="mb-1.5 block text-sm font-semibold text-slate-700">Last name</label>
                        <input id="profile-last-name" name="last_name" value="{{ old('last_name', $user->last_name) }}" maxlength="80" required class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm">
                        @error('last_name')<p class="mt-1 text-sm text-rose-600" role="alert">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div>
                    <label for="profile-email" class="mb-1.5 block text-sm font-semibold text-slate-700">Email</label>
                    <input id="profile-email" name="email" type="email" value="{{ old('email', $user->pending_email ?? $user->email) }}" required class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm @error('email') border-rose-500 @enderror">
                    @if ($user->pending_email)
                        <p class="mt-1 text-xs text-amber-700">Confirmation is pending for {{ $user->pending_email }}. Your current email remains active until you confirm.</p>
                    @else
                        <p class="mt-1 text-xs text-slate-500">A confirmation link will be sent to a new email address before it replaces your current login email.</p>
                    @endif
                    @error('email')<p class="mt-1 text-sm text-rose-600" role="alert">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-[#172b3a] px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-[#10212d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#172b3a]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12.5 9.5 17 19 7"/>
                    </svg>
                    Save changes
                </button>
            </form>
            @if ($user->pending_email)
                <form method="POST" action="{{ route('profile.email.resend') }}" class="mt-2">
                    @csrf
                    <button class="text-sm font-semibold text-blue-700 underline">Resend confirmation link</button>
                </form>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="font-bold text-slate-900">Change Password</h2>
            <form method="POST" action="{{ route('profile.password') }}" data-alert-action="update" class="mt-5 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="current-password" class="mb-1.5 block text-sm font-semibold text-slate-700">Current Password</label>
                    <input id="current-password" name="current_password" type="password" required autocomplete="current-password" class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm">
                </div>
                <div>
                    <label for="new-password" class="mb-1.5 block text-sm font-semibold text-slate-700">New Password</label>
                    <input id="new-password" name="password" type="password" required minlength="12" autocomplete="new-password" class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm">
                </div>
                <div>
                    <label for="new-password-confirmation" class="mb-1.5 block text-sm font-semibold text-slate-700">Confirm New Password</label>
                    <input id="new-password-confirmation" name="password_confirmation" type="password" required minlength="12" autocomplete="new-password" class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm">
                </div>
                <button class="h-10 rounded-lg bg-slate-900 px-4 text-sm font-semibold text-white hover:bg-slate-700">Change Password</button>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2" aria-labelledby="recent-logins-heading">
            <h2 id="recent-logins-heading" class="font-bold text-slate-900">Recent Logins</h2>
            <p class="mt-1 text-sm text-slate-500">Your 10 most recent successful sign-ins.</p>
            <ul class="mt-5 divide-y divide-slate-100">
                @forelse ($recentLogins as $login)
                    <li class="flex flex-col gap-2 py-4 first:pt-0 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-800"><span class="font-medium text-slate-500">IP address:</span> {{ $login->ip_address ?: 'Unavailable' }}</p>
                            <p class="mt-1 break-all text-xs text-slate-500"><span class="font-semibold">Browser:</span> {{ $login->user_agent ?: 'Information unavailable' }}</p>
                        </div>
                        <time class="shrink-0 text-xs text-slate-500" datetime="{{ \Illuminate\Support\Carbon::parse($login->created_at)->toIso8601String() }}">
                            {{ \Illuminate\Support\Carbon::parse($login->created_at)->format('M j, Y g:i A') }}
                        </time>
                    </li>
                @empty
                    <li class="py-4 text-sm text-slate-500">No login activity yet. Successful sign-ins will appear here.</li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
