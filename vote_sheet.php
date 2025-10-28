<?php include('db_connect.php'); ?>
<?php
  session_start();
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
      $$key = htmlspecialchars($value);
    }
  }

  $vchk = $conn->prepare("SELECT COUNT(DISTINCT voting_id) FROM votes WHERE user_id = ?");
  $vchk->bind_param("i", $_SESSION['login_id']);
  $vchk->execute();
  if ($vchk->get_result()->fetch_row()[0] > 0) {
    header('Location:voting.php?page=view_vote');
    exit;
  }

  if (isset($id)) {
    $vote = $conn->prepare("SELECT * FROM voting_list WHERE id = ?");
    $vote->bind_param("i", $id);
    $vote->execute();
    $vote_result = $vote->get_result()->fetch_assoc();

    if ($vote_result) {
      foreach ($vote_result as $key => $value) {
        $$key = htmlspecialchars($value);
      }
    }

    $opts = $conn->prepare("SELECT * FROM voting_opt WHERE voting_id = ?");
    $opts->bind_param("i", $id);
    $opts->execute();
    $opt_result = $opts->get_result();
    $opt_arr = [];
    $set_arr = [];

    while ($row = $opt_result->fetch_assoc()) {
      $opt_arr[$row['category_id']][] = $row;
      $set_arr[$row['category_id']] = ['id' => '', 'max_selection' => 1];
    }

    $settings = $conn->prepare("SELECT * FROM voting_cat_settings WHERE voting_id = ?");
    $settings->bind_param("i", $id);
    $settings->execute();
    $settings_result = $settings->get_result();

    while ($row = $settings_result->fetch_assoc()) {
      $set_arr[$row['category_id']] = $row;
    }
  }
?>

<!-- Styles CSS ultra-créatifs avec Bootstrap 5, animations, et palette audacieuse -->
<style>
    :root {
        --primary-color: #e67e22; /* Orange vif, inspiré des couleurs scout */
        --secondary-color: #2c3e50; /* Bleu nuit profond */
        --success-color: #27ae60; /* Vert forêt, nature scout */
        --danger-color: #e74c3c; /* Rouge audacieux */
        --background: #f1f8e9; /* Vert clair doux, rappel de la nature */
        --dark-bg: #1a252f; /* Bleu foncé, nuit sous les étoiles */
        --light-text: #ffffff;
        --dark-text: #2c3e50;
        --card-bg: #ffffff;
        --card-bg-hover: #e8f5e9;
        --shadow-light: 0 6px 15px rgba(0, 0, 0, 0.1);
        --shadow-dark: 0 8px 20px rgba(0, 0, 0, 0.2);
        --scout-accent: #d4a017; /* Jaune doré, badge scout */
    }

    [data-theme="dark"] {
        --background: var(--dark-bg);
        --light-text: var(--dark-text);
        --dark-text: var(--light-text);
        --card-bg: #2d3a4b;
        --card-bg-hover: #34495e;
        --shadow-light: 0 6px 15px rgba(0, 0, 0, 0.3);
        --shadow-dark: 0 8px 20px rgba(0, 0, 0, 0.4);
    }

    body {
        font-family: 'Noto Sans Arabic', 'Pacifico', cursive, sans-serif; /* Ajout de Pacifico pour un style créatif */
        background: linear-gradient(135deg, var(--background), #e0f2f1); /* Dégradé nature */
        color: var(--dark-text);
        margin: 0;
        padding: 0;
        transition: all 0.5s ease;
        overflow-x: hidden;
    }

    .container-fluid {
        padding: 2rem 1rem;
        background: url('assets/img/nature-bg.jpg') no-repeat center center fixed; /* Fond créatif avec une texture nature (optionnel, ajustez le chemin) */
        background-size: cover;
        backdrop-filter: blur(2px); /* Effet flou moderne */
    }

    .card {
        border: none;
        border-radius: 15px;
        box-shadow: var(--shadow-light);
        background: rgba(255, 255, 255, 0.95); /* Fond semi-transparent pour un look créatif */
        transition: transform 0.4s ease, box-shadow 0.4s ease, background 0.4s ease;
        overflow: hidden;
    }

    .card:hover {
        transform: translateY(-10px) rotate(1deg); /* Rotation ludique */
        box-shadow: var(--shadow-dark);
        background: rgba(232, 245, 233, 0.95);
    }

    .candidate {
        margin: 1.5rem auto;
        padding: 1.5rem;
        cursor: pointer;
        border-radius: 12px;
        background: var(--card-bg);
        box-shadow: var(--shadow-light);
        transition: transform 0.4s ease, background 0.4s ease, box-shadow 0.4s ease, filter 0.4s ease;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        width: 100%;
        max-width: 320px;
        position: relative;
        border: 2px solid var(--scout-accent); /* Bordure dorée scout */
        overflow: hidden;
    }

    .candidate::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(222, 184, 135, 0.2), transparent);
        z-index: 0;
        transition: transform 0.6s ease;
    }

    .candidate:hover {
        transform: scale(1.08) rotate(-1deg); /* Rotation ludique au hover */
        background: var(--card-bg-hover);
        box-shadow: var(--shadow-dark);
        filter: brightness(1.1);
    }

    .candidate:hover::before {
        transform: rotate(45deg);
    }

    .candidate img {
        height: 200px; /* Taille créative et grande pour un look premium */
        width: 200px; /* Carré pour une cohérence visuelle */
        object-fit: cover; /* Rogner pour s’adapter au carré */
        border-radius: 10px;
        margin: auto;
        transition: transform 0.4s ease, box-shadow 0.4s ease, filter 0.4s ease;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        border: 3px solid var(--scout-accent); /* Bordure dorée autour des images */
        z-index: 1;
    }

    .candidate:hover img {
        transform: scale(1.15) rotate(5deg); /* Rotation ludique au hover */
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.25);
        filter: brightness(1.2);
    }

    span.rem_btn {
        position: absolute;
        right: 1.2rem;
        top: -0.8rem;
        z-index: 10;
        display: none;
        background: var(--primary-color);
        border-radius: 50%;
        padding: 0.4rem;
        box-shadow: var(--shadow-light);
    }

    span.rem_btn.active {
        display: block;
        animation: pulse 1.5s infinite;
    }

    @keyframes pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.1); }
        100% { transform: scale(1); }
    }

    .rem_btn .btn-primary {
        padding: 0.5rem 0.9rem;
        font-size: 1.1rem;
        background: var(--primary-color);
        border: none;
        border-radius: 50%;
        transition: background 0.4s ease, transform 0.4s ease, box-shadow 0.4s ease;
        box-shadow: var(--shadow-light);
    }

    .rem_btn .btn-primary:hover {
        background: #d35400;
        transform: scale(1.2);
        box-shadow: var(--shadow-dark);
    }

    .text-center {
        font-family: 'Noto Sans Arabic', 'Pacifico', cursive, sans-serif;
        color: var(--dark-text);
        font-weight: 700;
        text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.1); /* Ombre créative sur le texte */
    }

    /* Ajustements spécifiques pour mobile */
    @media (max-width: 768px) {
        .candidate {
            width: 90vw;
            padding: 1.2rem;
            margin: 0.5rem auto;
            max-width: none;
        }

        .candidate img {
            height: 250px; /* Agrandir encore plus sur mobile pour un look impactant */
            width: 250px;
        }

        .btn-primary {
            font-size: 1.2rem;
            padding: 1rem 2rem;
            border-radius: 10px;
            box-shadow: var(--shadow-light);
        }

        .btn-primary:hover {
            transform: scale(1.1);
            box-shadow: var(--shadow-dark);
        }

        .card {
            border-radius: 18px;
            backdrop-filter: blur(3px);
        }

        .container-fluid {
            background: linear-gradient(135deg, var(--background), #a5d6a7);
            padding: 1.5rem;
        }
    }

    /* Ajustements pour tablette */
    @media (min-width: 768px) and (max-width: 1024px) {
        .candidate {
            width: 80%;
            max-width: 280px;
        }

        .candidate img {
            height: 220px;
            width: 220px;
        }
    }

    /* Ajustements pour desktop */
    @media (min-width: 1025px) {
        .candidate {
            width: 45vw; /* Légèrement réduit pour un look aéré */
            max-width: 320px;
        }

        .candidate img {
            height: 200px;
            width: 200px;
        }
    }

    /* Animation d’entrée pour les candidats */
    .candidate {
        animation: slideIn 0.8s ease-out;
    }

    @keyframes slideIn {
        0% { opacity: 0; transform: translateY(20px); }
        100% { opacity: 1; transform: translateY(0); }
    }

    /* Toggle mode clair/sombre avec un design créatif */
    .theme-toggle {
        position: fixed;
        top: 1.5rem;
        right: 1.5rem;
        padding: 0.6rem 1.2rem;
        background: var(--scout-accent);
        color: var(--dark-text);
        border: none;
        border-radius: 10px;
        cursor: pointer;
        transition: background 0.4s ease, transform 0.4s ease, box-shadow 0.4s ease;
        z-index: 1000;
        font-family: 'Pacifico', cursive;
        box-shadow: var(--shadow-light);
        text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.1);
    }

    .theme-toggle:hover {
        background: #f1c40f;
        transform: scale(1.1);
        box-shadow: var(--shadow-dark);
    }
</style>

<!-- HTML avec structure Bootstrap 5 et design créatif -->
<div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-lg-10 col-md-10 col-sm-12">
            <div class="card">
                <div class="card-body">
                    <form action="" id="manage-vote">
                        <input type="hidden" name="voting_id" value="<?php echo isset($id) ? htmlspecialchars($id) : ''; ?>">
                        <div class="col-12">
                            <div class="text-center mb-4">
                                <h2 class="card-title fw-bold text-shadow"><b><?php echo isset($title) ? $title : 'عنوان التصويت'; ?></b></h2>
                                <p class="card-text text-muted"><small><b><?php echo isset($description) ? $description : 'وصف التصويت'; ?></b></small></p>
                            </div>
                            
                            <?php 
                            if (isset($id)) {
                                $cats = $conn->prepare("SELECT * FROM category_list WHERE id IN (SELECT category_id FROM voting_opt WHERE voting_id = ?)");
                                $cats->bind_param("i", $id);
                                $cats->execute();
                                $cats_result = $cats->get_result();

                                while ($row = $cats_result->fetch_assoc()):
                            ?>
                                <hr class="my-4 border-3 border-dark opacity-75">
                                <div class="row mb-3">
                                    <div class="col-12 text-center">
                                        <small class="text-muted fw-bold">الحد الأقصى للتصويت: <b><?php echo $set_arr[$row['id']]['max_selection']; ?></b></small>
                                    </div>
                                    <div class="col-12 text-center">
                                        <small class="text-muted fw-bold">الحد الأدنى للتصويت: <b><?php echo $set_arr[$row['id']]['min_selection']; ?></b></small>
                                    </div>
                                </div>
                                <div class="row row-cols-1 row-cols-md-3 row-cols-lg-4 g-5 mt-3 justify-content-center animate__animated animate__fadeIn">
                                    <?php foreach ($opt_arr[$row['id']] as $candidate): ?>
                                        <div class="col d-flex justify-content-center">
                                            <div class="candidate" style="position: relative;" data-cid="<?php echo htmlspecialchars($row['id']); ?>" data-max="<?php echo $set_arr[$row['id']]['max_selection']; ?>" data-name="<?php echo htmlspecialchars($row['category']); ?>">
                                                <input type="checkbox" name="opt_id[<?php echo htmlspecialchars($row['id']); ?>][]" value="<?php echo htmlspecialchars($candidate['id']); ?>" style="display: none" aria-label="اختر <?php echo $candidate['opt_txt']; ?>">
                                                <span class="rem_btn">
                                                    <label for="" class="btn btn-primary"><span class="fas fa-check"></span></label>
                                                </span>
                                                <div class="item text-center" data-id="<?php echo htmlspecialchars($candidate['id']); ?>">
                                                    <div class="d-flex justify-content-center">
                                                        <?php if (isset($candidate['image_path'])): ?>
                                                            <img src="assets/img/<?php echo htmlspecialchars($candidate['image_path']); ?>" alt="<?php echo htmlspecialchars($candidate['opt_txt']); ?>" class="img-fluid shadow-sm" loading="lazy">
                                                        <?php endif; ?>
                                                    </div>
                                                    <br>
                                                    <div class="mt-2">
                                                        <large class="text-center d-block fw-bold text-dark text-shadow"><b><?php echo ucwords($candidate['opt_txt']); ?></b></large>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endwhile; } ?>
                        </div>
                        <hr class="my-4 border-3 border-dark opacity-75">
                        <button type="submit" class="btn btn-primary btn-block w-100 py-3 mt-4 animate__animated animate__pulse">تأكيد التصويت</button>
                    </form>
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

<script>
    $(document).ready(function() {
        $('.candidate').on('click', function(e) {
            e.preventDefault();
            var chk = $(this).find('input[type="checkbox"]').prop("checked");
            var cid = $(this).data('cid');
            var max = parseInt($(this).data('max'));
            var name = $(this).data('name');

            if (chk) {
                $(this).find('input[type="checkbox"]').prop("checked", false);
                $(this).removeClass('selected').addClass('animate__shakeX'); // Animation de secousse
                setTimeout(() => $(this).removeClass('animate__shakeX'), 1000);
            } else {
                var checkedCount = $("input[name='opt_id[" + cid + "][]']:checked").length;
                if (max === 1) {
                    $("input[name='opt_id[" + cid + "][]']").prop("checked", false);
                    $('.candidate').removeClass('selected');
                    $(this).find('input[type="checkbox"]').prop("checked", true);
                    $(this).addClass('selected').addClass('animate__tada'); // Animation de célébration
                    setTimeout(() => $(this).removeClass('animate__tada'), 1000);
                } else if (checkedCount >= max) {
                    alert_toast("اختر فقط " + max + " لفئة " + name, "warning");
                    return false;
                } else {
                    $(this).find('input[type="checkbox"]').prop("checked", true);
                    $(this).addClass('selected').addClass('animate__bounceIn');
                    setTimeout(() => $(this).removeClass('animate__bounceIn'), 1000);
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

        $('#manage-vote').on('submit', function(e) {
            e.preventDefault();
            start_load();
            $.ajax({
                url: 'ajax.php?action=submit_vote',
                method: 'POST',
                data: $(this).serialize(),
                error: function(xhr, status, error) {
                    console.error('Erreur AJAX:', error);
                    alert_toast('حدث خطأ أثناء التصويت، حاول لاحقًا', 'danger');
                },
                success: function(resp) {
                    if (resp == 1) {
                        alert_toast("تم تأكيد التصويت بنجاح", "success");
                        $('#manage-vote .btn-primary').addClass('animate__heartBeat');
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else {
                        alert_toast("فشل التصويت، حاول مرة أخرى", "danger");
                    }
                },
                complete: function() {
                    end_load();
                }
            });
        });

        // Ajout d’un toggle pour le mode clair/sombre avec animation
        const toggleTheme = document.createElement('button');
        toggleTheme.className = 'theme-toggle animate__animated animate__fadeIn';
        toggleTheme.innerHTML = '<i class="fas fa-moon"></i> تغيير الثيم';
        toggleTheme.onclick = () => {
            const currentTheme = document.body.getAttribute('data-theme');
            document.body.setAttribute('data-theme', currentTheme === 'dark' ? 'light' : 'dark');
            toggleTheme.innerHTML = currentTheme === 'dark' ? '<i class="fas fa-sun"></i> تغيير الثيم' : '<i class="fas fa-moon"></i> تغيير الثيم';
            toggleTheme.classList.add('animate__rubberBand');
            setTimeout(() => toggleTheme.classList.remove('animate__rubberBand'), 1000);
        };
        document.body.appendChild(toggleTheme);

        // Animation initiale pour la carte
        $('.card').addClass('animate__animated animate__zoomIn');
    });

    window.start_load = function() {
        $('body').prepend('<div id="preloader" class="position-fixed top-0 start-0 w-100 h-100 bg-white d-flex align-items-center justify-content-center" style="z-index: 9999; opacity: 0.8;"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">جار التحميل...</span></div></div>');
    }

    window.end_load = function() {
        $('#preloader').fadeOut('fast', function() {
            $(this).remove();
        });
    }

    window.alert_toast = function($msg = 'TEST', $bg = 'success') {
        $('#alert_toast').removeClass('bg-success bg-danger bg-info bg-warning').addClass('bg-' + $bg);
        $('#alert_toast .toast-body').html($msg);
        $('#alert_toast').toast({ delay: 3000 }).toast('show');
    }
</script>