<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require_staff();

require __DIR__ . '/includes/entities.php';
require __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/upload.php';

// Marrja e modulit dhe veprimit
$entity = (string)($_GET['entity'] ?? '');
$action = (string)($_GET['action'] ?? 'list');
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

if (!isset($entities[$entity])) {
    http_response_code(404);
    exit('Moduli nuk ekziston.');
}
if (!in_array($action, ['list', 'create', 'edit'], true)) {
    http_response_code(404);
    exit('Veprim i panjohur.');
}

$meta = $entities[$entity];
// Fushat që shfaqen në tabelën e regjistrave
$listFields = $meta['fields'];

if ($entity === 'rezervimet') {
    $listFields['perdoruesi_id'][0] = 'Klienti';
}

if ($entity === 'destinacionet') {
    $listFields = array_intersect_key($meta['fields'], array_flip(['emri', 'statusi']));
}

$hasDetails = in_array($entity, ['destinacionet', 'ofertat', 'rezervimet', 'pagesat'], true);

if ($entity === 'ofertat') {
    $visibleFields = [
        'titulli',
        'cmimi',
        'kapaciteti',
        'data_nisjes',
        'data_kthimit',
        'statusi'
    ];

    $listFields = [];

    foreach ($visibleFields as $field) {
        if (isset($meta['fields'][$field])) {
            $listFields[$field] = $meta['fields'][$field];
        }
    }
}
$descriptions = [
    'destinacionet' => 'Organizo dhe përditëso destinacionet turistike në një vend.',
    'ofertat' => 'Krijo dhe menaxho ofertat për udhëtime të paharrueshme.',
    'rezervimet' => 'Monitoro dhe menaxho rezervimet e klientëve.',
    'pagesat' => 'Menaxho pagesat dhe përcill statusin e transaksioneve.'
];

$user = current_user();
$roleId = (int)($user['roli_id'] ?? 0);
$isAdmin = $roleId === ROLE_ADMIN;

// Autorizimet e stafit
$staffPermissions = [
    'destinacionet' => ['list'],
    'ofertat' => ['list', 'create', 'edit'],
    'rezervimet' => ['list', 'create', 'edit'],
    'pagesat' => ['list', 'create']
];

// Kontrollimi i autorizimeve
function can_manage(string $entity, string $action, bool $isAdmin, array $staffPermissions): bool
{
    if ($isAdmin) {
        return in_array($action, ['list', 'create', 'edit', 'delete'], true);
    }
    return in_array($action, $staffPermissions[$entity] ?? [], true);
}

if (!can_manage($entity, $action, $isAdmin, $staffPermissions)) {
    http_response_code(403);
    exit('Nuk keni autorizim për këtë veprim.');
}

$errors = [];
$record = [];
$rows = [];

// Përgatitja e formularit të pagesës nga rezervimi
if ($entity === 'pagesat' && $action === 'create' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $bookingId = filter_var($_GET['rezervimi_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($bookingId) {
        $stmt = $db->prepare("
            SELECT r.id, r.statusi,
                   r.cmimi_per_person * r.numri_personave AS cmimi_total,
                   COALESCE((
                       SELECT SUM(p.shuma)
                       FROM pagesat p
                       WHERE p.rezervimi_id = r.id
                       AND p.statusi IN ('Paguar', 'Ne pritje')
                   ), 0) AS shuma_angazhuar
            FROM rezervimet r
            JOIN ofertat o ON o.id = r.oferta_id
            WHERE r.id = ?
        ");

        $stmt->execute([$bookingId]);
        $booking = $stmt->fetch();

        if (!$booking) {
            http_response_code(404);
            exit('Rezervimi nuk ekziston.');
        }

        $remainingAmount = max(0, round((float)$booking['cmimi_total'] - (float)$booking['shuma_angazhuar'], 2));

        if ($booking['statusi'] === 'Anuluar' || $remainingAmount <= 0) {
            flash('Nuk mund të regjistrohet pagesë për këtë rezervim.', 'error');
            redirect(BASE_URL . 'reservation_details.php?id=' . $bookingId);
        }

        $record['rezervimi_id'] = $bookingId;
        $record['shuma'] = number_format($remainingAmount, 2, '.', '');
        $record['statusi'] = 'Ne pritje';
    }
}

// Përpunimi i formularit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $operation = (string)($_POST['operation'] ?? '');

    // Fshirja e regjistrit
    if ($operation === 'delete') {
        if (!can_manage($entity, 'delete', $isAdmin, $staffPermissions)) {
            http_response_code(403);
            exit('Nuk keni autorizim për fshirje.');
        }
        if (!$id) {
            http_response_code(400);
            exit('ID e pavlefshme.');
        }
        try {
            flash(delete_entity($db, $entity, $id) ? 'Regjistri u fshi.' : 'Regjistri nuk ekziston.');
        } catch (PDOException $e) {
            error_log($e->getMessage());
            flash('Nuk mund të fshihet regjistri. Kontrolloni të dhënat e lidhura.', 'error');
        } catch (RuntimeException $e) {
            flash($e->getMessage(), 'error');
        }
        redirect(BASE_URL . 'manage.php?entity=' . $entity);
    }

    // Shtimi dhe ndryshimi i regjistrit
    if ($operation === 'save') {
        if ($action === 'create') {
            $requestedAction = 'create';
        } elseif ($action === 'edit') {
            $requestedAction = 'edit';
        } else {
            http_response_code(400);
            exit('Veprim i pavlefshëm për ruajtje.');
        }

        if (!can_manage($entity, $requestedAction, $isAdmin, $staffPermissions)) {
            http_response_code(403);
            exit('Nuk keni autorizim për ruajtje.');
        }
        if ($requestedAction === 'edit' && !$id) {
            http_response_code(400);
            exit('ID e pavlefshme.');
        }

        $input = $_POST;
        unset($input['foto']);
        $newPhoto = null;

        // Ngarkimi i fotografive për destinacionet dhe ofertat
        if (in_array($entity, ['destinacionet', 'ofertat'], true)) {
            if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
                try {
                    $newPhoto = $entity === 'destinacionet'
                        ? upload_destination_image($_FILES['foto'])
                        : upload_offer_image($_FILES['foto']);

                    $input['foto'] = $newPhoto;
                } catch (RuntimeException $e) {
                    $errors['foto'] = $e->getMessage();
                }
            }
        }

        // Ruajtja në databazë
        if (!$errors) {
            $errors = persist_entity(
                $db,
                $entity,
                $meta['fields'],
                $input,
                $requestedAction === 'edit' ? $id : null,
                true
            );
        }

        // Largo fotografinë e re nëse ruajtja dështon
        if ($errors && $newPhoto !== null) {
            $path = __DIR__ . '/' . $newPhoto;

            if (is_file($path)) {
                unlink($path);
            }
        }

        if (!$errors) {
            flash('Të dhënat u ruajtën me sukses.');
            redirect(BASE_URL . 'manage.php?entity=' . $entity);
        }
    } elseif ($operation !== 'delete') {
        http_response_code(400);
        exit('Operacion i panjohur.');
    }
}

// Marrja e regjistrit për ndryshim
if ($action === 'edit') {
    if (!$id) {
        http_response_code(400);
        exit('ID e pavlefshme.');
    }
    $stmt = $db->prepare('SELECT * FROM ' . $entity . ' WHERE id = ?');
    $stmt->execute([$id]);
    $record = $stmt->fetch();

    if (!$record) {
        http_response_code(404);
        exit('Regjistri nuk ekziston.');
    }

    // Ndalimi i hapjes së formularit për pagesat e mbrojtura
    if ($entity === 'pagesat') {
        $stmt = $db->prepare('SELECT statusi FROM rezervimet WHERE id = ?');
        $stmt->execute([$record['rezervimi_id']]);
        if ($record['statusi'] === 'Paguar' || $stmt->fetchColumn() === 'Anuluar') {
            flash('Kjo pagesë nuk mund të ndryshohet.', 'error');
            redirect(BASE_URL . 'payment_details.php?id=' . $id);
        }
    }
}

// Marrja e itinerarit të ofertës
$itinerary = [];
if ($entity === 'ofertat' && in_array($action, ['create', 'edit'], true)) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $itinerary = is_array($_POST['itinerari'] ?? null) ? $_POST['itinerari'] : [];
    } elseif ($id && $action === 'edit') {
        $stmt = $db->prepare(
            'SELECT titulli, pershkrimi 
             FROM itineraret 
             WHERE oferta_id = ? 
             ORDER BY dita');
        $stmt->execute([$id]);
        $itinerary = $stmt->fetchAll();
    }
}

// Marrja e regjistrave
if ($action === 'list') {
    $rows = $db->query($meta['list'])->fetchAll();
    if ($entity === 'pagesat') {
        $rows = $db->query(
            "SELECT p.*, u.emri AS klienti, o.titulli AS oferta, r.statusi AS rezervimi_status
            FROM pagesat p JOIN rezervimet r ON r.id = p.rezervimi_id
            JOIN perdoruesit u ON u.id = r.perdoruesi_id
            JOIN ofertat o ON o.id = r.oferta_id ORDER BY p.id DESC"
        )->fetchAll();
        $paymentStats = ['Gjithsej pagesa' => count($rows), 'Paguar' => 0, 'Ne pritje' => 0, 'Deshtuar' => 0];
        $paidTotal = 0;
        foreach ($rows as $row) {
            if (isset($paymentStats[$row['statusi']])) {
                $paymentStats[$row['statusi']]++;
            }
            if ($row['statusi'] === 'Paguar') {
                $paidTotal += (float)$row['shuma'];
            }
        }
    }
    if ($entity === 'rezervimet') {
        $rows = $db->query(
            "SELECT r.*, u.emri AS perdoruesi, o.titulli AS oferta,
            r.cmimi_per_person * r.numri_personave AS cmimi_total
            FROM rezervimet r 
            JOIN perdoruesit u 
            ON u.id = r.perdoruesi_id
            JOIN ofertat o ON o.id = r.oferta_id 
            ORDER BY r.id DESC"
        )->fetchAll();
        $bookingStats = ['Gjithsej rezervime' => count($rows), 'Konfirmuar' => 0, 'Ne pritje' => 0, 'Anuluar' => 0];
        $confirmedValue = 0;
        $confirmedPeople = 0;
        foreach ($rows as $row) {
            if ($row['statusi'] === 'Konfirmuar') {
                $confirmedValue += (float)$row['cmimi_total'];
                $confirmedPeople += (int)$row['numri_personave'];
            }
            if (isset($bookingStats[$row['statusi']])) {
                $bookingStats[$row['statusi']]++;
            }
        }
    }
}

$canEdit = can_manage($entity, 'edit', $isAdmin, $staffPermissions);
$canDelete = can_manage($entity, 'delete', $isAdmin, $staffPermissions);

// Modulet me dokumente PDF
$hasDocuments = in_array($entity, ['rezervimet', 'pagesat'], true);

page_top($meta['title']);
?>

<!-- Titulli i modulit -->
<div class="section-intro">
    <div>
        <div class="eyebrow dark">LUNÉA Voyages / MENAXHIMI</div>
        <h1><?= e($meta['title']) ?></h1>
        <p class="muted"><?= e($descriptions[$entity] ?? '') ?></p>
    </div>
    <?php if ($action === 'list'): ?>
        <?php if (can_manage($entity, 'create', $isAdmin, $staffPermissions)): ?>
            <a class="btn primary" href="?entity=<?= e($entity) ?>&action=create">
                <i class="bx bx-plus">
                </i>
                <?= $entity === 'rezervimet' ? 'Rezervim i ri' : ($entity === 'pagesat' ? 'Pagesë e re' : 'Shto të re') ?>
            </a>
        <?php endif; ?>
    <?php else: ?>
        <a class="btn ghost" href="?entity=<?= e($entity) ?>">
            <i class="bx bx-arrow-back">
            </i>
            Kthehu
        </a>
    <?php endif; ?>
</div>

<?php if ($action === 'list'): ?>
    <?php if ($entity === 'rezervimet'): ?>
        <!-- Statistikat e rezervimeve -->
        <div class="booking-stats">
            <?php foreach ($bookingStats as $label => $total): ?>
                <?php $icon = match ($label) {
                    'Konfirmuar' => 'bx-check-circle', 'Ne pritje' => 'bx-time-five',
                    'Anuluar' => 'bx-x-circle', default => 'bx-calendar'
                }; ?>
                <div class="stat-card booking-kpi <?= match ($label) { 'Konfirmuar' => 'confirmed', 'Ne pritje' => 'pending', 'Anuluar' => 'cancelled', default => 'total' } ?>">
                    <div class="stat-top">
                        <span><?= e($label === 'Ne pritje' ? 'Në pritje' : $label) ?></span>
                        <div class="stat-icon">
                            <i class="bx <?= e($icon) ?>">
                            </i>
                        </div>
                    </div>
                    <strong><?= $total ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
        <section class="booking-revenue">
            <div class="booking-revenue-icon">
                <i class="bx bx-coin-stack">
                </i>
            </div>
            <div>
                <span>Vlera e rezervimeve të konfirmuara</span>
                <strong><?= e(number_format($confirmedValue, 2)) ?> €</strong>
            </div>
            <div class="booking-travelers">
                <i class="bx bx-group">
                </i>
                <div>
                    <b><?= $confirmedPeople ?> <?= $confirmedPeople === 1 ? 'udhëtar' : 'udhëtarë' ?></b>
                    <span><?= $bookingStats['Konfirmuar'] ?> <?= $bookingStats['Konfirmuar'] === 1 ? 'rezervim i konfirmuar' : 'rezervime të konfirmuara' ?></span>
                </div>
            </div>
        </section>
    <?php endif; ?>
    <?php if ($entity === 'pagesat'): ?>
        <div class="booking-stats">
            <?php foreach ($paymentStats as $label => $total): ?>
                <?php
                $tone = match ($label) {
                    'Paguar' => 'confirmed', 'Ne pritje' => 'pending',
                    'Deshtuar' => 'cancelled', default => 'total'
                };
                $icon = match ($label) {
                    'Paguar' => 'bx-check-circle', 'Ne pritje' => 'bx-time-five',
                    'Deshtuar' => 'bx-x-circle', default => 'bx-wallet'
                };
                ?>
                <div class="stat-card booking-kpi <?= e($tone) ?>">
                    <div class="stat-top">
                        <span><?= e(match ($label) { 'Ne pritje' => 'Në pritje', 'Deshtuar' => 'Dështuar', default => $label }) ?></span>
                        <div class="stat-icon">
                            <i class="bx <?= e($icon) ?>">
                            </i>
                        </div>
                    </div>
                    <strong><?= $total ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
        <section class="booking-revenue">
            <div class="booking-revenue-icon">
                <i class="bx bx-wallet">
                </i>
            </div>
            <div>
                <span>Gjithsej pagesa të realizuara</span>
                <strong><?= e(number_format($paidTotal, 2)) ?> €</strong>
            </div>
        </section>
    <?php endif; ?>
    <!-- Lista e regjistrave -->
    <div class="panel manage-table">
        <div class="panel-head">
            <h2>
                <?= $entity === 'rezervimet' ? 'Lista e rezervimeve' : ($entity === 'pagesat' ? 'Lista e pagesave' : 'Regjistrat') ?>
                <span class="count" <?= $entity === 'rezervimet' ? 'id="booking-count"' : ($entity === 'pagesat' ? 'id="payment-count"' : '') ?>><?= count($rows) ?></span>
            </h2>
        </div>
        <?php if ($entity === 'rezervimet' && $rows): ?>
            <div class="booking-filters">
                <input type="search" id="booking-search" placeholder="Kërko klientin, ofertën ose kodin..." aria-label="Kërko rezervimet">
                <select id="booking-filter" aria-label="Filtro sipas statusit">
                    <option value="">Të gjitha statuset</option>
                    <option value="Konfirmuar">Konfirmuar</option>
                    <option value="Ne pritje">Në pritje</option>
                    <option value="Anuluar">Anuluar</option>
                </select>
                <label for="booking-from" style="display: grid; gap: 4px;">
                    <span class="muted">Nga data</span>
                    <input type="date" id="booking-from" aria-label="Nga data" title="Nga data">
                </label>
                <label for="booking-to" style="display: grid; gap: 4px;">
                    <span class="muted">Deri më</span>
                    <input type="date" id="booking-to" aria-label="Deri më" title="Deri më">
                </label>
                <button type="button" class="btn primary" id="booking-apply">
                    <i class="bx bx-search">
                    </i> Kërko</button>
            </div>
            <p id="booking-empty" class="muted" hidden>Nuk u gjet asnjë rezervim.</p>
        <?php endif; ?>
        <?php if ($entity === 'pagesat' && $rows): ?>
            <div class="payment-filters">
                <input type="search" id="payment-search" placeholder="Kërko klientin, ofertën ose kodin..." aria-label="Kërko pagesat">
                <select id="payment-status" aria-label="Statusi">
                    <option value="">Të gjitha statuset</option>
                    <option value="Paguar">Paguar</option>
                    <option value="Ne pritje">Në pritje</option>
                    <option value="Deshtuar">Dështuar</option>
                </select>
                <select id="payment-method" aria-label="Metoda">
                    <option value="">Të gjitha metodat</option>
                    <?php foreach (array_unique(array_column($rows, 'metoda')) as $method): ?>
                        <option value="<?= e($method) ?>"><?= e($method) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <p id="payment-empty" class="muted" hidden>Nuk u gjet asnjë pagesë.</p>
        <?php endif; ?>
        <?php if ($rows): ?>
            <div class="table-wrap">
                <table class="<?= $entity === 'rezervimet' ? 'booking-admin-table' : ($entity === 'pagesat' ? 'payment-admin-table' : ($hasDetails ? 'offers-table' : '')) ?>">
                    <thead>
                        <tr>
                            <?php if ($entity !== 'destinacionet'): ?>
                                <th><?= $entity === 'rezervimet' ? 'Kodi' : ($entity === 'pagesat' ? 'Kodi' : 'ID') ?></th>
                            <?php endif; ?>
                            <?php if ($entity === 'pagesat'): ?><th>Klienti</th><?php endif; ?>
                            <?php foreach ($listFields as $key => $f): ?>
                                <th><?= $entity === 'ofertat' && $key === 'titulli' ? 'Oferta' : ($entity === 'destinacionet' && $key === 'emri' ? 'Destinacioni' : e($f[0])) ?></th>
                            <?php endforeach; ?>
                            <?php if ($entity === 'rezervimet'): ?>
                                <th>Data</th>
                                <th>Shuma totale</th>
                            <?php endif; ?>
                            <?php if ($entity === 'pagesat'): ?><th>Data</th><?php endif; ?>
                            <?php if ($hasDocuments): ?>
                                <th>Dokumenti</th>
                            <?php endif; ?>
                            <?php if ($hasDetails || $canEdit || $canDelete): ?>
                                <th>Veprime</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <?php
                            // Veprimet e lejuara për secilin regjistër
                            $paidPayment = $entity === 'pagesat' && $r['statusi'] === 'Paguar';
                            $cancelledBooking = $entity === 'pagesat' && $r['rezervimi_status'] === 'Anuluar';
                            $rowCanEdit = $canEdit && !$paidPayment && !$cancelledBooking;
                            $rowCanDelete = $canDelete && !$paidPayment;
                            ?>
                            <tr <?= $entity === 'rezervimet' ? 'data-booking-status="' . e($r['statusi']) . '" data-booking-date="' . e(substr((string)$r['data_rezervimit'], 0, 10)) . '"' : ($entity === 'pagesat' ? 'data-payment-status="' . e($r['statusi'] ?? '') . '" data-payment-method="' . e($r['metoda']) . '"' : '') ?>>
                                <?php if ($entity !== 'destinacionet'): ?>
                                    <td data-label="ID"><?= $entity === 'rezervimet' ? 'REZ-' . str_pad((string)$r['id'], 4, '0', STR_PAD_LEFT) : ($entity === 'pagesat' ? 'PAY-' . str_pad((string)$r['id'], 4, '0', STR_PAD_LEFT) : '#' . e($r['id'])) ?></td>
                                <?php endif; ?>
                                <?php if ($entity === 'pagesat'): ?>
                                    <td data-label="Klienti"><?= e($r['klienti']) ?></td>
                                <?php endif; ?>
                                <?php foreach ($listFields as $key => $f): ?>
                                    <?php
                                    $display = $r[$key] ?? '';
                                    if (str_starts_with($f[1], 'select:')) {
                                        $displayKey = match ($key) {
                                            'destinacioni_id' => 'destinacioni',
                                            'perdoruesi_id' => 'perdoruesi',
                                            'oferta_id' => 'oferta',
                                            default => $key
                                        };
                                        $display = $r[$displayKey] ?? $display;
                                    }
                                    ?>

                                <td data-label="<?= e($f[0]) ?>">
                                    <?php if (($entity === 'ofertat' && $key === 'titulli') || ($entity === 'destinacionet' && $key === 'emri')): ?>
                                        <div class="offer-info">
                                            <?php if (!empty($r['foto'])): ?>
                                                <img src="<?= e(BASE_URL . $r['foto']) ?>" alt="<?= e($display) ?>" class="destination-thumbnail" loading="lazy">
                                            <?php else: ?>
                                                <div class="offer-placeholder">
                                                    <i class="bx bx-image">
                                                    </i>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <strong><?= e($display) ?></strong>
                                                <span class="muted"><?= e($entity === 'destinacionet' ? ($r['shteti'] ?? '') : ($r['destinacioni'] ?? '')) ?></span>
                                            </div>
                                        </div>
                                    <?php elseif ($entity === 'rezervimet' && $key === 'statusi'): ?>
                                        <span class="badge <?= match ($display) { 'Konfirmuar' => 'success', 'Ne pritje' => 'warning', 'Anuluar' => 'error', default => '' } ?>"><?= e($display === 'Ne pritje' ? 'Në pritje' : $display) ?></span>
                                    <?php elseif ($entity === 'pagesat' && $key === 'statusi'): ?>
                                        <span class="badge <?= match ($display) { 'Paguar' => 'success', 'Ne pritje' => 'warning', 'Deshtuar' => 'error', default => '' } ?>"><?= e(match ($display) { 'Ne pritje' => 'Në pritje', 'Deshtuar' => 'Dështuar', default => $display }) ?></span>
                                    <?php elseif ($entity === 'pagesat' && $key === 'rezervimi_id'): ?>
                                        <a href="reservation_details.php?id=<?= e($display) ?>">REZ-<?= e(str_pad((string)$display, 4, '0', STR_PAD_LEFT)) ?></a>
                                        <div class="muted"><?= e($r['oferta']) ?></div>
                                    <?php elseif ($entity === 'pagesat' && $key === 'shuma'): ?>
                                        <?= e(number_format((float)$display, 2)) ?> €
                                    <?php elseif ($hasDetails && $key === 'statusi'): ?>
                                        <span class="offer-status <?= in_array($display, ['Aktiv', 'Aktive'], true) ? 'is-active' : 'is-inactive' ?>"><?= e($display) ?></span>
                                    <?php elseif ($entity === 'ofertat' && $key === 'cmimi'): ?>
                                        <?= e(number_format((float)$display, 2)) ?> €
                                    <?php elseif ($f[1] === 'file'): ?>
                                        <?php if (!empty($display)): ?>
                                    <img src="<?= e(BASE_URL . $display) ?>" alt="Fotografia e regjistrit" class="destination-thumbnail" loading="lazy">
                                    <?php else: ?>
                                    <span class="muted"> Pa fotografi </span>
                                    <?php endif; ?>
                                    <?php else: ?>
                                    <?= e($display) ?>
                                    <?php endif; ?>
                                </td>
                                <?php endforeach; ?>

                                <?php if ($entity === 'rezervimet'): ?>
                                    <td data-label="Data"><?= !empty($r['data_rezervimit']) ? e(date('d.m.Y', strtotime($r['data_rezervimit']))) : '—' ?></td>
                                    <td data-label="Shuma totale"><?= e(number_format((float)$r['cmimi_total'], 2)) ?> €</td>
                                <?php endif; ?>
                                <?php if ($entity === 'pagesat'): ?>
                                    <td data-label="Data"><?= $r['data_pageses'] ? e(date('d.m.Y', strtotime($r['data_pageses']))) : '—' ?></td>
                                <?php endif; ?>
                                <!-- Shkarkimi i dokumentit PDF -->
                                <?php if ($hasDocuments): ?>
                                    <td data-label="Dokumenti">
                                        <?php if ($entity === 'rezervimet' && ($r['statusi'] ?? '') === 'Konfirmuar'): ?>
                                            <a href="<?= e(BASE_URL) ?>documents/booking_pdf.php?id=<?= e($r['id']) ?>" class="btn btn-pdf" title="Shkarko konfirmimin e rezervimit">
                                                <i class="bx bxs-file-pdf">
                                                </i>
                                                PDF
                                            </a>
                                        <?php elseif ($entity === 'pagesat' && ($r['statusi'] ?? '') === 'Paguar'): ?>
                                            <a href="<?= e(BASE_URL) ?>documents/payment_pdf.php?id=<?= e($r['id']) ?>" class="btn btn-pdf" title="Shkarko dëshminë e pagesës">
                                                <i class="bx bxs-file-pdf">
                                                </i>
                                                PDF
                                            </a>
                                        <?php else: ?>
                                            <span class="muted"> — </span>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>

                                <!-- Veprimet mbi regjistrat -->
                                <?php if ($hasDetails || $canEdit || $canDelete): ?>
                                    <td data-label="Veprime" class="actions">
                                        <?php if ($hasDetails): ?>
                                        <a href="<?= match ($entity) { 'destinacionet' => 'destinations_details.php', 'rezervimet' => 'reservation_details.php', 'pagesat' => 'payment_details.php', default => 'offer_details.php' } ?>?id=<?= e($r['id']) ?>">
                                            <i class="bx bx-show">
                                            </i>
                                            Detajet
                                        </a>
                                <?php endif; ?>
                                        <?php if ($rowCanEdit): ?>
                                            <a href="?entity=<?= e($entity) ?>&action=edit&id=<?= e($r['id']) ?>">
                                                <i class="bx bx-edit-alt">
                                                </i>
                                                Ndrysho
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($rowCanDelete): ?>
                                            <form method="POST" class="delete-form"
                                                action="?entity=<?= e($entity) ?>&id=<?= e($r['id']) ?>"
                                                onsubmit="return confirm('A jeni të sigurt që doni ta fshini?')">
                                                <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                                                <input type="hidden" name="operation" value="delete">
                                                <button class="danger-link" type="submit" data-loading="Duke fshirë...">
                                                    <i class="bx bx-trash">
                                                    </i>
                                                    Fshi
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($entity === 'rezervimet'): ?>
                <div class="booking-pagination" id="booking-pagination" style="display: none;">
                    <label>Shfaq <select id="booking-size" aria-label="Regjistra për faqe">
                        <option>10</option>
                        <option>25</option>
                        <option>50</option>
                    </select> regjistra</label>
                    <div>
                        <button type="button" class="btn ghost" id="booking-prev" aria-label="Faqja e mëparshme">
                            <i class="bx bx-chevron-left">
                            </i>
                        </button>
                        <span id="booking-page" aria-live="polite">1</span>
                        <button type="button" class="btn ghost" id="booking-next" aria-label="Faqja tjetër">
                            <i class="bx bx-chevron-right">
                            </i>
                        </button>
                    </div>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <!-- Lista e zbrazët -->
            <div class="dashboard-empty">
                <div class="dashboard-empty-icon">
                    <i class="bx bx-folder-open">
                    </i>
                </div>
                <h3>Nuk ka ende të dhëna</h3>
                <p>Regjistrat e rinj do të shfaqen këtu.</p>
            </div>
        <?php endif; ?>
    </div>

<?php elseif (in_array($action, ['create', 'edit'], true)): ?>
    <!-- Formulari për shtim dhe ndryshim -->
    <div class="panel form-panel">
        <div class="panel-head">
            <h2>
                <?= match ($entity) {
                    'destinacionet' => $action === 'edit' ? 'Ndrysho destinacionin' : 'Destinacion i ri',
                    'ofertat' => $action === 'edit' ? 'Ndrysho ofertën' : 'Ofertë e re',
                    'rezervimet' => $action === 'edit' ? 'Ndrysho rezervimin' : 'Rezervim i ri',
                    'pagesat' => $action === 'edit' ? 'Ndrysho pagesën' : 'Regjistro pagesë',
                    default => 'Menaxho regjistrin'
                } ?>
            </h2>
        </div>
        <!-- Gabimet e formularit -->
        <div class="notice error form-notice" role="alert" <?= !$errors ? 'hidden' : '' ?>>
            <i class="bx bx-error-circle">
            </i>
            <div>
                <strong>Formulari nuk është ruajtur.</strong>
                <p><?= e($errors['general'] ?? 'Kontrolloni fushat e shënuara dhe provoni përsëri.') ?></p>
            </div>
        </div>
        <form method="POST" class="entity-form" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
            <input type="hidden" name="operation" value="save">
            <div class="form-grid">
                <?php foreach ($meta['fields'] as $key => $f): ?>
                    <?php
                    $v = $_POST[$key] ?? $record[$key] ?? '';
                    $type = $f[1];
                    $fieldError = $errors[$key] ?? '';
                    ?>
                    <div class="field <?= in_array($type, ['textarea', 'file'], true) ? 'wide' : '' ?> <?= $fieldError ? 'has-error' : '' ?>">
                    <label for="<?= e($key) ?>">
                            <?= e($f[0]) ?>
                            <?= $f[2] ? '*' : '' ?>
                        </label>
                        <?php if ($type === 'file'): ?>
                            <div class="image-upload">
                                <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" class="image-input">

                                <label for="foto" class="upload-area" id="upload-area">
                                    <span class="upload-icon">
                                        <i class="bx bx-image-add">
                                        </i>
                                    </span>
                                    <strong>Ngarko fotografinë</strong>
                                    <span class="upload-description">Tërhiq fotografinë këtu ose zgjidhe nga pajisja.</span>
                                    <span class="upload-button">
                                        <i class="bx bx-upload">
                                        </i> Zgjidh fotografinë</span>
                                    <small>JPG, PNG ose WEBP · Maksimumi 5 MB</small>
                                </label>

                                <p id="upload-error" class="upload-error" role="alert" hidden></p>
                                <img id="image-preview" class="image-preview"
                                    <?php if (!empty($record['foto'])): ?>
                                        src="<?= e(BASE_URL . $record['foto']) ?>"
                                    <?php else: ?>
                                        hidden
                                    <?php endif; ?>
                                    alt="Pamja paraprake e fotografisë">
                                <p id="image-name" class="image-name" aria-live="polite"></p>
                            </div>
                        <?php elseif ($type === 'textarea'): ?>

                            <textarea id="<?= e($key) ?>" name="<?= e($key) ?>" rows="4" <?= $f[2] ? 'required' : '' ?>><?= e($v) ?></textarea>
                        <?php elseif (str_starts_with($type, 'select:')): ?>
                            <?php $parts = explode(':', $type); ?>
                            <select id="<?= e($key) ?>" name="<?= e($key) ?>" <?= $f[2] ? 'required' : '' ?>>
                                <option value="">Zgjedh...</option>
                                <?php foreach (options($db, $parts[1], $parts[2]) as $opt): ?>
                                    <option value="<?= e($opt['id']) ?>" <?= (string)$v === (string)$opt['id'] ? 'selected' : '' ?>>
                                        <?= e($opt['label']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php elseif (str_starts_with($type, 'enum:')): ?>
                            <select id="<?= e($key) ?>" name="<?= e($key) ?>" <?= $f[2] ? 'required' : '' ?>>
                                <?php foreach (explode('|', substr($type, 5)) as $opt): ?>
                                    <option value="<?= e($opt) ?>" <?= (string)$v === (string)$opt ? 'selected' : '' ?>>
                                        <?= e($opt) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <input id="<?= e($key) ?>"
                                name="<?= e($key) ?>"
                                type="<?= ($type === 'integer' || $type === 'decimal') ? 'number' : ($type === 'date' ? 'date' : 'text') ?>"
                                <?= $type === 'decimal' ? 'step="0.01" min="0"' : ($type === 'integer' ? 'step="1" min="' . ($key === 'numri_personave' ? '1' : '0') . '"' : '') ?>
                                value="<?= e($v) ?>"
                                <?= $f[2] ? 'required' : '' ?>>
                        <?php endif; ?>
                        <p class="field-error" id="error-<?= e($key) ?>" <?= !$fieldError ? 'hidden' : '' ?>><?= e($fieldError) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if ($entity === 'ofertat'): ?>
                <section class="itinerary-form">
                    <h2>Programi i udhëtimit</h2>
                    <p class="muted">Përcaktoni aktivitetet për secilën ditë të udhëtimit.</p>
                    <input type="hidden" name="itinerari_form" value="1">
                    <p class="field-error" id="itinerary-error" <?= empty($errors['itinerari']) ? 'hidden' : '' ?>><?= e($errors['itinerari'] ?? '') ?></p>
                    <div id="itinerary-days">
                        <?php foreach (array_values($itinerary) as $i => $day): ?>
                            <?php if (!is_array($day)) continue; ?>
                            <div class="itinerary-day">
                                <div class="itinerary-day-head">
                                    <strong>Dita <?= $i + 1 ?></strong>
                                    <button type="button" class="danger-link remove-day" aria-label="Largo ditën">
                                        <i class="bx bx-trash">
                                        </i> Largo</button>
                                </div>
                                <label>Titulli<input type="text" data-name="titulli" name="itinerari[<?= $i ?>][titulli]" maxlength="150" value="<?= e(is_string($day['titulli'] ?? null) ? $day['titulli'] : '') ?>" required>
                                </label>
                                <label>Përshkrimi i aktiviteteve<textarea data-name="pershkrimi" name="itinerari[<?= $i ?>][pershkrimi]" rows="3" required><?= e(is_string($day['pershkrimi'] ?? null) ? $day['pershkrimi'] : '') ?></textarea>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="btn ghost" id="add-itinerary-day">
                        <i class="bx bx-plus">
                        </i> Shto një ditë</button>
                </section>
            <?php endif; ?>
            <!-- Butonat e formularit -->
            <div class="form-actions">
                <button class="btn primary" type="submit"
                    data-loading="<?= $action === 'edit' ? 'Duke ruajtur...' : 'Duke shtuar...' ?>">
                    <i class="bx bx-save">
                    </i>
                    <?= $action === 'edit' ? 'Ruaj ndryshimet' : 'Shto' ?>
                </button>
                <a class="btn ghost" href="?entity=<?= e($entity) ?>">
                    Anulo
                </a>
            </div>
        </form>
    </div>
<?php endif; ?>

<script src="manage.js"> </script>

<?php page_bottom(); ?>
