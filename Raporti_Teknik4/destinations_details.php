<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require_role([ROLE_ADMIN, ROLE_STAFF, ROLE_CLIENT]);

require __DIR__ . '/includes/layout.php';

$user = current_user();
$roleId = (int)$user['roli_id'];

$isClient = $roleId === ROLE_CLIENT;
$isAdmin = $roleId === ROLE_ADMIN;

// Marrja e ID-se se destinacionit
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1]
]);

if (!$id) {
    http_response_code(400);
    exit('ID e pavlefshme.');
}

// Marrja e detajeve te destinacionit
$stmt = $db->prepare('SELECT * FROM destinacionet WHERE id = ?');
$stmt->execute([$id]);
$destination = $stmt->fetch();

if (!$destination || ($isClient && $destination['statusi'] !== 'Aktiv')) {
    http_response_code(404);
    exit('Destinacioni nuk ekziston.');
}

// Kontrollimi i statusit
$isActive = $destination['statusi'] === 'Aktiv';

// Kthimi sipas rolit
$backLink = match ($roleId) {
    ROLE_ADMIN => 'admin/admin_destinations.php',
    ROLE_STAFF => 'staff/staff_destinations.php',
    ROLE_CLIENT => 'client/client_destinations.php',
    default => 'index.php'
};

page_top('Detajet e destinacionit');
?>

<div class="destination-page">

    <!-- Kthimi te destinacionet -->
    <a class="destination-back" href="<?= e(BASE_URL . $backLink) ?>">
        <i class="bx bx-arrow-back"></i>
        Destinacionet
    </a>

    <!-- Titulli i faqes -->
    <div class="section-intro destination-intro">
        <div>
            <h1>Detajet e destinacionit</h1>
            <p class="muted">Informacionet e plota të destinacionit turistik.</p>
        </div>
    </div>

    <!-- Detajet e destinacionit -->
    <div class="destination-card">
        <div class="destination-cover">
            <?php if (!empty($destination['foto'])): ?>
                <img src="<?= e(BASE_URL . $destination['foto']) ?>" alt="<?= e($destination['emri']) ?>">
            <?php else: ?>
                <div class="destination-placeholder">
                    <i class="bx bx-image"></i>
                    <span>Pa fotografi</span>
                </div>
            <?php endif; ?>
        </div>

        <div class="destination-content">

            <!-- Emri dhe statusi -->
            <div class="destination-heading">
                <h2><?= e($destination['emri']) ?></h2>

                <span class="offer-status <?= $isActive ? 'is-active' : 'is-inactive' ?>">
                    <?= e($destination['statusi']) ?>
                </span>
            </div>

            <!-- Shteti -->
            <p class="destination-location">
                <i class="bx bx-map"></i>
                <?= e($destination['shteti']) ?>
            </p>

            <!-- Pershkrimi i destinacionit -->
            <div class="destination-description">
                <h3>Rreth destinacionit</h3>
                <p><?= nl2br(e($destination['pershkrimi'] ?: 'Nuk ka përshkrim.')) ?></p>
            </div>

            <!-- Veprimet sipas rolit -->
            <?php if ($isAdmin): ?>
                <div class="destination-actions">
                    <a class="btn primary" href="<?= e(BASE_URL) ?>admin/admin_destinations.php?action=edit&amp;id=<?= e($destination['id']) ?>">
                        <i class="bx bx-edit-alt"></i>
                        Ndrysho destinacionin
                    </a>
                </div>
            <?php elseif ($isClient): ?>
                <div class="destination-actions">
                    <a class="btn primary" href="<?= e(BASE_URL) ?>client/client_offers.php?destination_id=<?= e($destination['id']) ?>">
                        Shiko ofertat për këtë destinacion
                    </a>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php page_bottom(); ?>
