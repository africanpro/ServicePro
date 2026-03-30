<?php
session_start();
define('SECURE_ACCESS', true);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';

$database = new Database();
$db = $database->getConnection();

// Mapping des EMOJIS de la BD vers les icônes Font Awesome
$emoji_to_fa = [
    '⚡' => 'fa-bolt',
    '🔧' => 'fa-wrench',
    '🌿' => 'fa-leaf',
    '🧹' => 'fa-broom',
    '🛠️' => 'fa-tools',
    '📚' => 'fa-book',
    '💻' => 'fa-laptop',
    '✂️' => 'fa-scissors',
    '👨‍🍳' => 'fa-utensils',
    '👶' => 'fa-baby',
    '🚚' => 'fa-truck',
    '📷' => 'fa-camera',
    '🎨' => 'fa-paint-brush',
    '💪' => 'fa-dumbbell',
    '💆' => 'fa-spa',
    '🖌️' => 'fa-paint-roller',
    '🪵' => 'fa-tree',
    '🎉' => 'fa-party-horn',
    '🚗' => 'fa-car',
    '🐕' => 'fa-dog',
    '🔒' => 'fa-lock',
    '❄️' => 'fa-snowflake',
    '🏠' => 'fa-house',
    '🏊' => 'fa-person-swimming',
    '⚖️' => 'fa-scale-balanced',
];

// Mapping icônes Font Awesome par mot-clé dans le nom du service
$icon_map = [
    'electr'    => 'fa-bolt',
    'plomb'     => 'fa-faucet',
    'peintr'    => 'fa-paint-roller',
    'menuiser'  => 'fa-hammer',
    'carrel'    => 'fa-border-all',
    'clim'      => 'fa-snowflake',
    'chauff'    => 'fa-fire',
    'toitur'    => 'fa-house-chimney',
    'jardin'    => 'fa-leaf',
    'nettoy'    => 'fa-broom',
    'securit'   => 'fa-shield-halved',
    'inform'    => 'fa-laptop',
    'soudur'    => 'fa-fire-flame-curved',
    'maçon'     => 'fa-trowel-bricks',
    'macon'     => 'fa-trowel-bricks',
    'vitrier'   => 'fa-window-restore',
    'demena'    => 'fa-truck',
    'déména'    => 'fa-truck',
    'photogr'   => 'fa-camera',
    'cuisine'   => 'fa-utensils',
    'coiffur'   => 'fa-scissors',
    'mécanic'   => 'fa-car-wrench',
    'mecanic'   => 'fa-car-wrench',
    'sanitair'  => 'fa-toilet',
    'piscine'   => 'fa-person-swimming',
    'parquet'   => 'fa-layer-group',
    'btp'       => 'fa-helmet-safety',
    'construc'  => 'fa-building',
    'transport' => 'fa-bus',
    'livraison' => 'fa-box-open',
    'garde'     => 'fa-baby',
    'cours'     => 'fa-book-open',
    'sport'     => 'fa-dumbbell',
    'massage'   => 'fa-spa',
    'médic'     => 'fa-kit-medical',
    'medic'     => 'fa-kit-medical',
];

// FONCTION CORRIGÉE - Utilise les emojis de la BD
function getServiceIcon(string $name, string $dbIcon = ''): string {
    global $emoji_to_fa, $icon_map;
    
    // 1. Si l'icône de la BD est un emoji, on le convertit
    if (!empty($dbIcon) && isset($emoji_to_fa[$dbIcon])) {
        return $emoji_to_fa[$dbIcon];
    }
    
    // 2. Si c'est déjà une icône Font Awesome valide
    if (!empty($dbIcon) && $dbIcon !== 'fa-cog' && strpos($dbIcon, 'fa-') === 0) {
        return $dbIcon;
    }
    
    // 3. Chercher par mot-clé dans le nom
    $lower = mb_strtolower($name);
    foreach ($icon_map as $keyword => $icon) {
        if (str_contains($lower, $keyword)) {
            return $icon;
        }
    }
    
    // 4. Fallback générique
    return 'fa-wrench';
}

$query = "SELECT sc.*, 
          COUNT(DISTINCT p.id) as prestataires_count,
          (SELECT COUNT(*) FROM prestataire_videos v WHERE v.categorie_id = sc.id AND v.status = 'public') as videos_count,
          (SELECT AVG(note) FROM avis a JOIN prestataires p2 ON a.prestataire_id = p2.id WHERE p2.metier = sc.name) as avg_rating
          FROM service_categories sc
          LEFT JOIN prestataires p ON p.metier = sc.name AND p.is_approved = 1
          GROUP BY sc.id ORDER BY prestataires_count DESC LIMIT 12";
$stmt = $db->prepare($query); $stmt->execute();
$categories = $stmt->fetchAll();

$query = "SELECT p.*, u.first_name, u.last_name, p.photo,
          (SELECT AVG(note) FROM avis WHERE prestataire_id = p.id) as note,
          (SELECT COUNT(*) FROM avis WHERE prestataire_id = p.id) as avis_count,
          (SELECT COUNT(*) FROM prestataire_videos WHERE prestataire_id = p.id) as videos_count
          FROM prestataires p JOIN users u ON p.user_id = u.id
          WHERE p.is_approved = 1 AND p.is_abonne = 1
          ORDER BY p.note_moyenne DESC LIMIT 6";
$stmt = $db->prepare($query); $stmt->execute();
$featured_prestataires = $stmt->fetchAll();

$query = "SELECT a.*, u.first_name, u.last_name, p.photo as profile_pic, p.metier, p.note_moyenne
          FROM avis a JOIN users u ON a.client_id = u.id
          JOIN prestataires p ON a.prestataire_id = p.id
          WHERE a.note >= 4 ORDER BY a.created_at DESC LIMIT 6";
$stmt = $db->prepare($query); $stmt->execute();
$testimonials = $stmt->fetchAll();

$stats = ['prestataires' => 0, 'clients' => 0, 'services' => count($categories), 'avis' => 0, 'interventions' => 0];

$q = "SELECT COUNT(*) as count FROM prestataires WHERE is_approved = 1";
$s = $db->prepare($q); $s->execute(); $stats['prestataires'] = $s->fetch()['count'];

$q = "SELECT COUNT(*) as count FROM users WHERE user_type = 'client'";
$s = $db->prepare($q); $s->execute(); $stats['clients'] = $s->fetch()['count'];

$q = "SELECT COUNT(*) as count FROM avis";
$s = $db->prepare($q); $s->execute(); $stats['avis'] = $s->fetch()['count'];

$q = "SELECT COUNT(*) as count FROM prestataire_videos WHERE status = 'public'";
$s = $db->prepare($q); $s->execute(); $stats['interventions'] = $s->fetch()['count'] * 10;

include __DIR__ . '/includes/header.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ServiceApp Cameroon - Plateforme de mise en relation professionnelle</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- FONT AWESOME - AJOUT DE MULTIPLES CDN POUR GARANTIR LE CHARGEMENT -->
    <!-- <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> -->
    <!-- <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/fontawesome.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/solid.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/regular.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/brands.min.css"> -->
    
    <!-- Fallback CSS au cas où -->
    <style>
        /* Fallback pour s'assurer que les icônes s'affichent */
        .fas, .far, .fab, .fa-regular, .fa-solid, .fa-brands {
            font-family: 'Font Awesome 6 Free', 'Font Awesome 6 Brands', 'Font Awesome 5 Free', 'Font Awesome 5 Brands', sans-serif;
            font-weight: 900;
        }
        
        /* Test de chargement */
        .fa-test:before {
            content: "⚡";
            font-family: sans-serif;
        }

        /* ===== SLIDER D'IMAGES EN ARRIÈRE-PLAN POUR LA HERO ===== */
        .home-hero {
            position: relative;
            overflow: hidden;
            background: none !important; /* Supprime le gradient pour laisser les images */
        }

        .hero-background-slider {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
        }

        .hero-slide {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            opacity: 0;
            transition: opacity 1.5s ease-in-out;
        }

        .hero-slide.active {
            opacity: 1;
        }

        /* Overlay pour assombrir et faire ressortir le texte */
        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(30,60,114,0.75), rgba(211,84,0,0.65));
            z-index: 1;
        }

        /* Ajustement du contenu pour qu'il soit au-dessus */
        .hero-inner {
            position: relative;
            z-index: 2;
        }
    </style>
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

    <style>
    /* ============================================================
       VARIABLES — palette identique au contact.css
    ============================================================ */
    :root {
        --primary:          #1e3c72;
        --primary-light:    #2a4a8a;
        --primary-dark:     #152b4f;
        --secondary:        #d35400;
        --secondary-light:  #e67e22;
        --secondary-dark:   #b94500;

        --white:      #ffffff;
        --light-gray: #ecf0f1;
        --gray:       #7f8c8d;
        --dark:       #2c3e50;

        --shadow:      0 10px 40px rgba(0,0,0,0.15);
        --shadow-hover:0 15px 30px rgba(0,0,0,0.15);
        --transition:  all 0.4s cubic-bezier(0.68,-0.55,0.265,1.55);
    }

    /* ============================================================
       RESET & BASE
    ============================================================ */
    *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
    html { scroll-behavior:smooth; }
    body {
        font-family: 'Poppins', sans-serif;
        color: var(--dark);
        background: var(--white);
        line-height: 1.6;
        -webkit-font-smoothing: antialiased;
        overflow-x: hidden;
    }
    h1,h2,h3,h4,h5,h6 { font-weight:700; line-height:1.2; color:var(--primary); }
    a { text-decoration:none; }

    .container { max-width:1280px; margin:0 auto; padding:0 2%; }

    /* ============================================================
       HERO  — maintenant avec slider d'images en arrière-plan
    ============================================================ */
    .home-hero {
        padding: 6rem 2% 5rem;
        color: white;
        margin-top: 70px;
        position: relative;
        overflow: hidden;
        background: none !important;
    }

    .hero-inner {
        position:relative; z-index:2;
        display:grid;
        grid-template-columns:1fr 1fr;
        gap:4rem;
        align-items:center;
        max-width:1200px;
        margin:0 auto;
    }

    /* Badge hero */
    .hero-badge {
        display:inline-flex; align-items:center; gap:.5rem;
        padding:.5rem 1.2rem;
        background:rgba(255,255,255,.15);
        border:1px solid rgba(255,255,255,.3);
        border-radius:50px;
        font-size:.85rem; font-weight:600;
        color:white;
        margin-bottom:1.5rem;
        backdrop-filter:blur(6px);
    }
    .hero-badge i { color:rgba(255,255,255,.9); }

    .hero-title {
        font-size:2.8rem;
        font-weight:800;
        color:white;
        margin-bottom:1rem;
        line-height:1.15;
    }
    .hero-title span {
        color:white;
        border-bottom:3px solid rgba(255,255,255,.5);
        padding-bottom:2px;
    }

    .hero-desc {
        font-size:1.1rem;
        opacity:.9;
        margin-bottom:2rem;
        max-width:480px;
        line-height:1.75;
    }

    /* Search bar */
    .search-wrap {
        background: var(--white);
        padding:.5rem;
        border-radius:15px;
        box-shadow: var(--shadow);
        margin-bottom:2rem;
    }
    .search-form { display:flex; gap:.5rem; }

    .s-field { flex:1; position:relative; }
    .s-field i {
        position:absolute; left:1rem; top:50%;
        transform:translateY(-50%);
        color:var(--gray); font-size:.95rem;
        pointer-events:none;
    }
    .s-field input,
    .s-field select {
        width:100%;
        padding:.8rem 1rem .8rem 2.8rem;
        border:2px solid var(--light-gray);
        border-radius:10px;
        font-family:'Poppins',sans-serif;
        font-size:.95rem;
        color:var(--dark);
        background:var(--white);
        transition:var(--transition);
    }
    .s-field input:focus,
    .s-field select:focus {
        border-color:var(--secondary);
        outline:none;
        box-shadow:0 0 0 3px rgba(211,84,0,.1);
    }

    .s-btn {
        padding:0 2rem;
        background: linear-gradient(135deg, var(--primary), var(--secondary));
        color:white;
        border:none;
        border-radius:10px;
        font-family:'Poppins',sans-serif;
        font-weight:600; font-size:1rem;
        cursor:pointer;
        transition:var(--transition);
        white-space:nowrap;
        display:flex; align-items:center; gap:.5rem;
    }
    .s-btn:hover {
        transform:translateY(-2px);
        box-shadow:0 10px 20px rgba(211,84,0,.3);
    }

    /* Stats héro */
    .hero-stats { display:flex; gap:2.5rem; margin-bottom:1.5rem; }
    .hs-num {
        display:block; font-size:2.2rem; font-weight:800;
        color:white; line-height:1; margin-bottom:4px;
    }
    .hs-lbl { font-size:.75rem; opacity:.75; text-transform:uppercase; letter-spacing:1.2px; }

    /* Trust */
    .trust-row { display:flex; align-items:center; gap:1.5rem; }
    .trust-avatars { display:flex; }
    .trust-avatars img {
        width:36px; height:36px; border-radius:50%;
        border:2px solid white; margin-right:-8px; object-fit:cover;
    }
    .trust-more {
        width:36px; height:36px; border-radius:50%;
        background:rgba(255,255,255,.25);
        color:white; font-weight:700; font-size:11px;
        display:flex; align-items:center; justify-content:center;
        margin-left:4px; border:2px solid white;
    }
    .trust-info { opacity:.9; }
    .trust-stars { color:white; letter-spacing:2px; margin-bottom:3px; font-size:.9rem; }

    /* Cartes flottantes héro */
    .hero-visual { position:relative; height:520px; }

    .floating-card {
        position:absolute;
        width:210px; height:265px;
        border-radius:15px;
        overflow:hidden;
        box-shadow:var(--shadow);
        cursor:pointer;
        transition:var(--transition);
        border:2px solid rgba(255,255,255,.2);
    }
    .floating-card img { width:100%; height:100%; object-fit:cover; transition:transform .4s ease; }
    .floating-card:hover {
        transform:translateY(-10px) scale(1.04) !important;
        box-shadow:var(--shadow-hover);
    }
    .floating-card:hover img { transform:scale(1.08); }

    .card-cap {
        position:absolute; bottom:0; left:0; right:0;
        padding:1rem;
        background:linear-gradient(to top, rgba(21,43,79,.9), transparent);
        display:flex; justify-content:space-between; align-items:center;
        transform:translateY(105%);
        transition:transform .35s ease;
    }
    .floating-card:hover .card-cap { transform:translateY(0); }
    .cap-name { font-weight:600; font-size:.9rem; color:white; }
    .cap-note {
        display:flex; align-items:center; gap:3px;
        background:var(--secondary);
        padding:3px 9px; border-radius:50px;
        color:white; font-size:.8rem; font-weight:700;
    }

    .fc-1 { top:20px;  left:0;      animation:floatA 6s ease-in-out infinite; z-index:3; }
    .fc-2 { top:130px; right:0;     animation:floatC 8s ease-in-out infinite; z-index:2; }
    .fc-3 { bottom:20px; left:80px; animation:floatB 7s ease-in-out infinite; z-index:1; }

    @keyframes floatA { 0%,100%{transform:translateY(0)}  50%{transform:translateY(-18px)} }
    @keyframes floatB { 0%,100%{transform:translateY(0)}  50%{transform:translateY(-12px)} }
    @keyframes floatC { 0%,100%{transform:translateY(0)}  50%{transform:translateY(-22px)} }

    /* ============================================================
       SECTION COMMUNE
    ============================================================ */
    .section-header { text-align:center; margin-bottom:3rem; }

    .sec-badge {
        display:inline-flex; align-items:center; gap:.4rem;
        padding:.45rem 1.2rem;
        background:linear-gradient(135deg, rgba(30,60,114,.1), rgba(211,84,0,.1));
        border-radius:50px;
        color:var(--primary);
        font-size:.82rem; font-weight:600;
        margin-bottom:.8rem;
        border:1px solid rgba(30,60,114,.12);
    }
    .sec-badge i { color:var(--secondary); }

    .sec-title { font-size:2rem; color:var(--primary); margin-bottom:.6rem; }
    .sec-title span { color:var(--secondary); }
    .sec-subtitle { font-size:1.05rem; color:var(--gray); max-width:560px; margin:0 auto; line-height:1.7; }

    /* ============================================================
       SERVICES
    ============================================================ */
    .services-section { padding:4rem 2%; background:var(--white); }

    .services-grid {
        display:grid; grid-template-columns:repeat(4,1fr);
        gap:2rem; margin-bottom:3rem;
    }

    .svc-card {
        background:var(--white);
        padding:2rem;
        border-radius:15px;
        box-shadow:var(--shadow);
        text-align:center;
        transition:var(--transition);
        border:1px solid var(--light-gray);
        position:relative; overflow:hidden;
    }
    .svc-card:hover {
        transform:translateY(-5px);
        box-shadow:var(--shadow-hover);
    }

    .svc-icon {
        width:70px; height:70px;
        border-radius:50%;
        background:linear-gradient(135deg, rgba(30,60,114,.1), rgba(211,84,0,.1));
        display:flex; align-items:center; justify-content:center;
        margin:0 auto 1.5rem;
        transition:var(--transition);
    }
    .svc-icon i {
        font-size:1.8rem;
        color:var(--secondary);
        display: inline-block;
    }
    .svc-card:hover .svc-icon {
        background:linear-gradient(135deg, var(--primary), var(--secondary));
    }
    .svc-card:hover .svc-icon i { color:white; }

    .svc-card h3 {
        color:var(--primary);
        margin-bottom:.5rem;
        font-size:1.1rem;
    }
    .svc-card p {
        color:var(--gray);
        line-height:1.5;
        font-size:.9rem;
        margin-bottom:1rem;
    }

    .svc-meta {
        display:flex; justify-content:space-between;
        padding:.7rem 0;
        border-top:1px solid var(--light-gray);
        border-bottom:1px solid var(--light-gray);
        margin-bottom:1rem;
    }
    .svc-meta span { display:flex; align-items:center; gap:5px; font-size:.85rem; color:var(--dark); }
    .svc-meta i { color:var(--secondary); }

    .svc-link {
        display:flex; align-items:center; justify-content:space-between;
        color:var(--primary); font-weight:600; font-size:.9rem;
        transition:color .3s;
    }
    .svc-link:hover { color:var(--secondary); }
    .svc-link i { transition:transform .3s; }
    .svc-link:hover i { transform:translateX(5px); }

    /* ============================================================
       BOUTONS GLOBAUX
    ============================================================ */
    .btn-primary {
        display:inline-flex; align-items:center; gap:.5rem;
        padding:.9rem 2rem;
        background:linear-gradient(135deg, var(--primary), var(--secondary));
        color:white; border:none; border-radius:10px;
        font-family:'Poppins',sans-serif;
        font-weight:600; font-size:1rem;
        cursor:pointer; transition:var(--transition);
        text-decoration:none;
    }
    .btn-primary:hover:not(:disabled) {
        transform:translateY(-2px);
        box-shadow:0 10px 20px rgba(211,84,0,.3);
    }

    .btn-outline {
        display:inline-flex; align-items:center; gap:.5rem;
        padding:.9rem 2rem;
        background:transparent;
        border:2px solid var(--primary);
        border-radius:10px;
        color:var(--primary);
        font-family:'Poppins',sans-serif;
        font-weight:600; font-size:1rem;
        cursor:pointer; transition:var(--transition);
        text-decoration:none;
    }
    .btn-outline:hover {
        background:var(--primary); color:white;
        transform:translateY(-2px);
        box-shadow:0 10px 20px rgba(30,60,114,.25);
    }

    /* ============================================================
       FEATURED PRESTATAIRES
    ============================================================ */
    .featured-section { padding:4rem 2%; background:var(--light-gray); }

    .featured-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 2rem;
    }

    .feat-card {
        background:var(--white);
        border-radius:20px;
        overflow:hidden;
        box-shadow:var(--shadow);
        transition:var(--transition);
    }
    .feat-card:hover {
        transform:translateY(-5px);
        box-shadow:var(--shadow-hover);
    }

    .feat-media { position:relative; height:220px; overflow:hidden; }
    .feat-media img { width:100%; height:100%; object-fit:cover; transition:transform .4s ease; }
    .feat-card:hover .feat-media img { transform:scale(1.06); }
    .feat-media::after {
        content:'';
        position:absolute; inset:0;
        background:linear-gradient(to top, rgba(21,43,79,.5) 0%, transparent 55%);
    }

    .feat-pro {
        position:absolute; top:1rem; right:1rem;
        background:linear-gradient(135deg, var(--primary), var(--secondary));
        color:white; font-size:.7rem; font-weight:700;
        padding:.3rem .8rem; border-radius:50px;
        z-index:2; text-transform:uppercase;
        letter-spacing:.5px;
        display:flex; align-items:center; gap:4px;
    }

    .feat-body { padding:1.5rem; }

    .feat-top { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:.5rem; }
    .feat-name { font-size:1.15rem; margin:0; color:var(--primary); }

    .feat-metier {
        font-size:.75rem; font-weight:600;
        color:var(--secondary);
        background:linear-gradient(135deg, rgba(30,60,114,.07), rgba(211,84,0,.07));
        padding:.3rem .8rem; border-radius:50px;
        border:1px solid rgba(211,84,0,.2);
        white-space:nowrap;
    }

    .feat-stars { display:flex; align-items:center; gap:5px; margin-bottom:.5rem; }
    .star-row { display:flex; gap:2px; }
    .star-row i        { color: var(--secondary); }
    .star-row .fa-star-half-alt { color: var(--secondary); }
    .star-row .far.fa-star      { color: var(--secondary-light); opacity:.4; }
    .feat-rval { font-weight:700; color:var(--dark); font-size:.9rem; }
    .feat-rcnt { color:var(--gray); font-size:.82rem; }

    .feat-loc { display:flex; align-items:center; gap:5px; color:var(--gray); font-size:.88rem; margin-bottom:1.2rem; }
    .feat-loc i { color:var(--secondary); }

    .btn-feat {
        width:100%; padding:.8rem;
        background:transparent;
        border:2px solid var(--light-gray);
        border-radius:10px;
        color:var(--primary);
        font-family:'Poppins',sans-serif;
        font-weight:600; font-size:.9rem;
        cursor:pointer; transition:var(--transition);
        display:flex; align-items:center; justify-content:center;
        gap:.5rem; text-decoration:none;
    }
    .btn-feat:hover {
        background:linear-gradient(135deg, var(--primary), var(--secondary));
        color:white; border-color:transparent;
        box-shadow:0 10px 20px rgba(211,84,0,.3);
        transform:translateY(-2px);
    }

    /* ============================================================
       HOW IT WORKS
    ============================================================ */
    .how-section {
        padding:4rem 2%;
        background:linear-gradient(135deg, var(--primary), var(--secondary));
        position:relative; overflow:hidden;
    }
    .how-section::before {
        content:''; position:absolute; inset:0;
        background-image:
            repeating-linear-gradient(55deg,
                rgba(255,255,255,.04) 0px,rgba(255,255,255,.04) 1px,
                transparent 1px,transparent 40px),
            repeating-linear-gradient(-55deg,
                rgba(255,255,255,.03) 0px,rgba(255,255,255,.03) 1px,
                transparent 1px,transparent 40px);
        pointer-events:none;
    }

    .how-section .sec-badge {
        background:rgba(255,255,255,.15);
        border-color:rgba(255,255,255,.25);
        color:white;
    }
    .how-section .sec-badge i { color:white; }
    .how-section .sec-title { color:white; }
    .how-section .sec-title span { color:white; border-bottom:2px solid rgba(255,255,255,.5); }
    .how-section .sec-subtitle { color:rgba(255,255,255,.85); }

    .steps-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:2rem; position:relative; z-index:1; }

    .steps-grid::before {
        content:''; position:absolute;
        top:44px; left:calc(16.66% + 32px);
        width:calc(66.66% - 64px); height:2px;
        background:rgba(255,255,255,.25); pointer-events:none;
    }

    .step-card {
        background:rgba(255,255,255,.12);
        padding:2rem;
        border-radius:15px;
        text-align:center;
        border:1px solid rgba(255,255,255,.2);
        backdrop-filter:blur(6px);
        transition:var(--transition);
    }
    .step-card:hover {
        transform:translateY(-5px);
        background:rgba(255,255,255,.2);
        box-shadow:0 15px 30px rgba(0,0,0,.15);
    }

    .step-num {
        width:48px; height:48px; border-radius:50%;
        background:rgba(255,255,255,.2);
        border:2px solid rgba(255,255,255,.5);
        display:flex; align-items:center; justify-content:center;
        margin:0 auto 1rem;
        font-size:1.2rem; font-weight:800; color:white;
        transition:var(--transition);
    }
    .step-card:hover .step-num { background:white; color:var(--secondary); border-color:white; }

    .step-ico {
        width:70px; height:70px; border-radius:50%;
        background:rgba(255,255,255,.15);
        display:flex; align-items:center; justify-content:center;
        margin:0 auto 1.5rem;
        transition:var(--transition);
    }
    .step-ico i { font-size:2rem; color:white; }
    .step-card:hover .step-ico { background:rgba(255,255,255,.3); }

    .step-title { font-size:1.3rem; color:white; margin-bottom:.5rem; }
    .step-desc  { color:rgba(255,255,255,.85); line-height:1.6; font-size:.95rem; }

    /* ============================================================
       TESTIMONIALS
    ============================================================ */
    .testi-section { padding:4rem 2%; background:var(--white); }
    .testi-swiper { overflow:hidden; padding-bottom:3rem !important; }

    .testi-card {
        background:var(--white);
        padding:2rem;
        border-radius:20px;
        border:2px solid var(--light-gray);
        box-shadow:var(--shadow);
        height:100%;
        display:flex; flex-direction:column;
        transition:var(--transition);
        position:relative; overflow:hidden;
    }
    .testi-card::after {
        content:''; position:absolute;
        top:0; left:0; right:0; height:4px;
        background:linear-gradient(135deg, var(--primary), var(--secondary));
        border-radius:20px 20px 0 0;
        transform:scaleX(0);
        transition:transform .4s ease; transform-origin:left;
    }
    .testi-card:hover {
        transform:translateY(-5px);
        box-shadow:var(--shadow-hover);
        border-color:rgba(211,84,0,.2);
    }
    .testi-card:hover::after { transform:scaleX(1); }

    .testi-quote { font-size:2.5rem; color:var(--secondary); opacity:.25; line-height:1; margin-bottom:1rem; }
    .testi-text { font-size:.95rem; line-height:1.8; color:var(--gray); font-style:italic; flex:1; margin-bottom:1.5rem; }

    .testi-author { display:flex; align-items:center; gap:1rem; padding-top:1rem; border-top:1px solid var(--light-gray); }
    .testi-author img { width:50px; height:50px; border-radius:50%; border:2px solid var(--secondary); object-fit:cover; }
    .testi-author h4 { font-size:1rem; margin-bottom:2px; color:var(--primary); }
    .testi-author p { font-size:.82rem; color:var(--gray); }

    .swiper-pagination-bullet { background:var(--light-gray); opacity:1; width:8px; height:8px; }
    .swiper-pagination-bullet-active { background:var(--secondary); width:24px; border-radius:10px; }
    .swiper-button-next, .swiper-button-prev {
        width:42px; height:42px; border-radius:50%;
        background:var(--white); border:2px solid var(--light-gray);
        color:var(--primary); transition:var(--transition);
    }
    .swiper-button-next:after, .swiper-button-prev:after { font-size:14px; font-weight:800; }
    .swiper-button-next:hover, .swiper-button-prev:hover {
        background:linear-gradient(135deg, var(--primary), var(--secondary));
        border-color:transparent; color:white;
        box-shadow:0 10px 20px rgba(211,84,0,.3);
    }

    /* ============================================================
       STATS
    ============================================================ */
    .stats-section { padding:3.5rem 2%; background:var(--primary-dark); }

    .stats-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:2rem; }

    .stat-card {
        background:rgba(255,255,255,.06);
        padding:2rem;
        border-radius:15px;
        text-align:center;
        border:1px solid rgba(255,255,255,.1);
        transition:var(--transition);
    }
    .stat-card:hover {
        transform:translateY(-5px);
        background:rgba(255,255,255,.1);
        box-shadow:0 15px 30px rgba(0,0,0,.2);
    }

    .stat-ico {
        width:70px; height:70px; border-radius:50%;
        background:linear-gradient(135deg, rgba(30,60,114,.3), rgba(211,84,0,.3));
        display:flex; align-items:center; justify-content:center;
        margin:0 auto 1.5rem;
    }
    .stat-ico i { font-size:2rem; color:var(--secondary-light); }

    .stat-num {
        display:block; font-size:2.5rem; font-weight:800;
        color:white; line-height:1; margin-bottom:.5rem;
    }
    .stat-lbl { font-size:.85rem; color:rgba(255,255,255,.6); letter-spacing:.5px; }

    /* ============================================================
       CTA
    ============================================================ */
    .cta-section { padding:4rem 2%; background:var(--light-gray); }

    .cta-inner {
        background:linear-gradient(135deg, var(--primary), var(--secondary));
        border-radius:20px;
        padding:3.5rem;
        box-shadow:var(--shadow);
        display:grid; grid-template-columns:1fr 1fr;
        gap:4rem; align-items:center;
        position:relative; overflow:hidden;
    }
    .cta-inner::before {
        content:''; position:absolute;
        top:-60px; right:-60px;
        width:260px; height:260px; border-radius:50%;
        background:rgba(255,255,255,.07);
        pointer-events:none;
    }

    .cta-badge {
        display:inline-flex; align-items:center; gap:.5rem;
        padding:.4rem 1rem;
        background:rgba(255,255,255,.15);
        border:1px solid rgba(255,255,255,.3);
        border-radius:50px; color:white;
        font-size:.82rem; font-weight:600;
        margin-bottom:1rem;
    }
    .cta-title { font-size:2rem; color:white; margin-bottom:1rem; font-weight:700; }
    .cta-desc  { font-size:1rem; color:rgba(255,255,255,.85); line-height:1.75; margin-bottom:1.8rem; }

    .cta-btns { display:flex; gap:1rem; flex-wrap:wrap; position:relative; z-index:1; }

    .btn-cta-white {
        display:inline-flex; align-items:center; gap:.5rem;
        padding:.9rem 2rem;
        background:white; color:var(--primary);
        border:none; border-radius:10px;
        font-family:'Poppins',sans-serif;
        font-weight:700; font-size:1rem;
        cursor:pointer; transition:var(--transition); text-decoration:none;
    }
    .btn-cta-white:hover {
        transform:translateY(-2px);
        box-shadow:0 10px 20px rgba(0,0,0,.2);
    }

    .btn-cta-outline {
        display:inline-flex; align-items:center; gap:.5rem;
        padding:.9rem 2rem;
        background:transparent;
        border:2px solid rgba(255,255,255,.5);
        border-radius:10px; color:white;
        font-family:'Poppins',sans-serif;
        font-weight:600; font-size:1rem;
        cursor:pointer; transition:var(--transition); text-decoration:none;
    }
    .btn-cta-outline:hover {
        border-color:white; background:rgba(255,255,255,.1);
    }

    .cta-numbers { display:flex; justify-content:space-around; align-items:center; flex-wrap:wrap; gap:2rem; position:relative; z-index:1; }
    .cta-num-item { text-align:center; }
    .cta-big { display:block; font-size:3.5rem; font-weight:800; color:white; line-height:1; margin-bottom:.5rem; }
    .cta-small { font-size:.75rem; color:rgba(255,255,255,.75); text-transform:uppercase; letter-spacing:1px; }

    .cta-sep { width:1px; height:80px; background:rgba(255,255,255,.25); }

    /* ============================================================
       BACK TO TOP
    ============================================================ */
    .back-top {
        position:fixed; bottom:2rem; right:2rem;
        width:44px; height:44px;
        background:linear-gradient(135deg, var(--primary), var(--secondary));
        border:none; border-radius:50%;
        color:white; font-size:1rem;
        cursor:pointer; display:flex; align-items:center; justify-content:center;
        opacity:0; visibility:hidden;
        transition: opacity .3s, visibility .3s, transform .3s;
        z-index:99; box-shadow:0 10px 20px rgba(211,84,0,.3);
    }
    .back-top.visible { opacity:1; visibility:visible; }
    .back-top:hover { transform:translateY(-3px); }

    /* ============================================================
       EMPTY STATE
    ============================================================ */
    .empty-state {
        text-align:center; padding:3rem;
        background:var(--light-gray);
        border-radius:15px;
        border:2px dashed var(--light-gray);
    }
    .empty-state i { font-size:3rem; color:var(--gray); margin-bottom:1rem; display:block; }
    .empty-state h3 { margin-bottom:.5rem; }
    .empty-state p { color:var(--gray); }

    /* ============================================================
       RESPONSIVE
    ============================================================ */
    @media(max-width:992px){
        .hero-inner { grid-template-columns:1fr; }
        .hero-visual { order:-1; height:380px; }
        .floating-card { width:175px; height:220px; }
        .fc-1{top:10px;left:3%} .fc-2{top:100px;right:3%} .fc-3{bottom:10px;left:14%}
        .services-grid { grid-template-columns:repeat(2,1fr); }
        .featured-grid { grid-template-columns:repeat(2,1fr); }
        .steps-grid { grid-template-columns:1fr; }
        .steps-grid::before { display:none; }
        .stats-grid { grid-template-columns:repeat(2,1fr); }
        .cta-inner { grid-template-columns:1fr; text-align:center; padding:2.5rem; }
        .cta-btns { justify-content:center; }
        .cta-sep { display:none; }
    }

    @media(max-width:768px){
        .hero-title { font-size:2rem; }
        .hero-visual { height:300px; }
        .floating-card { width:140px; height:175px; }
        .search-form { flex-direction:column; }
        .s-btn { padding:.85rem; justify-content:center; }
        .hero-stats { gap:1.5rem; }
        .services-grid, .featured-grid, .stats-grid { grid-template-columns:1fr; }
        .swiper-button-next, .swiper-button-prev { display:none; }
    }

    @media(max-width:480px){
        .hero-title { font-size:1.7rem; }
        .hero-visual { height:240px; }
        .floating-card { width:115px; height:145px; }
        .cta-big { font-size:2.5rem; }
    }
    </style>
</head>
<body>

<!-- ═══════════════════════════ HERO ═══════════════════════════ -->
<!-- SLIDER D'IMAGES EN ARRIÈRE-PLAN -->
<section class="home-hero" id="hero">
    <!-- Slider d'images en arrière-plan -->
    <div class="hero-background-slider">
        <!-- Image 1 - Remplace l'URL par tes images -->
        <div class="hero-slide active" style="background-image: url('assets/images/slide1.jpg');"></div>
        <!-- Image 2 - Remplace l'URL par tes images -->
        <div class="hero-slide" style="background-image: url('assets/images/slide2.jpg');"></div>
        <!-- Image 3 - Remplace l'URL par tes images -->
        <div class="hero-slide" style="background-image: url('assets/images/slide3.jpg');"></div>
    </div>
    <!-- Overlay pour assombrir et faire ressortir le texte -->
    <div class="hero-overlay"></div>
    
    <div class="hero-inner">
        <!-- Gauche -->
        <div data-aos="fade-right" data-aos-duration="800">

            <div class="hero-badge">
                <i class="fas fa-map-marker-alt"></i>
                ServiceApp Cameroon
                &nbsp;·&nbsp;
                <i class="fas fa-star"></i>
                4.9 / 5
            </div>

            <h1 class="hero-title">
                Des <span>experts</span> à votre<br>service au Cameroun
            </h1>

            <p class="hero-desc">
                Trouvez les meilleurs prestataires près de chez vous.
                Électriciens, plombiers, chauffagistes et plus de 25 métiers vérifiés.
            </p>

            <!-- Search — inputs identiques à .form-group -->
            <div class="search-wrap">
                <form action="pages/prestataires.php" method="GET" class="search-form">
                    <div class="s-field">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" placeholder="Que recherchez-vous ?" autocomplete="off">
                    </div>
                    <div class="s-field">
                        <i class="fas fa-map-marker-alt"></i>
                        <select name="location">
                            <option value="">Ville ou région</option>
                            <option value="douala">Douala</option>
                            <option value="yaounde">Yaoundé</option>
                            <option value="bafoussam">Bafoussam</option>
                            <option value="garoua">Garoua</option>
                            <option value="maroua">Maroua</option>
                            <option value="bamenda">Bamenda</option>
                        </select>
                    </div>
                    <button type="submit" class="s-btn">
                        <i class="fas fa-search"></i> Rechercher
                    </button>
                </form>
            </div>

            <div class="hero-stats">
                <div>
                    <span class="hs-num" data-count="<?= $stats['prestataires'] ?>">0</span>
                    <span class="hs-lbl">Prestataires</span>
                </div>
                <div>
                    <span class="hs-num" data-count="<?= $stats['clients'] ?>">0</span>
                    <span class="hs-lbl">Clients</span>
                </div>
                <div>
                    <span class="hs-num" data-count="<?= $stats['interventions'] ?>">0</span>
                    <span class="hs-lbl">Interventions</span>
                </div>
            </div>

            <div class="trust-row">
                <div class="trust-avatars">
                    <img src="assets/images/avatars/avatar1.jpg" alt="Client">
                    <img src="assets/images/avatars/avatar2.jpg" alt="Client">
                    <img src="assets/images/avatars/avatar3.jpg" alt="Client">
                    <img src="assets/images/avatars/avatar4.jpg" alt="Client">
                    <span class="trust-more">+2k</span>
                </div>
                <div class="trust-info">
                    <div class="trust-stars">
                        <i class="fas fa-star"></i><i class="fas fa-star"></i>
                        <i class="fas fa-star"></i><i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                    </div>
                    <span>10k+ clients satisfaits</span>
                </div>
            </div>
        </div>

        <!-- Droite -->
        <div class="hero-visual" data-aos="fade-left" data-aos-duration="800">
            <div class="floating-card fc-1">
                <img src="assets/images/hero/card-1.jpg" alt="Électricien">
                <div class="card-cap">
                    <span class="cap-name">Électricien</span>
                    <span class="cap-note"><i class="fas fa-star"></i> 4.8</span>
                </div>
            </div>
            <div class="floating-card fc-2">
                <img src="assets/images/hero/card-2.jpg" alt="Plombier">
                <div class="card-cap">
                    <span class="cap-name">Plombier</span>
                    <span class="cap-note"><i class="fas fa-star"></i> 4.9</span>
                </div>
            </div>
            <div class="floating-card fc-3">
                <img src="assets/images/hero/card-3.jpg" alt="Peintre">
                <div class="card-cap">
                    <span class="cap-name">Peintre</span>
                    <span class="cap-note"><i class="fas fa-star"></i> 4.7</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ═══════════════════════════ SERVICES ═══════════════════════════ -->
<section class="services-section" id="services">
    <div class="container">
        <div class="section-header" data-aos="fade-up">
            <span class="sec-badge"><i class="fas fa-crown"></i> Nos services</span>
            <h2 class="sec-title">Découvrez nos <span>25 catégories</span> de services</h2>
            <p class="sec-subtitle">Des professionnels qualifiés et vérifiés partout au Cameroun</p>
        </div>

        <div class="services-grid">
            <?php foreach($categories as $index => $service): ?>
            <div class="svc-card" data-aos="fade-up" data-aos-delay="<?= $index * 50 ?>">
                <div class="svc-icon"><i class="fas <?= getServiceIcon($service['name'], $service['icon'] ?? '') ?>"></i></div>
                <h3><?= htmlspecialchars($service['name']) ?></h3>
                <p><?= htmlspecialchars(substr($service['description'] ?? 'Services professionnels de qualité', 0, 70)) ?>...</p>
                <div class="svc-meta">
                    <span><i class="fas fa-user-tie"></i> <?= $service['prestataires_count'] ?> pros</span>
                    <span><i class="fas fa-star"></i> <?= number_format($service['avg_rating'] ?? 4.5, 1) ?></span>
                </div>
                <a href="pages/prestataires.php?categorie=<?= urlencode($service['name']) ?>" class="svc-link">
                    <span>Voir les prestataires</span>
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            <?php endforeach; ?>
        </div>

        <div style="text-align:center" data-aos="fade-up">
            <a href="pages/services.php" class="btn-outline">
                <span>Explorer tous les services</span>
                <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    </div>
</section>

<!-- ═══════════════════════════ FEATURED ═══════════════════════════ -->
<section class="featured-section" id="featured">
    <div class="container">
        <div class="section-header" data-aos="fade-up">
            <span class="sec-badge"><i class="fas fa-star"></i> Prestataires vedettes</span>
            <h2 class="sec-title">Nos <span>experts</span> recommandés</h2>
            <p class="sec-subtitle">Les meilleurs professionnels sélectionnés pour vous</p>
        </div>

        <?php if(!empty($featured_prestataires)): ?>
        <div class="featured-grid">
            <?php foreach($featured_prestataires as $index => $prestataire): ?>
            <div class="feat-card" data-aos="fade-up" data-aos-delay="<?= $index * 100 ?>">
                <div class="feat-media">
                    <img src="<?= !empty($prestataire['photo']) ? $prestataire['photo'] : 'assets/images/default-prestataire.jpg' ?>"
                         alt="<?= htmlspecialchars($prestataire['first_name'] . ' ' . $prestataire['last_name']) ?>">
                    <?php if($prestataire['is_abonne']): ?>
                    <span class="feat-pro"><i class="fas fa-crown"></i> PRO</span>
                    <?php endif; ?>
                </div>
                <div class="feat-body">
                    <div class="feat-top">
                        <h3 class="feat-name"><?= htmlspecialchars($prestataire['first_name'] . ' ' . $prestataire['last_name']) ?></h3>
                        <span class="feat-metier"><?= htmlspecialchars($prestataire['metier']) ?></span>
                    </div>
                    <div class="feat-stars">
                        <div class="star-row">
                            <?php $note = $prestataire['note'] ?? 0;
                            for($i=1;$i<=5;$i++):
                                if($i<=floor($note)):?><i class="fas fa-star"></i>
                                <?php elseif($i-.5<=$note):?><i class="fas fa-star-half-alt"></i>
                                <?php else:?><i class="far fa-star"></i><?php endif; endfor;?>
                        </div>
                        <span class="feat-rval"><?= number_format($note,1) ?></span>
                        <span class="feat-rcnt">(<?= $prestataire['avis_count'] ?> avis)</span>
                    </div>
                    <div class="feat-loc">
                        <i class="fas fa-map-marker-alt"></i>
                        <span><?= htmlspecialchars($prestataire['localisation'] ?? 'Cameroun') ?></span>
                    </div>
                    <a href="pages/profil_prestataire.php?id=<?= $prestataire['id'] ?>" class="btn-feat">
                        <span>Voir le profil</span><i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state" data-aos="fade-up">
            <i class="fas fa-star"></i>
            <h3>Aucun prestataire vedette pour le moment</h3>
            <p>Revenez plus tard ou explorez nos prestataires disponibles</p>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- ═══════════════════════════ HOW IT WORKS ═══════════════════════════ -->
<section class="how-section" id="howItWorks">
    <div class="container">
        <div class="section-header" data-aos="fade-up">
            <span class="sec-badge"><i class="fas fa-compass"></i> Fonctionnement</span>
            <h2 class="sec-title">Comment ça <span>marche ?</span></h2>
            <p class="sec-subtitle">Trois étapes simples pour trouver le prestataire idéal</p>
        </div>

        <div class="steps-grid">
            <div class="step-card" data-aos="fade-right">
                <div class="step-num">01</div>
                <div class="step-ico"><i class="fas fa-search"></i></div>
                <h3 class="step-title">Recherchez</h3>
                <p class="step-desc">Trouvez le prestataire idéal près de chez vous en utilisant nos filtres avancés</p>
            </div>
            <div class="step-card" data-aos="fade-up">
                <div class="step-num">02</div>
                <div class="step-ico"><i class="fas fa-comments"></i></div>
                <h3 class="step-title">Contactez</h3>
                <p class="step-desc">Discutez directement avec le prestataire via notre messagerie intégrée</p>
            </div>
            <div class="step-card" data-aos="fade-left">
                <div class="step-num">03</div>
                <div class="step-ico"><i class="fas fa-check-circle"></i></div>
                <h3 class="step-title">Profitez</h3>
                <p class="step-desc">Bénéficiez d'un service de qualité et laissez votre avis pour la communauté</p>
            </div>
        </div>
    </div>
</section>

<!-- ═══════════════════════════ TESTIMONIALS ═══════════════════════════ -->
<section class="testi-section" id="testimonials">
    <div class="container">
        <div class="section-header" data-aos="fade-up">
            <span class="sec-badge"><i class="fas fa-star"></i> Témoignages</span>
            <h2 class="sec-title">Ce que disent <span>nos clients</span></h2>
            <p class="sec-subtitle">Des milliers de clients satisfaits nous font confiance</p>
        </div>

        <?php if(!empty($testimonials)): ?>
        <div class="swiper testi-swiper" data-aos="fade-up">
            <div class="swiper-wrapper">
                <?php foreach($testimonials as $t): ?>
                <div class="swiper-slide">
                    <div class="testi-card">
                        <div class="testi-quote"><i class="fas fa-quote-right"></i></div>
                        <p class="testi-text">"<?= htmlspecialchars($t['commentaire'] ?? 'Service exceptionnel !') ?>"</p>
                        <div class="testi-author">
                            <img src="<?= !empty($t['profile_pic']) ? $t['profile_pic'] : 'assets/images/default-avatar.png' ?>"
                                 alt="<?= htmlspecialchars($t['first_name'] ?? 'Client') ?>">
                            <div>
                                <h4><?= htmlspecialchars(($t['first_name'] ?? '') . ' ' . ($t['last_name'] ?? '')) ?></h4>
                                <p><?= htmlspecialchars($t['metier'] ?? 'Client') ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="swiper-pagination"></div>
            <div class="swiper-button-next"></div>
            <div class="swiper-button-prev"></div>
        </div>
        <?php else: ?>
        <div class="empty-state" data-aos="fade-up">
            <i class="fas fa-star"></i>
            <h3>Aucun témoignage pour le moment</h3>
            <p>Soyez le premier à laisser votre avis</p>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- ═══════════════════════════ STATS ═══════════════════════════ -->
<section class="stats-section" id="stats">
    <div class="container">
        <div class="stats-grid">
            <div class="stat-card" data-aos="zoom-in">
                <div class="stat-ico"><i class="fas fa-users"></i></div>
                <span class="stat-num" data-count="<?= $stats['clients'] ?>">0</span>
                <span class="stat-lbl">Clients satisfaits</span>
            </div>
            <div class="stat-card" data-aos="zoom-in" data-aos-delay="100">
                <div class="stat-ico"><i class="fas fa-briefcase"></i></div>
                <span class="stat-num" data-count="<?= $stats['prestataires'] ?>">0</span>
                <span class="stat-lbl">Prestataires experts</span>
            </div>
            <div class="stat-card" data-aos="zoom-in" data-aos-delay="200">
                <div class="stat-ico"><i class="fas fa-clock"></i></div>
                <span class="stat-num" data-count="<?= $stats['interventions'] ?>">0</span>
                <span class="stat-lbl">Interventions réalisées</span>
            </div>
            <div class="stat-card" data-aos="zoom-in" data-aos-delay="300">
                <div class="stat-ico"><i class="fas fa-star"></i></div>
                <span class="stat-num" data-count="4.9">0</span>
                <span class="stat-lbl">Note moyenne</span>
            </div>
        </div>
    </div>
</section>

<!-- ═══════════════════════════ CTA ═══════════════════════════ -->
<section class="cta-section" id="cta">
    <div class="container">
        <div class="cta-inner" data-aos="zoom-in">
            <div style="position:relative;z-index:1">
                <span class="cta-badge"><i class="fas fa-rocket"></i> Rejoignez-nous</span>
                <h2 class="cta-title">Prêt à rejoindre notre communauté ?</h2>
                <p class="cta-desc">
                    Que vous cherchiez un prestataire ou que vous souhaitiez proposer vos services,
                    ServiceApp Cameroon est la plateforme qu'il vous faut.
                </p>
                <div class="cta-btns">
                    <a href="pages/register.php?type=client" class="btn-cta-white">
                        <i class="fas fa-search"></i> Je cherche un service
                    </a>
                    <a href="pages/register_prestataire.php" class="btn-cta-outline">
                        <i class="fas fa-briefcase"></i> Je propose mes services
                    </a>
                </div>
            </div>
            <div class="cta-numbers">
                <div class="cta-num-item">
                    <span class="cta-big">95%</span>
                    <span class="cta-small">Satisfaction</span>
                </div>
                <div class="cta-sep"></div>
                <div class="cta-num-item">
                    <span class="cta-big">98%</span>
                    <span class="cta-small">Réponse 24h</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- BACK TO TOP -->
<button class="back-top" id="backToTop"><i class="fas fa-arrow-up"></i></button>

<!-- SCRIPTS -->
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script src="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js"></script>

<!-- SCRIPT POUR LE SLIDER D'IMAGES -->
<script>
    // Slider automatique des images
    document.addEventListener('DOMContentLoaded', function() {
        const slides = document.querySelectorAll('.hero-slide');
        let currentSlide = 0;
        
        if (slides.length > 0) {
            function changeSlide() {
                // Retirer la classe active de toutes les slides
                slides.forEach(slide => {
                    slide.classList.remove('active');
                });
                
                // Passer à la slide suivante
                currentSlide = (currentSlide + 1) % slides.length;
                
                // Ajouter la classe active à la nouvelle slide
                slides[currentSlide].classList.add('active');
            }
            
            // Changer d'image toutes les 5 secondes
            setInterval(changeSlide, 5000);
        }
    });

    // SCRIPT DE VÉRIFICATION FONT AWESOME
    (function() {
        // Vérifier si Font Awesome est chargé
        function isFontAwesomeLoaded() {
            const testIcon = document.createElement('i');
            testIcon.className = 'fas fa-star';
            testIcon.style.position = 'absolute';
            testIcon.style.opacity = '0';
            document.body.appendChild(testIcon);
            
            const styles = window.getComputedStyle(testIcon);
            const fontFamily = styles.getPropertyValue('font-family');
            
            document.body.removeChild(testIcon);
            
            return fontFamily.includes('Font Awesome') || fontFamily.includes('FontAwesome');
        }
        
        // Si non chargé, forcer le rechargement
        if (!isFontAwesomeLoaded()) {
            console.warn('Font Awesome non chargé, tentative de rechargement...');
            
            const links = [
                'https://use.fontawesome.com/releases/v6.4.0/css/all.css',
                'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css'
            ];
            
            links.forEach(href => {
                const link = document.createElement('link');
                link.rel = 'stylesheet';
                link.href = href;
                document.head.appendChild(link);
            });
        }
    })();

    AOS.init({ duration: 800, once: true, offset: 80 });

    new Swiper('.testi-swiper', {
        slidesPerView: 1, spaceBetween: 24, loop: true,
        autoplay: { delay: 5000, disableOnInteraction: false },
        pagination: { el: '.swiper-pagination', clickable: true },
        navigation: { nextEl: '.swiper-button-next', prevEl: '.swiper-button-prev' },
        breakpoints: { 640: { slidesPerView: 2 }, 1024: { slidesPerView: 3 } }
    });

    // Compteurs animés
    const counters = document.querySelectorAll('[data-count]');
    const obs = new IntersectionObserver(entries => {
        entries.forEach(e => {
            if (!e.isIntersecting) return;
            const el = e.target;
            const target = parseFloat(el.getAttribute('data-count'));
            let count = 0, inc = target / 60;
            const run = () => {
                count += inc;
                if (count < target) {
                    el.textContent = Number.isInteger(target) ? Math.round(count).toLocaleString() : count.toFixed(1);
                    requestAnimationFrame(run);
                } else {
                    el.textContent = Number.isInteger(target) ? target.toLocaleString() : target.toFixed(1);
                }
            };
            run(); obs.unobserve(el);
        });
    });
    counters.forEach(c => obs.observe(c));

    // Back to top
    const btn = document.getElementById('backToTop');
    window.addEventListener('scroll', () => btn.classList.toggle('visible', scrollY > 500));
    btn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>