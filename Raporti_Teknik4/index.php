<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$ofertat = $db->query("
    SELECT o.*, d.emri AS destinacioni, d.shteti,
           d.foto AS destinacion_foto,
           DATEDIFF(o.data_kthimit, o.data_nisjes) AS nete
    FROM ofertat o
    INNER JOIN destinacionet d ON d.id = o.destinacioni_id
    WHERE o.statusi = 'Aktive'
      AND d.statusi = 'Aktiv'
      AND o.data_nisjes >= CURDATE()
    ORDER BY o.id DESC
    LIMIT 3
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="author" content="Ela Trupaj">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="LUNÉA Voyages Travel Agency – zbuloni destinacione dhe oferta turistike.">

    <title>LUNÉA Voyages | Travel Agency</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">

    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/calendar.css">

    <style>
        #page-loader {
            position: fixed;
            inset: 0;
            z-index: 99999;
            background: #422D34;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 20px;
            transition: opacity 0.4s ease, visibility 0.4s ease;
        }

        .loader-brand {
            text-align: center;
            color: #F8F5F0;
        }

        .loader-brand h2 {
            font-family: Georgia, serif;
            font-size: 44px;
            font-weight: 700;
            letter-spacing: 7px;
            margin: 0 0 8px;
        }

        .loader-brand span {
            font-size: 11px;
            letter-spacing: 7px;
            color: #E8D9DF;
        }

        .loader-spinner {
            width: 38px;
            height: 38px;
            margin-top: 12px;
            border: 2px solid #A98691;
            border-top-color: #F8F5F0;
            border-radius: 50%;
            animation: loader-spin 1s linear infinite;
        }

        #loader-message {
            font-size: 12px;
            color: #E8D9DF;
            letter-spacing: 1.5px;
            margin: 0;
        }

        #page-loader.hidden {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
        }

        #offline-icon {
            font-size: 42px;
            color: #E8D9DF;
        }

        #offline-icon[hidden] {
            display: none;
        }

        @keyframes loader-spin {
            to {
                transform: rotate(360deg);
            }
        }

        @media (max-width: 768px) {
            .loader-brand h2 {
                font-size: 38px;
                letter-spacing: 6px;
            }

            .loader-spinner {
                width: 34px;
                height: 34px;
            }
        }

        @media (max-width: 480px) {
            #page-loader {
                gap: 16px;
                padding: 20px;
                text-align: center;
            }

            .loader-brand h2 {
                font-size: 32px;
                letter-spacing: 5px;
            }

            .loader-brand span {
                font-size: 10px;
                letter-spacing: 5px;
            }

            .loader-spinner {
                width: 30px;
                height: 30px;
            }

            #loader-message {
                font-size: 11px;
            }

            #offline-icon {
                font-size: 32px;
            }
        }
    </style>

    <noscript>
        <style>
            #page-loader {
                display: none;
            }
        </style>
    </noscript>
</head>

<body>

    <div id="page-loader" role="status">
        <div class="loader-brand">
            <h2>LUNÉA</h2>
            <span>VOYAGES</span>
        </div>

        <div class="loader-spinner"></div>
        <i class="bx bx-wifi-off" id="offline-icon" hidden></i>
        <p id="loader-message">Duke u ngarkuar...</p>
    </div>

    <header class="site-header">
        <nav class="navbar container" aria-label="Navigimi kryesor">
            <a href="#ballina" class="brand" aria-label="LUNÉA Voyages - Ballina">
                <span class="brand-words">
                    <strong>LUNÉA</strong>
                    <small>VOYAGES</small>
                </span>
            </a>

            <button class="menu-toggle" type="button" aria-label="Hap menynë" aria-expanded="false" aria-controls="nav-links">
                <i class="bx bx-menu"></i>
            </button>

            <div class="nav-links" id="nav-links">
                <a class="active" href="#ballina">Ballina</a>
                <a href="#destinacionet">Destinacionet</a>
                <a href="offers.php">Ofertat</a>
                <a href="#rreth-nesh">Rreth Nesh</a>
                <a href="#kontakti">Kontakti</a>

                <div class="mobile-auth">
                    <a href="login.php">Kyçu</a>
                    <a href="register.php">Regjistrohu</a>
                </div>
            </div>

            <div class="auth-links">
                <a class="btn btn-login" href="login.php">
                    <i class="bx bx-user"></i>
                    Kyçu
                </a>

                <a class="btn btn-register" href="register.php">
                    Regjistrohu
                </a>
            </div>
        </nav>
    </header>

    <main>

        <section class="hero" id="ballina">
            <div class="hero-shade"></div>

            <div class="container hero-content">
                <span class="hero-eyebrow">
                    <i class="bx bxs-plane-alt"></i>
                    Udhëtime në mbarë botën
                </span>

                <h1>Zbulo botën me <br> LUNÉA Voyages</h1>
                <p>Destinacione të veçanta, oferta të shkëlqyera dhe përvoja të paharrueshme udhëtimi.</p>

                <div class="hero-actions">
                    <a href="offers.php" class="btn btn-primary">
                        Shiko Ofertat
                        <i class="bx bx-right-arrow-alt"></i>
                    </a>

                    <a href="#rreth-nesh" class="btn btn-outline">
                        Rreth Nesh
                    </a>
                </div>
            </div>
        </section>

        <section class="search-area container" aria-label="Kërko oferta turistike">
            <form class="search-panel" id="search-form" action="offers.php" method="get">

                <div class="search-field destination-field">
                    <i class="bx bx-map"></i>

                    <span>
                        <label for="destination">
                            <strong>Destinacioni</strong>
                        </label>

                        <input type="search" id="destination" name="destination" placeholder="Kërko destinacionin..." autocomplete="off" required>
                        <input type="hidden" id="destination-id">
                        <div class="destination-suggestions" id="destination-suggestions" hidden></div>
                    </span>
                </div>

                <div class="search-field">
                    <i class="bx bx-calendar"></i>

                    <span>
                        <strong>Datat</strong>

                        <button type="button" class="date-trigger" id="date-trigger" aria-haspopup="dialog" aria-expanded="false" aria-controls="date-popup">
                            <span id="date-label">Zgjidh datat</span>
                        </button>
                    </span>

                    <input type="hidden" id="departure" name="departure">
                    <input type="hidden" id="return-date" name="return_date">
                </div>

                <div class="date-popup" id="date-popup" role="dialog" aria-label="Zgjidh datat" hidden></div>

                <div class="search-field">
                    <i class="bx bx-group"></i>
                    <span>
                        <strong>Udhëtarët</strong>
                        <button type="button" class="date-trigger" id="guest-trigger" aria-expanded="false">1 i rritur · 0 fëmijë · 1 dhomë</button>
                    </span>
                    <input type="hidden" id="travelers" name="travelers" value="1">
                </div>

                <div class="date-popup guest-popup" id="guest-popup" hidden>
                    <div class="guest-row" data-type="adults">
                        <span>Të rritur</span>
                        <div class="stepper">
                            <button type="button" data-step="-1">−</button>
                            <output>1</output>
                            <button type="button" data-step="1">+</button>
                        </div>
                    </div>

                    <div class="guest-row" data-type="children">
                        <span>Fëmijë</span>
                        <div class="stepper">
                            <button type="button" data-step="-1">−</button>
                            <output>0</output>
                            <button type="button" data-step="1">+</button>
                        </div>
                    </div>

                    <div class="guest-row" data-type="rooms">
                        <span>Dhoma</span>
                        <div class="stepper">
                            <button type="button" data-step="-1">−</button>
                            <output>1</output>
                            <button type="button" data-step="1">+</button>
                        </div>
                    </div>

                    <button type="button" class="guest-done">Gati</button>
                </div>

                <button type="submit" class="btn search-btn">
                    <i class="bx bx-search"></i>
                    Kërko
                </button>
            </form>

            <p class="search-feedback" id="search-feedback" role="status" aria-live="polite"></p>
        </section>

        <section class="travel-story" id="rreth-nesh" aria-labelledby="travel-story-title">
            <div class="container travel-story-grid">
                <div class="travel-story-content">
                    <span class="travel-story-eyebrow">Rreth nesh</span>

                    <h2 id="travel-story-title">Udhëtime që kthehen në <em>kujtime.</em></h2>

                    <p>LUNÉA Voyages është agjenci udhëtimesh që ju ndihmon ta gjeni dhe ta planifikoni udhëtimin tuaj. Në faqen tonë mund t'i shfletoni destinacionet, t'i shihni detajet e secilës ofertë dhe të bëni rezervimin online.</p>

                    <a class="travel-story-link" href="#destinacionet">
                        Eksploro destinacionet
                        <i class="bx bx-right-arrow-alt" aria-hidden="true"></i>
                    </a>

                </div>

                <div class="travel-story-visual">
                    <img src="assets/images/image.png" alt="Pamje e një destinacioni bregdetar" loading="lazy">
                    <span class="travel-story-caption">LIQENI COMO · ITALI</span>
                </div>
            </div>
        </section>

        <section class="destinations-section" id="destinacionet">
            <div class="container">
                <div class="section-heading centered">
                    <h2>Destinacionet popullore</h2>
                    <p>Zbuloni disa nga destinacionet tona më të bukura.</p>
                </div>

                <div class="destinations-wrap">
                    <div class="destinations-track" id="destinations-track">

                        <a href="destinations.php" class="destination-card" data-destination="Romë" style="--card-image:url('../images/Rome.png')">
                            <span>
                                <i class="bx bxs-map"></i>
                                <b>Romë</b>
                                <small>Itali</small>
                            </span>
                        </a>

                        <a href="destinations.php" class="destination-card" data-destination="Dubai" style="--card-image:url('../images/Dubai .png')">
                            <span>
                                <i class="bx bxs-map"></i>
                                <b>Dubai</b>
                                <small>Emiratet e Bashkuara</small>
                            </span>
                        </a>

                        <a href="destinations.php" class="destination-card" data-destination="Santorini" style="--card-image:url('../images/Santorin.png')">
                            <span>
                                <i class="bx bxs-map"></i>
                                <b>Santorini</b>
                                <small>Greqi</small>
                            </span>
                        </a>

                        <a href="destinations.php" class="destination-card" data-destination="Stamboll" style="--card-image:url('../images/Instambul.png')">
                            <span>
                                <i class="bx bxs-map"></i>
                                <b>Stamboll</b>
                                <small>Turqi</small>
                            </span>
                        </a>

                        <a href="destinations.php" class="destination-card" data-destination="Paris" style="--card-image:url('../images/Paris.png')">
                            <span>
                                <i class="bx bxs-map"></i>
                                <b>Paris</b>
                                <small>Francë</small>
                            </span>
                        </a>
                    </div>

                    <button class="slider-next" id="slider-next" type="button" aria-label="Destinacioni tjetër">
                        <i class="bx bx-right-arrow-alt"></i>
                    </button>
                </div>
            </div>
        </section>

        <section class="offers-section" id="ofertat">
            <div class="container">
                <div class="offers-heading">
                    <div class="section-heading">
                        <h2>Paketat më të fundit</h2>
                        <p>Oferta speciale për udhëtimet tuaja të ardhshme.</p>
                    </div>

                    <a class="all-offers" href="offers.php">
                        Shiko të gjitha ofertat
                        <i class="bx bx-right-arrow-alt"></i>
                    </a>
                </div>

                <?php if ($ofertat): ?>
                    <div class="offers-grid">
                        <?php foreach ($ofertat as $oferta): ?>
                            <?php
                            $foto = $oferta['foto'] ?: $oferta['destinacion_foto'];
                            $nete = (int) $oferta['nete'];
                            $dite = $nete + 1;
                            ?>

                            <article class="offer-card">
                                <?php if ($foto): ?>
                                    <img src="<?= e($foto) ?>" alt="<?= e($oferta['destinacioni']) ?>" loading="lazy">
                                <?php else: ?>
                                    <div class="public-photo-placeholder">
                                        <i class="bx bx-image"></i>
                                    </div>
                                <?php endif; ?>

                                <div class="offer-info">
                                    <h3 title="<?= e($oferta['titulli']) ?>">
                                        <?= e($oferta['titulli']) ?>
                                    </h3>

                                    <p>
                                        <i class="bx bx-calendar"></i>
                                        <?= $dite ?> ditë / <?= $nete ?> netë
                                    </p>

                                    <p>
                                        <i class="bx bx-map"></i>
                                        <?= e($oferta['destinacioni']) ?>
                                    </p>

                                    <div class="offer-bottom">
                                        <span>
                                            <strong>€<?= e(number_format((float) $oferta['cmimi'], 2)) ?></strong> / person
                                        </span>

                                        <a class="offer-arrow" href="public_offer_details.php?id=<?= (int) $oferta['id'] ?>" aria-label="Shiko detajet e ofertës">
                                            <i class="bx bx-right-arrow-alt"></i>
                                        </a>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="empty-state">Nuk ka oferta aktive për momentin.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="features-section" aria-labelledby="features-title">
            <div class="container">
                <div class="section-heading centered">
                    <h2 id="features-title">Pse të udhëtoni me LUNÉA?</h2>
                    <p>Përvoja të veçanta, siguri dhe përkushtim në çdo udhëtim tuajin.</p>
                </div>

                <div class="features">
                    <div class="feature">
                        <i class="bx bx-badge-check"></i>

                        <span>
                            <strong>Oferta të sigurta</strong>
                            <small>Çmime të kontrolluara dhe transparente</small>
                        </span>
                    </div>

                    <div class="feature">
                        <i class="bx bx-paper-plane"></i>

                        <span>
                            <strong>Destinacione në mbarë botën</strong>
                            <small>Evropë, Azi, Afrikë dhe më shumë</small>
                        </span>
                    </div>

                    <div class="feature">
                        <i class="bx bx-support"></i>

                        <span>
                            <strong>Mbështetje 24/7</strong>
                            <small>Jemi gjithmonë pranë jush</small>
                        </span>
                    </div>

                    <div class="feature">
                        <i class="bx bx-shield-quarter"></i>

                        <span>
                            <strong>Rezervim i lehtë</strong>
                            <small>I shpejtë, i sigurt dhe online</small>
                        </span>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="footer" id="kontakti">
        <div class="footer-container">
            <div class="footer-about">
                <h3>LUNÉA Voyages</h3>
                <p>Çdo udhëtim fillon me një ëndërr. Zbuloni destinacione të mrekullueshme dhe krijoni kujtime që zgjasin përgjithmonë.</p>

                <div class="footer-social">
                    <a href="#" aria-label="Facebook">
                        <i class="bx bxl-facebook"></i>
                    </a>

                    <a href="#" aria-label="Instagram">
                        <i class="bx bxl-instagram"></i>
                    </a>

                    <a href="#" aria-label="TikTok">
                        <i class="bx bxl-tiktok"></i>
                    </a>
                </div>
            </div>

            <div class="footer-links">
                <h4>Lidhje të shpejta</h4>

                <a href="#ballina">Ballina</a>
                <a href="#destinacionet">Destinacionet</a>
                <a href="offers.php">Ofertat</a>
                <a href="#rreth-nesh">Rreth Nesh</a>
                <a href="#kontakti">Kontakti</a>
            </div>

            <div class="footer-contact">
                <h4>Na Kontaktoni</h4>

                <p>
                    <i class="bx bxs-map"></i>
                    Prizren, Kosovë
                </p>

                <p>
                    <i class="bx bxs-phone"></i>
                    +383 44 123 123
                </p>

                <p>
                    <i class="bx bxs-envelope"></i>
                    info@luneavoyages.com
                </p>
            </div>

            <div class="footer-reservation">
                <h4>Planifikoni Udhëtimin</h4>

                <p>Destinacioni juaj i ëndrrave ju pret. Zgjidhni aventurën e radhës dhe udhëtoni me LUNÉA Voyages.</p>

                <a href="offers.php" class="footer-btn">
                    SHIKO OFERTAT
                    <i class="bx bx-right-arrow-alt"></i>
                </a>
            </div>
        </div>

        <div class="footer-bottom">
            <p>
                © <span id="year"></span> LUNÉA Voyages.
                Të gjitha të drejtat e rezervuara.
            </p>
        </div>
    </footer>

    <script src="script.js" defer></script>
    <script src="calendar.js" defer></script>
</body>
</html>
