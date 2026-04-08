<link rel="shortcut icon" href="<?= APP_URL ?>admin/ressources/favicon.png" type="image/x-icon">
<script>const APP_URL = '<?= APP_URL ?>';</script>

<?php
    // Session déjà démarrée dans index.php
    $isUserLoggedIn = isset($_SESSION['userid']);
    $isAdmin = isset($_SESSION['isAdmin']) && $_SESSION['isAdmin'] ;
?>


<!-- HEADER -->
<header>
    <a id="accueil" href="<?= APP_URL ?>">
        <img src="<?= APP_URL ?>assets/logo.png" alt="Logo de l'ADIIL">
    </a>
    <nav>
        <ul>
            <li>
                <a href="<?= APP_URL ?>events">Événements</a>
            </li>
            <li>
                <a href="<?= APP_URL ?>news">Actualités</a>
            </li>
            <li>
                <a href="<?= APP_URL ?>shop">Boutique</a>
            </li>
            <li>
                <a href="<?= APP_URL ?>grade">Grades</a>
            </li>

            <?php if ($isUserLoggedIn): ?>
                <li>
                    <a href="<?= APP_URL ?>agenda">Agenda</a>
                </li>
            <?php endif; ?>

            <li>
                <a href="<?= APP_URL ?>about">À propos</a>
            </li>

            <?php if ($isUserLoggedIn): ?>
                <li>
                    <a href="<?= APP_URL ?>account">Mon compte</a>
                </li>

                <?php if ($isAdmin): ?>
                  <li>
                      <a id="header_admin" href="<?= APP_URL ?>admin/admin.php">Panel Admin</a>
                  </li>
                <?php endif; ?>

            <?php else: ?>
                <li>
                    <a href="<?= APP_URL ?>login">Se connecter</a>
                </li>
            <?php endif; ?>


        </ul>
    </nav>
</header>
