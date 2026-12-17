<x-app-layout>
    <x-slot name="header">Email Log #{{ $log->id }}</x-slot>

    <div class="space-y-4">
        <a href="{{ route('email-logs.index') }}" class="text-sm text-brand-700 hover:underline">&larr; Kembali ke Email Log</a>

        @if (session('success'))
            <div class="rounded-md bg-success-50 px-4 py-3 text-sm text-success-800">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-md bg-danger-50 px-4 py-3 text-sm text-danger-800">{{ session('error') }}</div>
        @endif

        <div class="grid gap-4 lg:grid-cols-3">
            <div class="space-y-4 lg:col-span-2">
                <dl class="grid grid-cols-1 gap-x-4 gap-y-2 rounded-lg border border-neutral-200 bg-white p-4 text-sm shadow-sm sm:grid-cols-[8rem_1fr]">
                    <dt class="font-medium text-neutral-500">Status</dt><dd>@include('email-logs._status', ['status' => $log->status])</dd>
                    <dt class="font-medium text-neutral-500">Dibuat</dt><dd>{{ $log->created_at->format('d M Y H:i:s') }}</dd>
                    <dt class="font-medium text-neutral-500">Terkirim</dt><dd>{{ $log->sent_at?->format('d M Y H:i:s') ?? '—' }}</dd>
                    <dt class="font-medium text-neutral-500">Dari</dt><dd class="break-all">{{ $log->from ?? '—' }}</dd>
                    <dt class="font-medium text-neutral-500">Kepada</dt><dd class="break-all">{{ $log->to ?? '—' }}</dd>
                    @if ($log->cc)<dt class="font-medium text-neutral-500">CC</dt><dd class="break-all">{{ $log->cc }}</dd>@endif
                    @if ($log->bcc)<dt class="font-medium text-neutral-500">BCC</dt><dd class="break-all">{{ $log->bcc }}</dd>@endif
                    <dt class="font-medium text-neutral-500">Subjek</dt><dd class="font-semibold text-neutral-900">{{ $log->subject ?: '(tanpa subjek)' }}</dd>
                    <dt class="font-medium text-neutral-500">Jenis</dt><dd>{{ $log->sourceLabel() }} @if ($log->source)<span class="text-xs text-neutral-400">({{ $log->source }})</span>@endif</dd>
                    <dt class="font-medium text-neutral-500">Dipicu oleh</dt><dd>{{ $log->triggeredBy?->name ?? 'Sistem (terjadwal / antrean)' }}</dd>
                    @if ($log->attachments)<dt class="font-medium text-neutral-500">Lampiran</dt><dd>{{ implode(', ', $log->attachments) }}</dd>@endif
                    @if ($log->resentFrom)<dt class="font-medium text-neutral-500">Kirim ulang dari</dt><dd><a class="text-brand-700 hover:underline" href="{{ route('email-logs.show', $log->resentFrom) }}">#{{ $log->resentFrom->id }}</a></dd>@endif
                    @if ($log->error)<dt class="font-medium text-danger-700">Error</dt><dd class="whitespace-pre-wrap break-all text-danger-800">{{ $log->error }}</dd>@endif
                </dl>

                @if ($log->status === 'pending' && $log->created_at->lt(now()->subMinutes(10)))
                    <div class="rounded-md bg-warning-50 px-4 py-3 text-sm text-warning-800">Email ini tidak pernah terkonfirmasi terkirim. Kemungkinan pengiriman gagal (mis. koneksi SMTP). Periksa penerima dan kirim ulang bila perlu.</div>
                @endif

                <div class="overflow-hidden rounded-lg border border-neutral-200 bg-white shadow-sm">
                    <div class="border-b border-neutral-200 bg-neutral-50 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-neutral-600">Isi email</div>
                    <iframe src="{{ route('email-logs.body', $log) }}" sandbox class="h-[70vh] w-full bg-white" title="Isi email"></iframe>
                </div>

                @if ($log->text_body)
                    <details class="rounded-lg border border-neutral-200 bg-white p-4 text-sm shadow-sm">
                        <summary class="cursor-pointer font-medium text-neutral-700">Versi teks</summary>
                        <pre class="mt-2 whitespace-pre-wrap text-xs text-neutral-700">{{ $log->text_body }}</pre>
                    </details>
                @endif
            </div>

            <div class="space-y-4">
                <form method="POST" action="{{ route('email-logs.resend', $log) }}" class="space-y-3 rounded-lg border border-neutral-200 bg-white p-4 shadow-sm">
                    @csrf
                    <h3 class="font-semibold text-neutral-800">Kirim ulang</h3>
                    <p class="text-xs text-neutral-500">Mengirim ulang subjek dan isi yang sama. Kosongkan untuk mengirim ke penerima asli (termasuk CC/BCC), atau isi alamat lain (pisahkan dengan koma) bila alamat sebelumnya salah. Lampiran tidak ikut dikirim ulang.</p>
                    <textarea name="recipients" rows="2" class="w-full rounded-md border-neutral-300 text-sm" placeholder="nama@contoh.com, ...">{{ old('recipients') }}</textarea>
                    <x-input-error :messages="$errors->get('recipients')" />
                    <x-button size="sm" type="submit">Kirim ulang</x-button>
                </form>

                @if ($resends->isNotEmpty())
                    <div class="rounded-lg border border-neutral-200 bg-white p-4 text-sm shadow-sm">
                        <h3 class="mb-2 font-semibold text-neutral-800">Riwayat kirim ulang</h3>
                        <ul class="space-y-1">
                            @foreach ($resends as $r)
                                <li class="flex items-center justify-between gap-2">
                                    <a href="{{ route('email-logs.show', $r) }}" class="truncate text-brand-700 hover:underline">#{{ $r->id }} · {{ $r->created_at->format('d M H:i') }} · {{ $r->to }}</a>
                                    @include('email-logs._status', ['status' => $r->status])
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
