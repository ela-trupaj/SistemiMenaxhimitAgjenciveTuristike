<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require_staff();
require __DIR__ . '/includes/layout.php';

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

if (!$destination) {
    http_response_code(404);
    exit('Destinacioni nuk ekziston.');
}

$isActive = $destination['statusi'] === 'Aktiv';
$user = current_user();
$isAdmin = (int)($user['roli_id'] ?? 0) === ROLE_ADMIN;

page_top('Detajet e destinacionit');
?>

<div class="destination-page">

    <!-- Kthimi te destinacionet -->
    <a class="destination-back" href="manage.php?entity=destinacionet">
        <i class="bx bx-arrow-back"></i>
        Destinacionet
    </a>

    <!-- Titulli i faqes -->
    <div class="section-intro destination-intro">
        <div>
            <h1>Detajet e destinacionit</h1>
            <p class="muted">
                Informacionet e plota të destinacionit turistik.
            </p>
        </div>
    </div>

    <!-- Detajet e destinacionit -->
    <div class="destination-card">

        <div class="destination-cover">
            <?php if (!empty($destination['foto'])): ?>
                <img
                    src="<?= e(BASE_URL . $destination['foto']) ?>"
                    alt="<?= e($destination['emri']) ?>"
                >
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

                <p>
                    <?= nl2br(e($destination['pershkrimi'] ?: 'Nuk ka përshkrim.')) ?>
                </p>
            </div>

            <!-- Veprimet e administratorit -->
            <?php if ($isAdmin): ?>
                <div class="destination-actions">
                    <a class="btn primary"
                       href="manage.php?entity=destinacionet&action=edit&id=<?= e($destination['id']) ?>">
                        <i class="bx bx-edit-alt"></i>
                        Ndrysho destinacionin
                    </a>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php page_bottom(); ?>