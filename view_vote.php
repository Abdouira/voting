<?php include('db_connect.php'); ?>
<?php
	// Supprimer session_start() si déjà appelé dans voting.php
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

	// Récupérer les votes de l'utilisateur pour cette session de vote
	$mvotes = $conn->prepare("SELECT * FROM votes WHERE voting_id = ? AND user_id = ?");
	$mvotes->bind_param("ii", $id, $_SESSION['login_id']);
	$mvotes->execute();
	$mvotes_result = $mvotes->get_result();
	$vote_arr = [];

	while ($row = $mvotes_result->fetch_assoc()) {
		$vote_arr[$row['category_id']][] = $row;
	}

	// Vérifier si aucun vote n'a été trouvé pour rediriger automatiquement
	if (empty($vote_arr)) {
		header('Location:voting.php');
		exit; // Assure que le script s'arrête après la redirection
	}

	// Récupérer les options de vote
	$opts = $conn->prepare("SELECT * FROM voting_opt WHERE voting_id = ?");
	$opts->bind_param("i", $id);
	$opts->execute();
	$opts_result = $opts->get_result();
	$opt_arr = [];

	while ($row = $opts_result->fetch_assoc()) {
		$opt_arr[$row['id']] = $row;
	}
?>

<!-- Styles CSS ultra-créatifs avec police "be IN Normal", Bootstrap 5, animations 3D, et thème scout -->
<style>
    @font-face {
        font-family: 'be IN Normal';
        src: url('assets/fonts/bein-ar-normal.ttf') format('truetype');
        font-weight: normal;
        font-style: normal;
    }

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

    body {
        font-family: 'be IN Normal', sans-serif; /* Police "be IN Normal" pour tout le texte arabe */
        background: var(--nature-gradient);
        color: var(--dark-text); /* Texte en noir par défaut */
        margin: 0;
        padding: 0;
        transition: all 0.6s ease;
        overflow-x: hidden;
        background-attachment: fixed; /* Fixer le fond pour un effet immersif */
    }

    .container-fluid {
        padding: 2.5rem 1.5rem;
        background: url('assets/img/scout-camp-bg.jpg') no-repeat center center fixed; /* Fond créatif avec une scène de camp scout (optionnel, ajustez le chemin) */
        background-size: cover;
        backdrop-filter: blur(4px); /* Effet flou moderne et créatif */
        position: relative;
    }

    .container-fluid::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(255, 255, 255, 0.85); /* Fond semi-transparent pour contraste */
        z-index: 1;
        transition: opacity 0.6s ease;
    }

    [data-theme="dark"] .container-fluid::before {
        background: rgba(45, 58, 75, 0.85);
    }

    .card {
        border: none;
        border-radius: 20px;
        box-shadow: var(--shadow-light);
        background: rgba(255, 255, 255, 0.9);
        transition: transform 0.5s ease, box-shadow 0.5s ease, background 0.5s ease, rotate 0.5s ease;
        overflow: hidden;
        position: relative;
        z-index: 2;
    }

    .card:hover {
        transform: translateY(-15px) rotate(2deg); /* Rotation ludique 3D */
        box-shadow: var(--shadow-dark);
        background: rgba(232, 245, 233, 0.9);
        rotate: -2deg; /* Rotation subtile pour un effet 3D */
    }

    .candidate {
        margin: 1.5rem auto;
        padding: 1.8rem;
        cursor: pointer;
        border-radius: 15px;
        background: var(--card-bg);
        box-shadow: var(--shadow-light);
        transition: transform 0.5s ease, background 0.5s ease, box-shadow 0.5s ease, filter 0.5s ease, rotate 0.5s ease;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        width: 100%;
        max-width: 350px;
        position: relative;
        border: 3px solid var(--scout-accent);
        overflow: hidden;
        z-index: 2;
    }

    .candidate::before {
        content: '';
        position: absolute;
        top: -60%;
        left: -60%;
        width: 220%;
        height: 220%;
        background: radial-gradient(circle, rgba(212, 160, 23, 0.3), transparent), url('assets/img/scout-pattern.png') no-repeat center center; /* Motif scout créatif */
        z-index: -1;
        transition: transform 0.8s ease, opacity 0.8s ease;
        opacity: 0.5;
    }

    .candidate:hover {
        transform: scale(1.1) rotate(-3deg); /* Rotation ludique 3D au hover */
        background: var(--card-bg-hover);
        box-shadow: var(--shadow-dark);
        filter: brightness(1.15);
        rotate: 3deg;
    }

    .candidate:hover::before {
        transform: rotate(30deg);
        opacity: 0.8;
    }

    .candidate img {
        height: 220px; /* Taille créative et grande pour un look impactant */
        width: 220px; /* Carré pour une cohérence visuelle */
        object-fit: cover; /* Rogner pour s’adapter au carré */
        border-radius: 12px;
        margin: auto;
        transition: transform 0.5s ease, box-shadow 0.5s ease, filter 0.5s ease, rotate 0.5s ease;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.2);
        border: 4px solid var(--scout-accent);
        z-index: 3;
        position: relative;
    }

    .candidate:hover img {
        transform: scale(1.2) rotate(5deg); /* Rotation ludique au hover */
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.3);
        filter: brightness(1.2);
        rotate: -5deg;
    }

    .text-center {
        font-family: 'be IN Normal', sans-serif; /* Police "be IN Normal" pour les titres */
        color: #000000; /* Texte en noir fixe */
        font-weight: 700;
        text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.15);
        letter-spacing: 1px; /* Espacement créatif */
    }

    /* Ajustements spécifiques pour mobile */
    @media (max-width: 768px) {
        .candidate {
            width: 92vw;
            padding: 1.5rem;
            margin: 0.5rem auto;
            max-width: none;
            border-width: 4px;
        }

        .candidate img {
            height: 280px; /* Agrandir encore plus sur mobile pour un look frappant */
            width: 280px;
        }

        .text-center {
            font-size: 1.5rem; /* Augmenter la taille du texte sur mobile */
        }
    }

    /* Ajustements pour tablette */
    @media (min-width: 768px) and (max-width: 1024px) {
        .candidate {
            width: 85%;
            max-width: 300px;
        }

        .candidate img {
            height: 240px;
            width: 240px;
        }

        .text-center {
            font-size: 1.3rem;
        }
    }

    /* Ajustements pour desktop */
    @media (min-width: 1025px) {
        .candidate {
            width: 40vw; /* Réduit pour un look aéré et créatif */
            max-width: 350px;
        }

        .candidate img {
            height: 220px;
            width: 220px;
        }

        .text-center {
            font-size: 1.2rem;
        }
    }

    /* Animations d’entrée créatives */
    .candidate {
        animation: bounceIn 1s ease-out;
    }

    @keyframes bounceIn {
        0% { opacity: 0; transform: scale(0.8) translateY(20px); }
        50% { transform: scale(1.1) translateY(-10px); }
        100% { opacity: 1; transform: scale(1) translateY(0); }
    }

    /* Parallaxe légère pour les cartes (effet 3D) */
    .card {
        perspective: 1000px;
    }

    .card:hover {
        transform: translateY(-15px) rotateY(5deg) rotateX(-5deg);
    }

    /* Toggle mode clair/sombre avec effet 3D */
    .theme-toggle {
        position: fixed;
        top: 2rem;
        right: 2rem;
        padding: 0.8rem 1.5rem;
        background: var(--scout-accent);
        color: #000000; /* Texte en noir */
        border: none;
        border-radius: 12px;
        cursor: pointer;
        transition: background 0.5s ease, transform 0.5s ease, box-shadow 0.5s ease, rotate 0.5s ease;
        z-index: 1000;
        font-family: 'Pacifico', cursive; /* Conserver Pacifico pour le toggle */
        box-shadow: var(--shadow-light);
        text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.15);
        transform-style: preserve-3d;
    }

    .theme-toggle:hover {
        background: linear-gradient(45deg, #f1c40f, #d4a017);
        transform: scale(1.15) rotateY(10deg);
        box-shadow: var(--shadow-dark);
        rotate: -10deg;
        color: #000000; /* Texte en noir */
    }
</style>

<div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-lg-10 col-md-10 col-sm-12">
            <div class="card">
                <div class="card-body">
                    <div class="col-12">
                        <div class="text-center mb-4">
                            <small><b>التصويت الخاص بك ل</b></small>	
                            <h2 class="card-title fw-bold text-shadow animate__animated animate__zoomIn"><b><?php echo isset($title) ? $title : 'عنوان التصويت'; ?></b></h2>
                            <p class="card-text text-muted animate__animated animate__fadeIn"><small><b><?php echo isset($description) ? $description : 'وصف التصويت'; ?></b></small></p>
                        </div>
                        
                        <?php 
                        if (isset($id)) {
                            $cats = $conn->prepare("SELECT * FROM category_list WHERE id IN (SELECT category_id FROM voting_opt WHERE voting_id = ?)");
                            $cats->bind_param("i", $id);
                            $cats->execute();
                            $cats_result = $cats->get_result();

                            while ($row = $cats_result->fetch_assoc()):
                                if (isset($vote_arr[$row['id']]) && is_array($vote_arr[$row['id']]) && !empty($vote_arr[$row['id']])) {
                        ?>
                                    <hr class="my-4 border-3 border-dark opacity-75 animate__animated animate__slideInLeft">
                                    <div class="row mb-3">
                                        <div class="col-12 text-center">
                                            <h3 class="text-center fw-bold text-shadow animate__animated animate__fadeInUp"><b><?php echo htmlspecialchars($row['category']); ?></b></h3>
                                        </div>
                                    </div>
                                    <div class="row row-cols-1 row-cols-md-3 row-cols-lg-4 g-5 mt-3 justify-content-center animate__animated animate__fadeIn">
                                        <?php foreach ($vote_arr[$row['id']] as $key => $voted): ?>
                                            <div class="col d-flex justify-content-center">
                                                <div class="candidate" style="position: relative;">
                                                    <div class="item text-center" data-id="<?php echo htmlspecialchars($voted['voting_opt_id']); ?>">
                                                        <div class="d-flex justify-content-center">
                                                            <?php if (isset($opt_arr[$voted['voting_opt_id']]['image_path'])): ?>
                                                                <img src="assets/img/<?php echo htmlspecialchars($opt_arr[$voted['voting_opt_id']]['image_path']); ?>" alt="<?php echo htmlspecialchars($opt_arr[$voted['voting_opt_id']]['opt_txt']); ?>" class="img-fluid shadow-sm animate__animated animate__zoomIn" loading="lazy">
                                                            <?php endif; ?>
                                                        </div>
                                                        <br>
                                                        <div class="mt-2">
                                                            <large class="text-center d-block fw-bold text-dark text-shadow animate__animated animate__fadeInUp"><b><?php echo ucwords($opt_arr[$voted['voting_opt_id']]['opt_txt']); ?></b></large>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                        <?php
                                }
                            endwhile;
                        } else {
                        ?>
                            <div class="text-center mt-4">
                                <p class="text-muted fw-bold animate__animated animate__shakeX">معرف التصويت غير محدد. يرجى التحقق من الرابط.</p>
                            </div>
                        <?php
                        }
                        ?>
                    </div>
                    <hr class="my-4 border-3 border-dark opacity-75 animate__animated animate__slideInRight">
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
<script src="https://cdnjs.cloudflare.com/ajax/libs/particles.js/2.0.0/particles.min.js"></script> <!-- Pour les particules créatives -->

<script>
    $(document).ready(function() {
        // Initialisation des particules pour un effet scout naturel (optionnel, à activer si nécessaire)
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

        $('.candidate').on('click', function(e) {
            e.preventDefault();
            var chk = $(this).find('input[type="checkbox"]').prop("checked");
            var cid = $(this).data('cid');
            var max = parseInt($(this).data('max'));
            var name = $(this).data('name');

            if (chk) {
                $(this).find('input[type="checkbox"]').prop("checked", false);
                $(this).removeClass('selected').addClass('animate__shakeX animate__faster');
                setTimeout(() => $(this).removeClass('animate__shakeX'), 800);
            } else {
                var checkedCount = $("input[name='opt_id[" + cid + "][]']:checked").length;
                if (max === 1) {
                    $("input[name='opt_id[" + cid + "][]']").prop("checked", false);
                    $('.candidate').removeClass('selected');
                    $(this).find('input[type="checkbox"]').prop("checked", true);
                    $(this).addClass('selected').addClass('animate__tada animate__faster');
                    setTimeout(() => $(this).removeClass('animate__tada'), 800);
                } else if (checkedCount >= max) {
                    alert_toast("اختر فقط " + max + " لفئة " + name, "warning");
                    return false;
                } else {
                    $(this).find('input[type="checkbox"]').prop("checked", true);
                    $(this).addClass('selected').addClass('animate__bounceIn animate__faster');
                    setTimeout(() => $(this).removeClass('animate__bounceIn'), 800);
                }
            }

            $('.candidate').each(function() {
                if ($(this).find('input[type="checkbox"]').prop("checked")) {
                    $(this).find('.rem_btn').addClass('active');
                } else {
                    $(this).find('.rem_btn').removeClass('active');
                }
            });
        });

        // Ajout d’un toggle pour le mode clair/sombre avec effet 3D et particules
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

        // Animation initiale pour la carte et les éléments
        $('.card').addClass('animate__animated animate__zoomIn animate__slower');
        $('.candidate').addClass('animate__animated animate__bounceIn animate__slower');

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