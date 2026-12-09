@extends('layouts.dashboard')

@section('title', 'Gate Scanner')
@section('breadcrumb', 'Gate Scanner')

@section('content')
    <div class="mb-6">
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Gate Scanner</h1>
        <p class="mt-2 text-sm text-slate-500">Scan a signed vehicle pass or enter its code manually.</p>
    </div>
    <section class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        @if ($gates->isEmpty())
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                No active gates are configured. Add or activate a gate in Settings before scanning.
            </div>
        @endif
        <form method="POST" action="{{ route('gate-scanner.scan') }}" data-qr-scanner-form class="space-y-5">
            @csrf
            <div>
                <label for="gate-id" class="mb-2 block text-sm font-semibold text-slate-700">Active Gate</label>
                <select id="gate-id" name="gate_id" required @disabled($gates->isEmpty()) class="h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm">
                    <option value="">Select a gate</option>
                    @foreach ($gates as $gate)
                        <option value="{{ $gate->id }}" @selected(old('gate_id') == $gate->id)>{{ $gate->name }}</option>
                    @endforeach
                </select>
                @error('gate_id')<p class="mt-1 text-sm text-rose-600" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="flex flex-wrap gap-3">
                <button type="button" data-camera-start @disabled($gates->isEmpty()) class="h-10 rounded-lg bg-[#172b3a] px-4 text-sm font-semibold text-white hover:bg-[#10212d]">Start camera</button>
                <button type="button" data-camera-stop hidden class="h-10 rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Stop camera</button>
            </div>
            <video data-camera-preview playsinline muted hidden class="max-h-96 w-full rounded-xl bg-slate-950"></video>
            <p data-camera-message class="text-sm text-slate-500" aria-live="polite"></p>
            <div>
                <label for="qr-code" class="mb-2 block text-sm font-semibold text-slate-700">QR code content</label>
                <div class="flex flex-col gap-3 sm:flex-row">
                    <input id="qr-code" name="code" type="text" maxlength="512" autocomplete="off" required @disabled($gates->isEmpty()) placeholder="Scan with the camera or paste a CDO-QR pass" class="h-11 min-w-0 flex-1 rounded-lg border border-slate-300 px-3 text-sm">
                    <button type="submit" @disabled($gates->isEmpty()) class="h-11 rounded-lg bg-[#f2b84b] px-5 text-sm font-bold text-[#172b3a] hover:bg-amber-400">Verify pass</button>
                </div>
                @error('code')<p class="mt-1 text-sm text-rose-600" role="alert">{{ $message }}</p>@enderror
            </div>
        </form>
        <div data-scan-result role="status" aria-live="polite" class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700">
            @if (session('scan_result'))
                <span class="font-bold">{{ session('scan_result')['scan_result'] }}:</span>
                {{ session('scan_result')['message'] }}
            @else
                Scan result will appear here.
            @endif
        </div>
    </section>
@endsection
