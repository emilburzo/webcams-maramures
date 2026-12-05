<?php
include 'functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Camere Web din Maramureș</title>
    <meta name="description" content="Webcam-uri în direct din zona Maramureș, în special de la munte">
    <meta name="keywords" content="webcam, maramureș, baia mare, romania, românia, munte, cavnic, suior, lacul mogoșa, lacul bodi, ignis, varful ignis, borsa, borșa, pasul prislop">

    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="icon" href="/icon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="manifest" href="/site.webmanifest">
    <meta name="theme-color" content="#333333">

    <link href="css/style.css" rel="stylesheet">
</head>
<body>

<header>
    <p>Webcam-uri în direct din zona Maramureș (Baia Mare, Tăuții-Măgherăuș, Cavnic, Baraj Firiza, Borșa),
        în special de la munte (Șuior, Lacul Mogoșa / Bodi, Cavnic, vârful Igniș, Stațiunea Izvoare, Telescaun și pârtie Borșa)</p>
</header>

<main>

<script>
(function () {
    var ready = fetch('/freecam-init', { method: 'HEAD', credentials: 'same-origin' })
        .then(function () { return true; })
        .catch(function () { return false; });

    function getCookie(name) {
        var m = document.cookie.match('(^|;)\\s*' + name + '\\s*=\\s*([^;]+)');
        return m ? m[2] : null;
    }

    window._freecamSign = function (src) {
        var url = src.charAt(0) === '/' ? 'https://live.freecam.ro:5443' + src : src;
        return ready.then(function (ok) {
            if (!ok) throw new Error('session failed');
            var xsrf = getCookie('XSRF-TOKEN');
            if (!xsrf) throw new Error('no XSRF token');
            return fetch('/freecam-sign', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-XSRF-TOKEN': decodeURIComponent(xsrf)
                },
                body: JSON.stringify({ url: url })
            });
        }).then(function (r) {
            if (!r.ok) throw new Error('sign ' + r.status);
            return r.json();
        }).then(function (data) {
            if (!data || !data.signed) throw new Error('no signed url');
            // freecam's edges only send CORS headers for their own origin, so the
            // browser can't load them cross-origin: route both edges through our
            // proxy, which answers same-origin and spoofs their Referer/Origin
            var live2 = 'https://live2.freecam.ro:5443/LiveApp';
            if (data.signed.indexOf(live2) === 0) return '/LiveApp2' + data.signed.slice(live2.length);
            return data.signed.replace('https://live.freecam.ro:5443', '');
        });
    };
})();
</script>

<div id="webcam_suior_1_wrapper" class="cam">
    <img alt="Webcam Șuior" title="Șuior"
         src="https://camsuior1.npoint.ro/control/faststream.jpg?stream=full&fps=3&framecount=1000&rand=<?php echo time(); ?>"
         onerror="document.getElementById('webcam_suior_1_wrapper').style.display = 'none';"/>
</div>

<div id="webcam_suior_2_wrapper" class="cam">
    <img alt="Webcam Șuior" title="Șuior"
         src="https://camsuior2.npoint.ro/control/faststream.jpg?stream=full&fps=3&framecount=1000&rand=<?php echo time(); ?>"
         onerror="document.getElementById('webcam_suior_2_wrapper').style.display = 'none';"/>
</div>

<div id="webcam_suior_3_wrapper" class="cam">
    <img alt="Webcam Șuior" title="Șuior"
         src="https://camsuior3.npoint.ro/control/faststream.jpg?stream=full&fps=3&framecount=1000&rand=<?php echo time(); ?>"
         onerror="document.getElementById('webcam_suior_3_wrapper').style.display = 'none';"/>
</div>

<div id="webcam_suior_4_wrapper" class="cam">
    <img alt="Webcam Șuior" title="Șuior"
         src="https://camsuior4.npoint.ro/control/faststream.jpg?stream=full&fps=3&framecount=1000&rand=<?php echo time(); ?>"
         onerror="document.getElementById('webcam_suior_4_wrapper').style.display = 'none';"/>
</div>

<?php hls_cam("suior_2", "Șuior Cota 1000", "https://w3.webcamromania.ro/partiasuior2/index.m3u8"); ?>

<?php hls_cam("webcam_bm", "Baia Mare", "https://digilive.rcs-rds.ro/digilivedge/baia_mare_desktop.stream/index.m3u8"); ?>

<?php hls_cam("webcam_aeroclub_bm", "Tăuții-Măgherăuș - Aeroclubul Baia Mare", "https://live2.freecam.ro:5443/LiveApp/streams/aeroclubul-romaniei-aeroclubul-baia-mare.m3u8"); ?>

<div class="cam">
    <iframe width=500 height=280 src="https://ignis.maramures.io/player" title="Webcam Vârful Igniș - LIVE" frameborder="0" allow="accelerometer https://www.youtube.com; autoplay https://www.youtube.com; clipboard-write https://www.youtube.com; encrypted-media https://www.youtube.com; gyroscope https://www.youtube.com; picture-in-picture https://www.youtube.com; web-share https://www.youtube.com" allowfullscreen></iframe>
</div>

<?php hls_cam("webcam_izvoare", "Stațiunea Izvoare - Pârtie", "/LiveApp/streams/partia-de-schi-brazi-izvoare.m3u8"); ?>

<?php hls_cam("webcam_izvoare_cora", "Izvoare - Pârtia Cora", "https://w1.webcamromania.ro/partiacora/index.m3u8"); ?>

<?php hls_cam("domeniul_mogosa_lac", "Domeniul Mogoșa - Lac", "https://w2.webcamromania.ro/mmdomeniulmogoslac/index.m3u8"); ?>

<?php hls_cam("webcam_cavnic", "Cavnic - Roata 1", "/LiveApp/streams/partia-de-schi-cavnic-roata-1.m3u8"); ?>

<?php hls_cam("webcam_cavnic2", "Cavnic - Roata 2", "/LiveApp/streams/partia-de-schi-cavnic-roata-2.m3u8"); ?>

<?php hls_cam("webcam_cavnic3", "Cavnic - Roata 3", "/LiveApp/streams/partia-de-schi-cavnic-roata-3.m3u8"); ?>

<div title="Simared - Baraj Firiza" class="cam">
    <iframe width=500 height=280 src="https://rtsp.me/embed/fYstFyAz/" allowfullscreen
            name="Simared - Baraj Firiza" scrolling="no" seamless="seamless" frameborder="0"></iframe>
</div>

</main>

<script src="js/hls.min.js"></script>
</body>
</html>
