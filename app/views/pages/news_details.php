<?php extract($data); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $news['titre_actualite'] . ' - ADIIL'; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="/styles/event_details_style.css">
    <link rel="stylesheet" href="/styles/general_style.css">
    <link rel="stylesheet" href="/styles/header_style.css">
    <link rel="stylesheet" href="/styles/footer_style.css">
</head>
<body class="body_margin">

<?php require APP . '/views/layouts/header.php'; ?>

<section class="event-details">
    <?php if($news['image_actualite'] == null):?>
        <img src="/admin/ressources/default_images/event.jpg" alt="Image de l'actualite">
    <?php else:?>
        <img src="<?= img_url($news['image_actualite']) ?>" alt="Image de l'actualite">
    <?php endif?>
    
    <h1><?php echo strtoupper($news['titre_actualite']); ?></h1>

    <div>
        <h2><?php echo date('d/m/Y', strtotime($news['date_actualite'])); ?></h2>
    </div>
    
    <ul></ul>
    
    <p><?php echo nl2br(htmlspecialchars($news['contenu_actualite'])); ?></p>
</section>

<?php require APP . '/views/layouts/footer.php'; ?>

</body>
</html>
