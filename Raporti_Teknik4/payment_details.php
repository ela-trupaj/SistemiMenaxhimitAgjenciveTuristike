<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require_staff();

require __DIR__ . '/includes/layout.php';

$isAdmin = (int)current_user()['roli_id'] === ROLE_ADMIN;

// Marrja e te dhenave te pageses
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1]
]);

$stmt = $db->prepare("
    SELECT p.*, u.emri AS klienti, u.email,
           o.titulli AS oferta, r.cmimi_per_person,
           o.data_nisjes, o.data_kthimit,
           d.emri AS destinacioni, d.shteti,
           r.numri_personave, r.statusi AS rezervimi_status
    FROM pagesat p
    JOIN rezervimet r ON r.id = p.rezervimi_id
    JOIN perdoruesit u ON u.id = r.perdoruesi_id
    JOIN ofertat o ON o.id = r.oferta_id
    JOIN destinacionet d ON d.id = o.destinacioni_id
    WHERE p.id = ?
");

$stmt->execute([$id ?: 0]);
$payment = $stmt->fetch();

if (!$payment) {
    http_response_code(404);
    exit('Pagesa nuk ekziston.');
}

// Kodet identifikuese
$paymentCode = 'PAY-' . str_pad((string)$payment['id'], 4, '0', STR_PAD_LEFT);
$bookingCode = 'REZ-' . str_pad((string)$payment['rezervimi_id'], 4, '0', STR_PAD_LEFT);

// Formatimi i te dhenave
function payment_status_label(?string $status): string
{
    return match ($status) {
        'Ne pritje' => 'Në pritje',
        'Deshtuar' => 'Dështuar',
        default => $status ?? '—'
    };
}

function payment_status_class(?string $status): string
{
    return match ($status) {
        'Paguar' => 'success',
        'Ne pritje' => 'warning',
        'Deshtuar' => 'error',
        default => ''
    };
}

function payment_method_label(string $method): string
{
    return match ($method) {
        'Cash' => 'Para të gatshme',
        'Transfer' => 'Transfer bankar',
        default => $method
    };
}

function payment_money(float $amount): string
{
    return number_format($amount, 2) . ' €';
}

function payment_date(?string $date, bool $withTime = false): string
{
    return $date ? date($withTime ? 'd.m.Y H:i' : 'd.m.Y', strtotime($date)) : '—';
}

// Historiku i pagesave
$stmt = $db->prepare("
    SELECT *
    FROM pagesat
    WHERE rezervimi_id = ?
    ORDER BY data_pageses DESC, id DESC
");

$stmt->execute([$payment['rezervimi_id']]);
$paymentHistory = $stmt->fetchAll();

// Llogaritja e pagesave te realizuara
$stmt = $db->prepare("
    SELECT COALESCE(SUM(shuma), 0)
    FROM pagesat
    WHERE rezervimi_id = ? AND statusi = 'Paguar'
");

$stmt->execute([$payment['rezervimi_id']]);
$totalPaid = (float)$stmt->fetchColumn();

// Permbledhja financiare
$totalAmount = round((float)$payment['cmimi_per_person'] * (int)$payment['numri_personave'], 2);
$remainingAmount = max(0, round($totalAmount - $totalPaid, 2));
$overpaidAmount = max(0, round($totalPaid - $totalAmount, 2));
$percentage = $totalAmount > 0 ? min(100, ($totalPaid / $totalAmount) * 100) : 0;

// Gjendja financiare e rezervimit
if ($payment['rezervimi_status'] === 'Anuluar') {
    $financialStatus = 'Rezervim i anuluar';
    $financialClass = 'error';
} elseif ($overpaidAmount > 0) {
    $financialStatus = 'Pagesë mbi vlerën e rezervimit';
    $financialClass = 'warning';
} elseif ($remainingAmount === 0.0 || $remainingAmount === 0) {
    $financialStatus = 'Plotësisht i paguar';
    $financialClass = 'success';
} elseif ($totalPaid > 0) {
    $financialStatus = 'Pjesërisht i paguar';
    $financialClass = 'warning';
} else {
    $financialStatus = 'I papaguar';
    $financialClass = 'error';
}

// Kthimi sipas rolit
$backLink = $isAdmin
    ? 'admin/admin_payments.php'
    : 'staff/staff_payments.php';

page_top('Detajet e pagesës');
?>

<div class="payment-details-page">

    <!-- Titulli i faqes -->
    <div class="section-intro">
        <div>
            <div class="eyebrow dark">LUNÉA Voyages / PAGESAT</div>
            <h1>Detajet e pagesës</h1>
            <p>Informacioni i plotë i transaksionit <?= e($paymentCode) ?>.</p>
        </div>

        <a class="btn ghost" href="<?= e(BASE_URL . $backLink) ?>">
            <i class="bx bx-arrow-back"></i>
            Kthehu te pagesat
        </a>
    </div>

    <!-- Permbledhja e pageses -->
    <section class="payment-summary">
        <div class="payment-summary-icon">
            <i class="bx bx-wallet"></i>
        </div>

        <div class="payment-summary-content">
            <span>Shuma e pagesës</span>
            <strong><?= e(payment_money((float)$payment['shuma'])) ?></strong>
            <span><?= e(payment_method_label($payment['metoda'])) ?></span>
        </div>

        <span class="badge <?= e(payment_status_class($payment['statusi'])) ?>">
            <?= e(payment_status_label($payment['statusi'])) ?>
        </span>
    </section>

    <!-- Informacioni i pageses -->
    <section class="panel payment-section">
        <div class="payment-section-title">
            <i class="bx bx-credit-card"></i>
            <h2>Informacioni i pagesës</h2>
        </div>

        <div class="booking-detail-grid">
            <?php foreach ([
                'Kodi i pagesës' => $paymentCode,
                'Kodi i rezervimit' => $bookingCode,
                'Metoda e pagesës' => payment_method_label($payment['metoda']),
                'Data e regjistrimit' => payment_date($payment['data_pageses'], true),
                'Shuma e pagesës' => payment_money((float)$payment['shuma'])
            ] as $label => $value): ?>
                <div>
                    <span class="muted"><?= e($label) ?></span>
                    <strong><?= e($value) ?></strong>
                </div>
            <?php endforeach; ?>

            <div>
                <span class="muted">Statusi i pagesës</span>
                <span class="badge <?= e(payment_status_class($payment['statusi'])) ?>">
                    <?= e(payment_status_label($payment['statusi'])) ?>
                </span>
            </div>
        </div>
    </section>

    <!-- Informacioni i klientit dhe rezervimit -->
    <section class="panel payment-section">
        <div class="payment-section-title">
            <i class="bx bx-user"></i>
            <h2>Klienti dhe rezervimi</h2>
        </div>

        <div class="booking-detail-grid">
            <?php foreach ([
                'Emri i klientit' => $payment['klienti'],
                'Email' => $payment['email'],
                'Oferta turistike' => $payment['oferta'],
                'Destinacioni' => $payment['destinacioni'] . ', ' . $payment['shteti'],
                'Numri i udhëtarëve' => $payment['numri_personave'] . ' persona',
                'Çmimi për person' => payment_money((float)$payment['cmimi_per_person']),
                'Data e nisjes' => payment_date($payment['data_nisjes']),
                'Data e kthimit' => payment_date($payment['data_kthimit']),
                'Statusi i rezervimit' => payment_status_label($payment['rezervimi_status'])
            ] as $label => $value): ?>
                <div>
                    <span class="muted"><?= e($label) ?></span>
                    <strong><?= e($value) ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Permbledhja financiare -->
    <section class="panel payment-section">
        <div class="payment-section-title">
            <i class="bx bx-calculator"></i>
            <h2>Përmbledhja financiare</h2>
        </div>

        <div class="payment-finance">
            <div class="payment-finance-row">
                <span>Vlera totale e rezervimit</span>
                <strong><?= e(payment_money($totalAmount)) ?></strong>
            </div>

            <div class="payment-finance-row">
                <span>Gjithsej paguar</span>
                <strong class="payment-paid"><?= e(payment_money($totalPaid)) ?></strong>
            </div>

            <div class="payment-progress">
                <div class="payment-progress-fill" style="width: <?= e(number_format($percentage, 2, '.', '')) ?>%"></div>
            </div>

            <p class="payment-progress-text">
                <?= e(number_format($percentage, 2)) ?>% e vlerës së rezervimit është paguar.
            </p>

            <?php if ($payment['rezervimi_status'] !== 'Anuluar'): ?>
                <div class="payment-finance-row payment-remaining">
                    <span>Shuma e mbetur</span>
                    <strong><?= e(payment_money($remainingAmount)) ?></strong>
                </div>

                <?php if ($overpaidAmount > 0): ?>
                    <div class="payment-finance-row">
                        <span>Shuma e paguar tepër</span>
                        <strong><?= e(payment_money($overpaidAmount)) ?></strong>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <span class="badge <?= e($financialClass) ?>">
                <?= e($financialStatus) ?>
            </span>

            <?php if ($payment['rezervimi_status'] === 'Anuluar' && $totalPaid > 0): ?>
                <div class="payment-warning">
                    <i class="bx bx-info-circle"></i>
                    <p>
                        Ky rezervim është anuluar, por përmban pagesa të realizuara
                        në vlerë prej <?= e(payment_money($totalPaid)) ?>.
                        Duhet të shqyrtohet mundësia e rimbursimit.
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Historiku i pagesave -->
    <section class="panel payment-section">
        <div class="payment-section-title">
            <i class="bx bx-history"></i>
            <h2>Historiku i pagesave</h2>
        </div>

        <p class="muted">Të gjitha transaksionet e rezervimit <?= e($bookingCode) ?>.</p>

        <div class="payment-history-wrapper">
            <table class="payment-history-table">
                <thead>
                    <tr>
                        <th>Kodi</th>
                        <th>Data</th>
                        <th>Metoda</th>
                        <th>Shuma</th>
                        <th>Statusi</th>
                        <th>Dokumenti</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($paymentHistory as $item): ?>
                        <tr>
                            <td>PAY-<?= e(str_pad((string)$item['id'], 4, '0', STR_PAD_LEFT)) ?></td>
                            <td><?= e(payment_date($item['data_pageses'])) ?></td>
                            <td><?= e(payment_method_label($item['metoda'])) ?></td>
                            <td><?= e(payment_money((float)$item['shuma'])) ?></td>

                            <td>
                                <span class="badge <?= e(payment_status_class($item['statusi'])) ?>">
                                    <?= e(payment_status_label($item['statusi'])) ?>
                                </span>
                            </td>

                            <td>
                                <?php if ($item['statusi'] === 'Paguar'): ?>
                                    <a href="<?= e(BASE_URL) ?>documents/payment_pdf.php?id=<?= e($item['id']) ?>">
                                        <i class="bx bxs-file-pdf"></i>
                                        PDF
                                    </a>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Veprimet -->
    <div class="payment-detail-actions">
        <?php if ($payment['statusi'] === 'Paguar'): ?>
            <a class="btn primary" href="<?= e(BASE_URL) ?>documents/payment_pdf.php?id=<?= e($payment['id']) ?>">
                <i class="bx bxs-file-pdf"></i>
                Shkarko PDF
            </a>
        <?php endif; ?>

        <?php if ($isAdmin && $payment['statusi'] !== 'Paguar' && $payment['rezervimi_status'] !== 'Anuluar'): ?>
            <a class="btn ghost" href="<?= e(BASE_URL) ?>admin/admin_payments.php?action=edit&amp;id=<?= e($payment['id']) ?>">
                <i class="bx bx-edit-alt"></i>
                Ndrysho pagesën
            </a>
        <?php endif; ?>

        <a class="btn ghost" href="<?= e(BASE_URL) ?>reservation_details.php?id=<?= e($payment['rezervimi_id']) ?>">
            <i class="bx bx-show"></i>
            Shiko rezervimin
        </a>
    </div>
</div>

<?php page_bottom(); ?>
