@php
$styles = ['sent' => 'bg-success-100 text-success-800', 'failed' => 'bg-danger-100 text-danger-800', 'pending' => 'bg-warning-100 text-warning-800'];
$labels = ['sent' => 'Terkirim', 'failed' => 'Gagal', 'pending' => 'Belum terkonfirmasi'];
@endphp
<span class="inline-flex whitespace-nowrap rounded-full px-2 py-1 text-xs font-medium {{ $styles[$status] ?? 'bg-neutral-100 text-neutral-700' }}">{{ $labels[$status] ?? $status }}</span>
