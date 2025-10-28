<?php
session_start();
if ($_SESSION['login_type'] != 1) {
    header('location:login.php');
    exit;
}
include('./header.php');
?>

<!DOCTYPE html>
<html lang="ar">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نظام التصويت - Scouts du Maroc</title>
    <!-- Inclure les dépendances via header.php (pas besoin de les redéfinir ici) -->
</head>

<style>
    body {
        font-family: 'be IN Normal', sans-serif; /* Police "be IN Normal" pour tout le texte arabe */
        background: var(--nature-gradient); /* Dégradé naturel scout */
        color: #000000; /* Texte en noir par défaut */
        margin: 0;
        padding: 0;
        transition: all 0.6s ease;
        overflow-x: hidden;
        background-attachment: fixed; /* Fixer le fond pour un effet immersif */
        position: relative;
    }

    body::before {
        content: '';
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: url('assets/img/scout-camp-bg.jpg') no-repeat center center; /* Fond créatif avec une scène de camp scout (optionnel, ajustez le chemin) */
        background-size: cover;
        backdrop-filter: blur(4px); /* Effet flou moderne et créatif */
        z-index: -2;
    }

    body::after {
        content: '';
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(255, 255, 255, 0.85); /* Fond semi-transparent pour contraste */
        z-index: -1;
        transition: opacity 0.6s ease;
    }

    [data-theme="dark"] body::after {
        background: rgba(45, 58, 75, 0.85);
    }

    #view-panel {
        padding: 2.5rem 1.5rem;
        position: relative;
        z-index: 2;
        animation: fadeIn 1s ease-out;
    }

    @keyframes fadeIn {
        0% { opacity: 0; transform: translateY(20px); }
        100% { opacity: 1; transform: translateY(0); }
    }

    .toast {
        background: rgba(0, 0, 0, 0.7) !important;
        color: #ffffff !important;
        border: none;
        border-radius: 12px;
        box-shadow: var(--shadow-light);
        transition: transform 0.5s ease, box-shadow 0.5s ease;
    }

    .toast:hover {
        transform: scale(1.05) rotate(2deg);
        box-shadow: var(--shadow-dark);
    }

    .modal-content {
        border-radius: 15px;
        box-shadow: var(--shadow-dark);
        background: rgba(255, 255, 255, 0.9);
        transition: transform 0.5s ease, box-shadow 0.5s ease, rotate 0.5s ease;
    }

    .modal-content:hover {
        transform: translateY(-5px) rotate(-2deg);
        box-shadow: var(--shadow-dark);
    }

    .modal-header, .modal-footer {
        border: none;
        background: rgba(255, 255, 255, 0.8);
    }

    .btn-primary {
        background: var(--primary-color);
        border: none;
        border-radius: 10px;
        transition: transform 0.5s ease, box-shadow 0.5s ease, background 0.5s ease, rotate 0.5s ease;
        box-shadow: var(--shadow-light);
    }

    .btn-primary:hover {
        transform: scale(1.1) rotate(2deg);
        background: #d35400;
        box-shadow: var(--shadow-dark);
    }

    .btn-secondary {
        background: var(--secondary-color);
        border: none;
        border-radius: 10px;
        transition: transform 0.5s ease, box-shadow 0.5s ease, background 0.5s ease, rotate 0.5s ease;
        box-shadow: var(--shadow-light);
    }

    .btn-secondary:hover {
        transform: scale(1.1) rotate(-2deg);
        background: #1a252f;
        box-shadow: var(--shadow-dark);
    }

    .back-to-top {
        background: var(--scout-accent);
        border-radius: 50%;
        box-shadow: var(--shadow-light);
        transition: transform 0.5s ease, box-shadow 0.5s ease, rotate 0.5s ease;
        padding: 0.8rem;
    }

    .back-to-top:hover {
        transform: scale(1.2) rotate(180deg);
        box-shadow: var(--shadow-dark);
    }

    /* Variables CSS pour le thème scout (définies dans header.php) */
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

    .text-shadow {
        text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.15);
    }

    /* Ajustements pour mobile */
    @media (max-width: 768px) {
        #view-panel {
            padding: 1.5rem 1rem;
        }

        .btn-primary, .btn-secondary {
            font-size: 0.9rem;
            padding: 0.6rem 1.2rem;
        }

        .modal-dialog {
            margin: 0.5rem;
        }

        .navbar-brand img {
            height: 30px;
        }
    }

    /* Ajustements pour tablette */
    @media (min-width: 768px) and (max-width: 1024px) {
        #view-panel {
            padding: 2rem 1.2rem;
        }

        .btn-primary, .btn-secondary {
            font-size: 1rem;
            padding: 0.8rem 1.5rem;
        }

        .navbar-brand img {
            height: 35px;
        }
    }

    /* Ajustements pour desktop */
    @media (min-width: 1025px) {
        #view-panel {
            padding: 2.5rem 1.5rem;
        }

        .navbar-brand img {
            height: 40px;
        }
    }
</style>

<body data-theme="light">
    <!-- Conteneur pour les particules (optionnel, à activer si nécessaire) -->
    <div id="particles-js" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1;"></div>

    <?php include 'topbar.php'; ?>
    <?php include 'navbar.php'; ?>

    <!-- Toast pour les alertes (déjà inclus dans header.php, mais redéfini ici pour personnalisation) -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 11;">
        <div id="alert_toast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-body text-white"></div>
        </div>
    </div>

    <main id="view-panel" class="animate__animated animate__fadeIn">
        <?php $page = isset($_GET['page']) ? $_GET['page'] : 'home'; ?>
        <?php include $page . '.php'; ?>
    </main>

    <div id="preloader"></div>
    <a href="#" class="back-to-top animate__animated animate__fadeIn"><i class="fa fa-arrow-up"></i></a>

    <!-- Modal de confirmation -->
    <div class="modal fade" id="confirm_modal" role="dialog">
        <div class="modal-dialog modal-md" role="document">
            <div class="modal-content animate__animated animate__zoomIn">
                <div class="modal-header">
                    <h5 class="modal-title text-dark fw-bold text-shadow">التأكيد</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body text-dark">
                    <div id="delete_content"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary animate__animated animate__bounceIn" id="confirm" onclick="">اكمل</button>
                    <button type="button" class="btn btn-secondary animate__animated animate__bounceIn" data-dismiss="modal">إغلاق</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal universel -->
    <div class="modal fade" id="uni_modal" role="dialog">
        <div class="modal-dialog modal-md" role="document">
            <div class="modal-content animate__animated animate__zoomIn">
                <div class="modal-header">
                    <h5 class="modal-title text-dark fw-bold text-shadow"></h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body text-dark">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary animate__animated animate__bounceIn" id="submit" onclick="$('#uni_modal form').submit()">الحفظ</button>
                    <button type="button" class="btn btn-secondary animate__animated animate__bounceIn" data-dismiss="modal">إلغاء</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Fonctions globales (définies dans header.php, mais redéfinies ici pour compatibilité)
        window.start_load = function() {
            $('body').prepend('<div id="preloader2" class="position-fixed top-0 start-0 w-100 h-100 bg-white d-flex align-items-center justify-content-center" style="z-index: 9999; opacity: 0.9;"><div class="spinner-grow text-primary" role="status"><span class="visually-hidden">جار التحميل...</span></div></div>');
        }

        window.end_load = function() {
            $('#preloader2').fadeOut('fast', function() {
                $(this).remove();
            }).addClass('animate__animated animate__fadeOut');
        }

        window.uni_modal = function($title = '', $url = '') {
            start_load();
            $.ajax({
                url: $url,
                error: err => {
                    console.log(err);
                    alert_toast("حدث خطأ، حاول لاحقًا", "danger");
                },
                success: function(resp) {
                    if (resp) {
                        $('#uni_modal .modal-title').html($title);
                        $('#uni_modal .modal-body').html(resp);
                        $('#uni_modal').modal('show');
                        end_load();
                    }
                }
            });
        }

        window._conf = function($msg = '', $func = '', $params = []) {
            $('#confirm_modal #confirm').attr('onclick', $func + "(" + $params.join(',') + ")");
            $('#confirm_modal .modal-body').html($msg);
            $('#confirm_modal').modal('show');
        }

        window.alert_toast = function($msg = 'TEST', $bg = 'success') {
            $('#alert_toast').removeClass('bg-success bg-danger bg-info bg-warning').addClass('bg-' + $bg);
            $('#alert_toast .toast-body').html($msg);
            $('#alert_toast').toast({ delay: 3000 }).toast('show');
        }

        $(document).ready(function() {
            $('#preloader').fadeOut('fast', function() {
                $(this).remove();
            }).addClass('animate__animated animate__fadeOut');

            // Animation initiale pour le main
            $('#view-panel').addClass('animate__animated animate__fadeIn');

            // Animation au scroll pour le back-to-top
            $(window).scroll(function() {
                if ($(this).scrollTop() > 100) {
                    $('.back-to-top').fadeIn('slow').addClass('animate__animated animate__pulse');
                } else {
                    $('.back-to-top').fadeOut('slow').removeClass('animate__pulse');
                }
            });

            $('.back-to-top').click(function(e) {
                e.preventDefault();
                $('html, body').animate({ scrollTop: 0 }, 'slow');
            });
        });
    </script>
</body>
</html>