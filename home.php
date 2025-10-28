<?php
include('db_connect.php');

// Supprimer session_start() si déjà appelé dans index.php
if (!isset($_SESSION['login_id'])) {
    header('location:login.php');
    exit;
}

// Utilisation de requêtes préparées avec MySQLi pour éviter les injections SQL
$voting = $conn->prepare("SELECT * FROM voting_list WHERE is_default = 1");
$voting->execute();
$voting_result = $voting->get_result()->fetch_assoc();

if ($voting_result) {
    foreach ($voting_result as $key => $value) {
        $$key = htmlspecialchars($value); // Protection contre XSS
    }
}

// Récupérer les votes pour cette session de vote
$votes = $conn->prepare("SELECT * FROM votes WHERE voting_id = ?");
$votes->bind_param("i", $id);
$votes->execute();
$votes_result = $votes->get_result();
$v_arr = [];

while ($row = $votes_result->fetch_assoc()) {
    if (!isset($v_arr[$row['voting_opt_id']])) {
        $v_arr[$row['voting_opt_id']] = 0;
    }
    $v_arr[$row['voting_opt_id']] += 1;
}

// Récupérer les options de vote
$opts = $conn->prepare("SELECT * FROM voting_opt WHERE voting_id = ?");
$opts->bind_param("i", $id);
$opts->execute();
$opts_result = $opts->get_result();
$opt_arr = [];

while ($row = $opts_result->fetch_assoc()) {
    $opt_arr[$row['category_id']][] = $row;
}

// Récupérer le nombre total de votants et d'utilisateurs
$users_count = $conn->query("SELECT * FROM users WHERE type = 2")->num_rows;
$voted_count = $conn->query("SELECT DISTINCT(user_id) FROM votes WHERE voting_id = " . $id)->num_rows;
?>

<!-- Styles CSS existants + améliorations sur .candidate et les nombres uniquement -->
<style>
    /* Conserver les styles existants sans les modifier */
    .custom-menu {
        z-index: 1000;
        position: absolute;
        background-color: #ffffff;
        border: 1px solid #0000001c;
        border-radius: 5px;
        padding: 8px;
        min-width: 13vw;
    }

    a.custom-menu-list {
        width: 100%;
        display: flex;
        color: #4c4b4b;
        font-weight: 600;
        font-size: 1em;
        padding: 1px 11px;
    }

    span.card-icon {
        position: absolute;
        font-size: 3em;
        bottom: 0.2em;
        color: #ffffff80;
    }

    .file-item {
        cursor: pointer;
    }

    a.custom-menu-list:hover, .file-item:hover, .file-item.active {
        background: #80808024;
    }

    table th, td {
        /*border-left: 1px solid gray;*/
    }

    .candidate_name {
        margin: 8px;
        margin-left: 3.4em;
        margin-right: 3em;
        width: 100%;
    }

    .img-field {
        display: flex;
        height: 8vh;
        width: 4.3vw;
        padding: 0.3em;
        background: #80808047;
        border-radius: 50%;
        position: absolute;
        left: -0.7em;
        top: -0.7em;
    }

    .candidate img {
        height: 100%;
        width: 100%;
        margin: auto;
        border-radius: 50%;
    }

    .vote-field {
        position: absolute;
        right: 0;
        bottom: -0.4em;
    }

    /* Améliorations sur .candidate uniquement, style moderne, créatif, et thématique scout, sans hover incliné */
    .candidate {
        margin: auto;
        width: 23vw;
        padding: 0 10px;
        border-radius: 20px;
        margin-bottom: 1em;
        display: flex;
        border: 3px solid #00000008;
        background: #8080801a;
        box-shadow: var(--shadow-light); /* Ajout d’une ombre moderne */
        transition: transform 0.5s ease, box-shadow 0.5s ease, background 0.5s ease; /* Transition fluide */
        position: relative;
        overflow: hidden;
        z-index: 1;
    }

    .candidate::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(212, 160, 23, 0.3), transparent); /* Effet scout doré */
        z-index: -1;
        transition: transform 0.6s ease, opacity 0.6s ease;
        opacity: 0.2;
    }

    .candidate:hover {
        transform: scale(1.05); /* Supprimer l’inclinaison, utiliser uniquement scale */
        box-shadow: var(--shadow-dark); /* Ombre plus prononcée au hover */
        background: #8080802a; /* Légère modification pour un effet hover */
    }

    .candidate:hover::before {
        transform: rotate(45deg);
        opacity: 0.4;
    }

    /* Améliorations sur les nombres dans .vote-field et les cartes */
    .vote-field .badge-success {
        background: var(--success-color);
        border-radius: 10px;
        padding: 0.5rem 1rem;
        transition: transform 0.5s ease, box-shadow 0.5s ease;
        box-shadow: var(--shadow-light); /* Ombre moderne */
        font-family: 'be IN Normal', sans-serif; /* Police "be IN Normal" pour les nombres */
        color: #000000; /* Texte en noir */
    }

    .vote-field .badge-success:hover {
        transform: scale(1.1); /* Supprimer l’inclinaison, utiliser uniquement scale */
        box-shadow: var(--shadow-dark); /* Ombre plus prononcée au hover */
    }

    .card.bg-info h3, .card.bg-primary h3 {
        font-family: 'be IN Normal', sans-serif; /* Police "be IN Normal" pour les nombres dans les cartes */
        color: #000000; /* Texte en noir */
        text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.15); /* Ombre légère pour les nombres */
        transition: transform 0.5s ease, box-shadow 0.5s ease;
        position: relative;
        z-index: 2;
    }

    .card.bg-info h3:hover, .card.bg-primary h3:hover {
        transform: scale(1.05); /* Supprimer l’inclinaison, utiliser uniquement scale */
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2); /* Ombre au hover */
    }

    /* Variables CSS pour le thème scout (définies dans index.php) */
    :root {
        --primary-color: #e67e22; /* Orange vif, énergie scout */
        --secondary-color: #2c3e50; /* Bleu nuit, ciel étoilé */
        --success-color: #27ae60; /* Vert forêt, nature */
        --danger-color: #e74c3c; /* Rouge feu de camp */
        --background: #f1f8e9; /* Vert clair, prairie */
        --dark-bg: #1a252f; /* Nuit sous les étoiles */
        --light-text: #ffffff;
        --dark-text: #000000; /* Texte en noir pour tous les thèmes */
        --card-bg: #ffffff;
        --card-bg-hover: #e8f5e9;
        --shadow-light: 0 8px 20px rgba(0, 0, 0, 0.1);
        --shadow-dark: 0 12px 30px rgba(0, 0, 0, 0.2);
        --scout-accent: #d4a017; /* Jaune doré, badge scout */
        --nature-gradient: linear-gradient(135deg, #a5d6a7, #e0f2f1); /* Dégradé nature */
    }

    [data-theme="dark"] {
        --background: var(--dark-bg);
        --light-text: #000000; /* Texte en noir même en mode sombre */
        --dark-text: #000000; /* Texte en noir pour tous les thèmes */
        --card-bg: #2d3a4b;
        --card-bg-hover: #34495e;
        --shadow-light: 0 8px 20px rgba(0, 0, 0, 0.3);
        --shadow-dark: 0 12px 30px rgba(0, 0, 0, 0.4);
        --nature-gradient: linear-gradient(135deg, #1a252f, #2c3e50);
    }

    /* Ajustements pour mobile */
    @media (max-width: 768px) {
        .candidate {
            width: 92vw;
            padding: 0 8px;
        }

        .vote-field .badge-success {
            font-size: 0.9em;
            padding: 0.4rem 0.8rem;
        }

        .card.bg-info h3, .card.bg-primary h3 {
            font-size: 1.2em;
        }
    }

    /* Ajustements pour tablette */
    @media (min-width: 768px) and (max-width: 1024px) {
        .candidate {
            width: 85%;
        }

        .vote-field .badge-success {
            font-size: 1em;
            padding: 0.5rem 1rem;
        }

        .card.bg-info h3, .card.bg-primary h3 {
            font-size: 1.5em;
        }
    }

    /* Ajustements pour desktop */
    @media (min-width: 1025px) {
        .candidate {
            width: 23vw;
        }

        .vote-field .badge-success {
            font-size: 1.1em;
            padding: 0.5rem 1rem;
        }

        .card.bg-info h3, .card.bg-primary h3 {
            font-size: 1.8em;
        }
    }

    /* Animation d’entrée pour les candidats */
    .candidate {
        animation: bounceIn 1s ease-out;
    }

    @keyframes bounceIn {
        0% { opacity: 0; transform: scale(0.8) translateY(20px); }
        50% { transform: scale(1.1) translateY(-10px); }
        100% { opacity: 1; transform: scale(1) translateY(0); }
    }
</style>

<div class="containe-fluid">
    <?php 
    $voting = $conn->query("SELECT * FROM voting_list WHERE is_default = 1");
    foreach ($voting->fetch_array() as $key => $value) {
        $$key = htmlspecialchars($value); // Protection contre XSS
    }
    $votes = $conn->query("SELECT * FROM votes WHERE voting_id = $id");
    $v_arr = [];
    while ($row = $votes->fetch_assoc()) {
        if (!isset($v_arr[$row['voting_opt_id']])) {
            $v_arr[$row['voting_opt_id']] = 0;
        }
        $v_arr[$row['voting_opt_id']] += 1;
    }
    $opts = $conn->query("SELECT * FROM voting_opt WHERE voting_id = " . $id);
    $opt_arr = [];
    while ($row = $opts->fetch_assoc()) {
        $opt_arr[$row['category_id']][] = $row;
    }

    // Récupérer le nombre total de votants et d'utilisateurs
    $users_count = $conn->query("SELECT * FROM users WHERE type = 2")->num_rows;
    $voted_count = $conn->query("SELECT DISTINCT(user_id) FROM votes WHERE voting_id = " . $id)->num_rows;
    ?>
    <div class="row">
        <div class="col-lg-12">
            <div class="card col-md-4 offset-2 bg-info float-left">
                <div class="card-body text-white">
                    <h4><b>الناخبون</b></h4>
                    <hr>
                    <span class="card-icon"><i class="fa fa-users"></i></span>
                    <h3 class="text-right animate__animated animate__pulse"><b><?php echo $users_count; ?></b></h3>
                </div>
            </div>
            <div class="card col-md-4 offset-2 bg-primary ml-4 float-left">
                <div class="card-body text-white">
                    <h4><b>تم التصويت</b></h4>
                    <hr>
                    <span class="card-icon"><i class="fa fa-user-tie"></i></span>
                    <h3 class="text-right animate__animated animate__pulse"><b><?php echo $voted_count; ?></b></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3 ml-3 mr-3">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-body">
                    <div class="text-center">
                        <h3><b><?php echo htmlspecialchars($title); ?></b></h3>
                        <small><b><?php echo htmlspecialchars($description); ?></b></small>
                    </div>
                    <?php 
                    $cats = $conn->query("SELECT * FROM category_list WHERE id IN (SELECT category_id FROM voting_opt WHERE voting_id = '" . $id . "')");
                    while ($row = $cats->fetch_assoc()):
                    ?>
                        <hr>
                        <div class="row mb-4">
                            <div class="col-md-12">
                                <div class="text-center">
                                    <h3><b><?php echo htmlspecialchars($row['category']); ?></b></h3>
                                </div>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <?php foreach ($opt_arr[$row['id']] as $candidate): ?>
                                <div class="candidate" style="position: relative;">
                                    <div class="img-field">
                                        <img src="assets/img/<?php echo htmlspecialchars($candidate['image_path']); ?>" alt="<?php echo htmlspecialchars($candidate['opt_txt']); ?>" class="img-fluid" loading="lazy">
                                    </div>
                                    <div class="candidate_name"><?php echo htmlspecialchars($candidate['opt_txt']); ?></div>
                                    <div class="vote-field">
                                        <span class="badge badge-success animate__animated animate__pulse"><large><b><?php echo isset($v_arr[$candidate['id']]) ? number_format($v_arr[$candidate['id']]) : 0; ?></b></large></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Script JavaScript avec animations créatives et mode clair/sombre -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/js/all.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/particles.js/2.0.0/particles.min.js"></script>

<script>
    $(document).ready(function() {
        // Initialisation des particules pour un effet scout naturel
        particlesJS('particles-js', {
            particles: {
                number: { value: 100, density: { enable: true, value_area: 800 } },
                color: { value: ['#e67e22', '#27ae60', '#d4a017'] },
                shape: { type: 'polygon', polygon: { nb_sides: 5 } }, /* Étoiles pentagonales pour un look scout */
                size: { value: 5, random: true, anim: { enable: true, speed: 2.5 } },
                line_linked: { enable: true, distance: 150, color: '#d4a017', opacity: 0.5, width: 1.5 },
                move: { enable: true, speed: 3.5, direction: 'none', random: true, straight: false, out_mode: 'out', bounce: true, attract: { enable: false, rotateX: 600, rotateY: 1200 } }
            },
            interactivity: {
                detect_on: 'canvas',
                events: { onhover: { enable: true, mode: 'bubble' }, onclick: { enable: true, mode: 'push' }, resize: true },
                modes: {
                    bubble: { distance: 250, size: 12, duration: 2.5, opacity: 0.8, speed: 4 },
                    push: { particles_nb: 6 }
                }
            }
        });

        // Ajout d’un toggle pour le mode clair/sombre avec effet 3D sans inclinaison
        const toggleTheme = document.createElement('button');
        toggleTheme.className = 'theme-toggle animate__animated animate__fadeIn';
        toggleTheme.innerHTML = '<i class="fas fa-moon"></i> تغيير الثيم';
        toggleTheme.onclick = () => {
            const currentTheme = document.body.getAttribute('data-theme');
            document.body.setAttribute('data-theme', currentTheme === 'dark' ? 'light' : 'dark');
            toggleTheme.innerHTML = currentTheme === 'dark' ? '<i class="fas fa-sun"></i> تغيير الثيم' : '<i class="fas fa-moon"></i> تغيير الثيم';
            toggleTheme.classList.add('animate__rubberBand animate__faster');
            setTimeout(() => toggleTheme.classList.remove('animate__rubberBand'), 800);

            // Réinitialiser les particules au changement de thème
            particlesJS('particles-js', {
                particles: {
                    number: { value: 100, density: { enable: true, value_area: 800 } },
                    color: { value: [currentTheme === 'dark' ? '#e67e22' : '#27ae60', '#d4a017'] },
                    shape: { type: 'polygon', polygon: { nb_sides: 5 } }, /* Étoiles pentagonales pour un look scout */
                    size: { value: 5, random: true, anim: { enable: true, speed: 2.5 } },
                    line_linked: { enable: true, distance: 150, color: '#d4a017', opacity: 0.5, width: 1.5 },
                    move: { enable: true, speed: 3.5, direction: 'none', random: true, straight: false, out_mode: 'out', bounce: true, attract: { enable: false, rotateX: 600, rotateY: 1200 } }
                },
                interactivity: {
                    detect_on: 'canvas',
                    events: { onhover: { enable: true, mode: 'bubble' }, onclick: { enable: true, mode: 'push' }, resize: true },
                    modes: {
                        bubble: { distance: 250, size: 12, duration: 2.5, opacity: 0.8, speed: 4 },
                        push: { particles_nb: 6 }
                    }
                }
            });
        };
        document.body.appendChild(toggleTheme);

        // Animation initiale pour les candidats et les nombres uniquement
        $('.candidate').addClass('animate__animated animate__bounceIn animate__slower');
        $('.vote-field .badge-success, .card.bg-info h3, .card.bg-primary h3').addClass('animate__animated animate__pulse');

        window.start_load = function() {
            $('body').prepend('<div id="preloader" class="position-fixed top-0 start-0 w-100 h-100 bg-white d-flex align-items-center justify-content-center" style="z-index: 9999; opacity: 0.9;"><div class="spinner-grow text-primary" role="status"><span class="visually-hidden">جار التحميل...</span></div></div>');
        }

        window.end_load = function() {
            $('#preloader').fadeOut('fast', function() {
                $(this).remove();
            }).addClass('animate__animated animate__fadeOut');
        }

        window.alert_toast = function($msg = 'TEST', $bg = 'success') {
            $('#alert_toast').removeClass('bg-success bg-danger bg-info bg-warning').addClass('bg-' + $bg);
            $('#alert_toast .toast-body').html($msg);
            $('#alert_toast').toast({ delay: 3500 }).toast('show').addClass('animate__animated animate__bounceIn');
        }
    });

    // Ajout d’un conteneur pour les particules (optionnel, à placer dans le body si nécessaire)
    $('body').prepend('<div id="particles-js" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1;"></div>');
</script>