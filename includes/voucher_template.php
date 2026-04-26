<?php
/**
 * Renders a print-friendly monthly listing fee voucher.
 *
 * @param array $voucher Row from property_vouchers joined with p.title, o.name, o.email, o.phone_number
 * @param array $options Keys: show_toolbar (bool), back_url (string|null), back_label (string)
 *   whatsapp_url (string|null), copy_text (string|null)
 *   toolbar_append_html (string) raw HTML (trusted) to append in the top toolbar
 */
function fl_render_voucher_template(array $voucher, array $options = []): void
{
    $showToolbar = (bool)($options['show_toolbar'] ?? true);
    $backUrl = $options['back_url'] ?? null;
    $backLabel = (string)($options['back_label'] ?? 'Back');
    $whatsappUrl = $options['whatsapp_url'] ?? null;
    $copyText = (string)($options['copy_text'] ?? '');
    $toolbarAppend = (string)($options['toolbar_append_html'] ?? '');

    $voucherNo = (string)($voucher['voucher_no'] ?? '');
    $amount = (float)($voucher['amount'] ?? 0);
    $status = (string)($voucher['status'] ?? 'unpaid');
    $monthLabel = !empty($voucher['billing_month']) ? date('F Y', strtotime((string)$voucher['billing_month'])) : '';
    $genLabel = !empty($voucher['generated_at']) ? date('d M Y, h:i A', strtotime((string)$voucher['generated_at'])) : '';
    $paidLabel = !empty($voucher['paid_at']) ? date('d M Y, h:i A', strtotime((string)$voucher['paid_at'])) : '';
    $propertyTitle = (string)($voucher['property_title'] ?? '');
    $ownerName = (string)($voucher['owner_name'] ?? '');
    $ownerEmail = (string)($voucher['email'] ?? '');
    $ownerPhone = (string)($voucher['phone_number'] ?? '');

    $isPaid = $status === 'paid';
    $statusText = $isPaid ? 'PAID' : 'UNPAID';
    $statusClass = $isPaid
        ? 'bg-emerald-100 text-emerald-800 border border-emerald-200'
        : 'bg-amber-100 text-amber-900 border border-amber-200';
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Voucher <?= htmlspecialchars($voucherNo) ?> - FarmLink</title>
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        colors: {
                            brand: { dark: '#064e3b', gold: '#d4af37' }
                        }
                    }
                }
            };
        </script>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
        <style>
            body { font-family: 'Inter', sans-serif; }
            @media print {
                .no-print { display: none !important; }
                body { background: #fff !important; }
            }
        </style>
    </head>
    <body class="bg-slate-50 min-h-screen">
        <?php if ($showToolbar): ?>
            <div class="no-print border-b border-slate-200 bg-white">
                <div class="max-w-3xl mx-auto px-4 py-3 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <?php if ($backUrl): ?>
                            <a href="<?= htmlspecialchars($backUrl) ?>" class="text-xs font-bold text-slate-600 hover:text-brand-dark"><?= htmlspecialchars($backLabel) ?></a>
                        <?php endif; ?>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" onclick="window.print()" class="bg-brand-dark text-white px-4 py-2 rounded-xl text-xs font-bold">Print / Save PDF</button>
                        <?php if (is_string($whatsappUrl) && $whatsappUrl !== ''): ?>
                            <a href="<?= htmlspecialchars($whatsappUrl) ?>" target="_blank" rel="noopener" class="bg-emerald-600 text-white px-4 py-2 rounded-xl text-xs font-bold">Send on WhatsApp</a>
                        <?php endif; ?>
                        <?php if ($copyText !== ''): ?>
                            <button type="button" data-copy="<?= htmlspecialchars($copyText, ENT_QUOTES) ?>" class="bg-white border border-slate-200 text-slate-800 px-4 py-2 rounded-xl text-xs font-bold">Copy message</button>
                        <?php endif; ?>
                        <?= $toolbarAppend ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="max-w-3xl mx-auto px-4 py-8">
            <div class="bg-white rounded-[28px] border border-slate-200 shadow-sm overflow-hidden">
                <div class="bg-gradient-to-r from-brand-dark to-emerald-800 px-8 py-7 text-white">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-[10px] font-black tracking-[0.3em] uppercase text-emerald-100/80">Farmlink</p>
                            <h1 class="text-2xl md:text-3xl font-black leading-tight mt-1">Listing Maintenance Voucher</h1>
                            <p class="text-sm text-emerald-100/90 mt-2 font-medium">Monthly platform fee for approved farmhouse listing</p>
                        </div>
                        <div class="text-right">
                            <p class="text-[10px] font-black uppercase text-emerald-100/80">Voucher</p>
                            <p class="text-lg font-black tracking-tight"><?= htmlspecialchars($voucherNo) ?></p>
                        </div>
                    </div>
                </div>

                <div class="px-8 py-6 space-y-6">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <p class="text-xs font-black text-slate-400 uppercase tracking-widest">Billing period</p>
                            <p class="text-lg font-black text-slate-900 mt-0.5"><?= htmlspecialchars($monthLabel) ?></p>
                        </div>
                        <div class="inline-flex items-center">
                            <span class="px-3 py-1.5 rounded-full text-xs font-black <?= $statusClass ?>"><?= htmlspecialchars($statusText) ?></span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                            <p class="text-[10px] font-black text-slate-400 uppercase">Property</p>
                            <p class="text-sm font-extrabold text-slate-900 mt-1"><?= htmlspecialchars($propertyTitle) ?></p>
                        </div>
                        <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                            <p class="text-[10px] font-black text-slate-400 uppercase">Owner</p>
                            <p class="text-sm font-extrabold text-slate-900 mt-1"><?= htmlspecialchars($ownerName) ?></p>
                            <?php if ($ownerEmail !== ''): ?>
                                <p class="text-xs text-slate-600 mt-1"><?= htmlspecialchars($ownerEmail) ?></p>
                            <?php endif; ?>
                            <?php if ($ownerPhone !== ''): ?>
                                <p class="text-xs text-slate-600 mt-1">Phone: <?= htmlspecialchars($ownerPhone) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 p-5 flex items-center justify-between">
                        <div>
                            <p class="text-[10px] font-black text-slate-400 uppercase">Amount due</p>
                            <p class="text-3xl font-black text-brand-dark mt-1">Rs. <?= number_format($amount, 0) ?></p>
                            <p class="text-xs text-slate-500 mt-1">Standard monthly listing fee (as per FarmLink plan)</p>
                        </div>
                        <div class="text-right text-xs text-slate-500">
                            <p>Generated: <span class="font-bold text-slate-700"><?= htmlspecialchars($genLabel) ?></span></p>
                            <?php if ($isPaid && $paidLabel !== ''): ?>
                                <p class="mt-1">Recorded paid: <span class="font-bold text-emerald-700"><?= htmlspecialchars($paidLabel) ?></span></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-dashed border-amber-200 bg-amber-50/60 p-4 text-xs text-amber-950 leading-relaxed">
                        <p class="font-black text-amber-900 mb-1">How to pay</p>
                        <p>Please send your payment to the FarmLink account details shared by admin (JazzCash / bank transfer / other — confirm with the admin team). After payment, share the receipt screenshot on WhatsApp for faster confirmation.</p>
                    </div>

                    <div class="text-[11px] text-slate-400 border-t border-slate-100 pt-4">
                        This is a system-generated statement for bookkeeping. For questions, contact FarmLink support.
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php if ($showToolbar && $copyText !== ''): ?>
        <script>
        document.querySelectorAll('[data-copy]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const text = btn.getAttribute('data-copy') || '';
                if (!text) return;
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(text).then(function () {
                        btn.textContent = 'Copied';
                        setTimeout(function () { btn.textContent = 'Copy message'; }, 1200);
                    });
                } else {
                    const ta = document.createElement('textarea');
                    ta.value = text;
                    document.body.appendChild(ta);
                    ta.select();
                    try { document.execCommand('copy'); } catch (e) {}
                    document.body.removeChild(ta);
                    btn.textContent = 'Copied';
                    setTimeout(function () { btn.textContent = 'Copy message'; }, 1200);
                }
            });
        });
        </script>
    <?php endif; ?>
    <?php
}
