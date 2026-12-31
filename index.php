<?php
include 'functions.php';
?>
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Camere Web din Maramureș</title>
    <meta name="description" content="Webcam-uri în direct din zona Maramureș, în special de la munte">
    <meta name="keywords" content="webcam, maramureș, baia mare, romania, românia, munte, cavnic, suior, ignis, varful ignis, borsa, borșa, pasul prislop">

    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="icon" href="/icon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="manifest" href="/site.webmanifest">
    <meta name="theme-color" content="#333333">

    <link href="css/style.css?v=<?php echo substr(md5_file('css/style.css'), 0, 8); ?>" rel="stylesheet">
</head>
<body>

<header>
    <p>Webcam-uri în direct din zona Maramureș (Baia Mare, Tăuții-Măgherăuș, Cavnic, Baraj Firiza, Borșa),
        în special de la munte (Șuior, Cavnic, vârful Igniș, Stațiunea Izvoare, Telescaun și pârtie Borșa)</p>
</header>

<main>

<?php image_cam("webcam_suior_1", "Șuior", "https://camsuior1.npoint.ro/control/faststream.jpg?stream=full&fps=3&framecount=1000"); ?>

<?php image_cam("webcam_suior_2", "Șuior", "https://camsuior2.npoint.ro/control/faststream.jpg?stream=full&fps=3&framecount=1000"); ?>

<?php image_cam("webcam_suior_3", "Șuior", "https://camsuior3.npoint.ro/control/faststream.jpg?stream=full&fps=3&framecount=1000"); ?>

<?php image_cam("webcam_suior_4", "Șuior", "https://camsuior4.npoint.ro/control/faststream.jpg?stream=full&fps=3&framecount=1000"); ?>

<?php hls_cam("suior_2", "Șuior Cota 1000", "https://w3.webcamromania.ro/partiasuior2/index.m3u8"); ?>

<?php hls_cam("webcam_bm", "Baia Mare", "https://digilive.rcs-rds.ro/digilivedge/baia_mare_desktop.stream/index.m3u8"); ?>

<?php image_cam("webcam_aeroclub_bm", "Tăuții-Măgherăuș - Aeroclubul Baia Mare", "/cam/aeroclubul-baia-mare.jpg"); ?>

<div class="cam">
    <iframe width=500 height=280 src="https://ignis.maramures.io/player" title="Webcam Vârful Igniș - LIVE" frameborder="0" allow="accelerometer https://www.youtube.com; autoplay https://www.youtube.com; clipboard-write https://www.youtube.com; encrypted-media https://www.youtube.com; gyroscope https://www.youtube.com; picture-in-picture https://www.youtube.com; web-share https://www.youtube.com" allowfullscreen></iframe>
</div>

<?php image_cam("webcam_izvoare", "Stațiunea Izvoare - Pârtie", "/cam/izvoare-brazi.jpg"); ?>

<?php hls_cam("webcam_izvoare_cora", "Izvoare - Pârtia Cora", "https://w1.webcamromania.ro/partiacora/index.m3u8"); ?>

<?php image_cam("webcam_cavnic1", "Cavnic - Roata 1", "/cam/cavnic-roata-1.jpg"); ?>
<?php image_cam("webcam_cavnic2", "Cavnic - Roata 2", "/cam/cavnic-roata-2.jpg"); ?>
<?php image_cam("webcam_cavnic3", "Cavnic - Roata 3", "/cam/cavnic-roata-3.jpg"); ?>

<div title="Simared - Baraj Firiza" class="cam">
    <iframe width=500 height=280 src="https://rtsp.me/embed/fYstFyAz/" allowfullscreen
            name="Simared - Baraj Firiza" scrolling="no" seamless="seamless" frameborder="0"></iframe>
</div>

</main>

<script src="js/hls.min.js"></script>
</body>
</html>
