@use('App\Enums\InvoiceItemType')
@use('App\Enums\PaymentStatus')

<x-layouts.admin :title="'Tagihan '.$invoice->number">
    <x-page-header :title="$invoice->contract->tenant->full_name.' · '.$invoice->periodLabel()"
                   :description="$invoice->contract->room->name.' · '.$invoice->number"
                   :back="route('admin.tagihan.index')" back-label="Semua tagihan">
        <x-slot:badge><x-badge :color="$invoice->status->color()">{{ $invoice->status->label() }}</x-badge></x-slot:badge>
        <x-slot:actions>
            @if ($reminderUrl)
                <a href="{{ $reminderUrl }}" target="_blank" rel="noopener" class="btn btn-outline"><x-lucide-message-circle />Kirim pengingat WhatsApp</a>
            @endif
            @can('downloadReceipt', $invoice)
                <a href="{{ route('dokumen.kuitansi', $invoice) }}" class="btn btn-primary"><x-lucide-download />Unduh kuitansi</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @foreach (['invoice', 'payment', 'item', 'type'] as $key)
        @error($key)<div class="mb-6 rounded-xl border border-danger-line bg-danger-soft px-4 py-3 text-sm text-danger" role="alert">{{ $message }}</div>@enderror
    @endforeach

    {{-- Bukti transfer yang perlu diverifikasi --}}
    @if ($pendingPayment)
        <section class="mb-6 rounded-xl border border-warn-line bg-warn-soft p-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="font-bold text-warn">Bukti transfer menunggu verifikasi</h2>
                    <p class="num mt-1 text-sm">
                        @rupiah($pendingPayment->amount) · ditransfer {{ $pendingPayment->paid_on->translatedFormat('j F Y') }}
                        · diunggah {{ $pendingPayment->created_at->diffForHumans() }}
                    </p>
                    @if ($pendingPayment->note)
                        <p class="mt-1 text-sm">Catatan penyewa: {{ $pendingPayment->note }}</p>
                    @endif
                    @if ($pendingPayment->amount > $invoice->total)
                        <p class="mt-1 text-sm font-semibold">Jumlah transfer lebih @rupiah($pendingPayment->amount - $invoice->total) dari total tagihan.</p>
                    @endif
                </div>
                <a href="{{ route('dokumen.bukti', $pendingPayment) }}" target="_blank" rel="noopener" class="btn btn-outline bg-white"><x-lucide-image />Lihat bukti</a>
            </div>
            <div class="mt-4 flex flex-wrap items-start gap-3 border-t border-warn-line pt-4" x-data="{ reject: @js($errors->has('reason')) }">
                <form method="POST" action="{{ route('admin.tagihan.pembayaran.terima', [$invoice, $pendingPayment]) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary"><x-lucide-check />Terima, tandai lunas</button>
                </form>
                <button type="button" class="btn btn-outline bg-white" x-show="! reject" @click="reject = true">Tolak</button>
                <form x-show="reject" x-cloak method="POST" action="{{ route('admin.tagihan.pembayaran.tolak', [$invoice, $pendingPayment]) }}" class="flex w-full flex-wrap items-end gap-3">
                    @csrf
                    <div class="min-w-64 flex-1">
                        <x-input name="reason" label="Alasan penolakan" required placeholder="Contoh: nominal tidak sesuai, foto tidak terbaca" class="bg-white" />
                    </div>
                    <button type="submit" class="btn border-danger-line bg-white text-danger hover:bg-danger-soft">Tolak bukti</button>
                </form>
            </div>
        </section>
    @endif

    <div class="grid gap-6 lg:grid-cols-[1fr_340px]">
        <div class="space-y-6">
            {{-- Rincian --}}
            <section class="panel">
                <div class="flex flex-wrap items-baseline justify-between gap-2 border-b border-line px-5 py-4">
                    <h2 class="font-bold">Rincian tagihan</h2>
                    <p class="text-sm text-ink-soft">{{ $invoice->period_start->translatedFormat('j M') }} – {{ $invoice->period_end->translatedFormat('j M Y') }}</p>
                </div>
                <table class="w-full text-sm">
                    <tbody class="divide-y divide-line">
                        @foreach ($invoice->items as $item)
                            <tr>
                                <td class="px-5 py-3">
                                    {{ $item->description }}
                                    <span class="block text-xs text-ink-soft">{{ $item->type->label() }}</span>
                                </td>
                                <td @class(['num px-3 py-3 text-right', 'text-primary' => $item->amount < 0])>@rupiah($item->amount)</td>
                                <td class="w-12 pr-3 text-right">
                                    @if (! $invoice->isPaid() && $item->type !== InvoiceItemType::Sewa)
                                        <form method="POST" action="{{ route('admin.tagihan.komponen.destroy', [$invoice, $item]) }}">
                                            @csrf @method('DELETE')
                                            <button class="rounded p-1 text-ink-soft hover:text-danger" title="Hapus komponen"><x-lucide-x class="size-4" /><span class="sr-only">Hapus {{ $item->description }}</span></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        @if ($invoice->late_fee > 0)
                            <tr>
                                <td class="px-5 py-3 text-danger">Denda keterlambatan</td>
                                <td class="num px-3 py-3 text-right text-danger">@rupiah($invoice->late_fee)</td>
                                <td></td>
                            </tr>
                        @endif
                    </tbody>
                    <tfoot>
                        <tr class="border-t border-line bg-mist">
                            <td class="px-5 py-3.5 font-bold">Total</td>
                            <td class="num px-3 py-3.5 text-right text-lg font-extrabold">@rupiah($invoice->total)</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>

                @can('update', $invoice)
                    <form method="POST" action="{{ route('admin.tagihan.komponen.store', $invoice) }}" class="grid gap-3 border-t border-line p-5 sm:grid-cols-[150px_1fr_150px_auto] sm:items-end">
                        @csrf
                        <x-select name="type" label="Tambah biaya"
                                  :options="collect(InvoiceItemType::extras())->mapWithKeys(fn ($type) => [$type->value => $type->label()])" />
                        <x-input name="description" label="Keterangan" placeholder="Listrik November (120 kWh)" required />
                        <x-input name="amount" label="Jumlah" prefix="Rp" inputmode="numeric" class="num" required />
                        <button type="submit" class="btn btn-outline"><x-lucide-plus />Tambah</button>
                    </form>
                @endcan
            </section>

            {{-- Riwayat pembayaran --}}
            <section class="panel">
                <h2 class="border-b border-line px-5 py-4 font-bold">Riwayat pembayaran</h2>
                @if ($invoice->payments->isEmpty())
                    <p class="px-5 py-6 text-sm text-ink-soft">Belum ada pembayaran untuk tagihan ini.</p>
                @else
                    <ul class="divide-y divide-line text-sm">
                        @foreach ($invoice->payments as $payment)
                            <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5">
                                <div>
                                    <p class="num font-semibold">@rupiah($payment->amount) <span class="font-normal text-ink-soft">· {{ $payment->method->label() }} · {{ $payment->paid_on->translatedFormat('j M Y') }}</span></p>
                                    @if ($payment->receipt_number)
                                        <p class="text-ink-soft">Kuitansi {{ $payment->receipt_number }}, diverifikasi {{ $payment->verifier?->name }}</p>
                                    @elseif ($payment->status === PaymentStatus::Ditolak)
                                        <p class="text-danger">Ditolak: {{ $payment->reject_reason }}</p>
                                    @endif
                                </div>
                                <div class="flex items-center gap-3">
                                    @can('viewProof', $payment)
                                        <a href="{{ route('dokumen.bukti', $payment) }}" target="_blank" rel="noopener" class="font-semibold text-primary">Bukti</a>
                                    @endcan
                                    <x-badge :color="$payment->status->color()">{{ $payment->status->label() }}</x-badge>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <aside class="space-y-6">
            <section class="panel p-5 text-sm">
                <dl class="space-y-3">
                    <div class="flex justify-between gap-3"><dt class="text-ink-soft">Jatuh tempo</dt><dd class="font-semibold">{{ $invoice->due_date->translatedFormat('j F Y') }}</dd></div>
                    @if ($invoice->paid_at)
                        <div class="flex justify-between gap-3"><dt class="text-ink-soft">Dibayar</dt><dd class="font-semibold">{{ $invoice->paid_at->translatedFormat('j F Y') }}</dd></div>
                    @endif
                    <div class="flex justify-between gap-3"><dt class="text-ink-soft">Kontrak</dt><dd><a href="{{ route('admin.kontrak.show', $invoice->contract) }}" class="font-semibold text-primary">{{ $invoice->contract->number }}</a></dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-ink-soft">WhatsApp</dt><dd class="font-semibold">{{ $invoice->contract->tenant->phone }}</dd></div>
                </dl>
                @if ($lateFeeRule && ! $invoice->isPaid())
                    <p class="mt-4 border-t border-line pt-4 text-ink-soft">{{ $lateFeeRule }}</p>
                @endif
            </section>

            @unless ($invoice->isPaid())
                <form method="POST" action="{{ route('admin.tagihan.tunai', $invoice) }}" class="panel space-y-4 p-5">
                    @csrf
                    <h2 class="font-bold">Catat pembayaran tunai</h2>
                    <x-input name="amount" id="cash-amount" label="Jumlah diterima" prefix="Rp" inputmode="numeric" class="num" required :value="\App\Support\Rupiah::input($invoice->total)" />
                    <x-input name="paid_on" label="Tanggal bayar" type="date" required :value="today()->toDateString()" />
                    <x-input name="note" label="Catatan" placeholder="opsional" />
                    <button type="submit" class="btn btn-primary w-full">Simpan & tandai lunas</button>
                </form>
            @endunless
        </aside>
    </div>
</x-layouts.admin>
