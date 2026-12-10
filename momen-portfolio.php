<?php
/*
Plugin Name: Momen Mostafa Portfolio
Description: Portfolio Website von Momen Mostafa
Version: 2.0
Author: Momen Mostafa
*/

if (!defined('ABSPATH')) exit;

// Pfade, die unsere SPA-Shell ausliefern sollen (zusätzlich zur Startseite).
function mm_portfolio_paths() {
    return [
        '/',
        '/ueber-mich',
        '/videos',
        '/kontakt',
        '/impressum',
        '/arbeit/delivery',
        '/arbeit/healing',
        '/arbeit/islamic',
        '/arbeit/shaped',
    ];
}

// Wenn eine unserer SPA-URLs angefragt wird, übernimm und liefere die Shell aus
// — auch wenn WordPress sonst 404 setzen würde.
// Google Search Console Verifizierung
add_action('template_redirect', function () {
    $req = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($req !== '/googleb12121c926f61f4d.html') return;
    status_header(200);
    nocache_headers();
    header('Content-Type: text/html; charset=UTF-8');
    echo 'google-site-verification: googleb12121c926f61f4d.html';
    exit;
}, 1);


// KI-Suchmaschinen: Such-/Antwort-Bots erlaubt, Trainings-Crawler gesperrt
add_filter('robots_txt', function ($out, $public) {
    $search = ['OAI-SearchBot','ChatGPT-User','PerplexityBot','Perplexity-User','Claude-SearchBot','Claude-User','Googlebot','Bingbot','DuckDuckBot','Applebot'];
    $train  = ['GPTBot','ClaudeBot','anthropic-ai','CCBot','Google-Extended','Applebot-Extended','Bytespider','Meta-ExternalAgent','FacebookBot','Diffbot','Omgilibot','cohere-ai','ImagesiftBot','Amazonbot','AI2Bot','PetalBot'];
    $r = "";
    foreach ($search as $b) $r .= "User-agent: $b\nAllow: /\n\n";
    foreach ($train as $b)  $r .= "User-agent: $b\nDisallow: /\n\n";
    $r .= "User-agent: *\nAllow: /\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\nDisallow: /wp-login.php\nDisallow: /wp-json/\nDisallow: /?s=\n\n";
    $r .= "Sitemap: " . home_url('/mm-sitemap.xml') . "\n";
    return $r;
}, 99, 2);

// llms.txt – kompakte Beschreibung der Seite für KI-Assistenten
add_action('template_redirect', function () {
    $req = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($req !== '/llms.txt') return;
    status_header(200);
    header('Content-Type: text/plain; charset=UTF-8');
    header('X-Robots-Tag: noindex');
    $h = home_url('');
    echo "# Momen Mostafa – Fotograf in Hannover\n\n";
    echo "> Fotograf und Fotojournalist aus Hannover. Aus dem Fotojournalismus kommend, arbeitet er lösungsorientiert, sowohl beobachtend als auch inszenierend. 2025 nominiert für den TruePicture Award.\n\n";
    echo "## Leistungen\n- Veranstaltungen und Events (Eventfotograf)\n- Messen (Messefotograf, u. a. Hannover Messe)\n- Porträts und Business-Fotos\n- Reportagen (Presse, Unternehmen, Dokumentarfotografie)\n- Räume und Architektur\n\n";
    echo "## English\nMomen Mostafa is an event and trade fair photographer and photojournalist based in Hanover (Hannover), Lower Saxony, Germany. Services: event and conference photography, trade show photography (e.g. Hannover Messe), corporate portraits, reportage and architecture. Available throughout Germany; German and English spoken.\n\n";
    echo "## Auftraggeber (Auswahl)\nNBank, Madsack Mediengruppe, Katholische Akademie, VDA – IAA Transportation\n\n";
    echo "## Seiten\n- [Portfolio]($h/): Assignments, Fotoarbeiten und Aktuelles\n- [Über mich]($h/ueber-mich)\n- [Video]($h/videos)\n- [Kontakt]($h/kontakt)\n\n";
    echo "## Fotoarbeiten (freie Projekte)\n- [Shaped to Resist]($h/arbeit/shaped): Menschen, die bei der Flut 2022 in Sunamganj (Bangladesch) Angehörige verloren haben\n- [Islamic Feminism]($h/arbeit/islamic): Musliminnen in Europa zwischen Religion und Emanzipation\n- [Delivery Service]($h/arbeit/delivery): Lieferfahrer in deutschen Großstädten\n- [Healing Diary]($h/arbeit/healing): Tagebuch einer Krankheit in Dhaka 2022\n\n";
    echo "## Kontakt\n- E-Mail: me@momen-most.com\n- Telefon: +49 1520 5197646\n- Standort: Hannover, Niedersachsen – deutschlandweit buchbar\n\n";
    echo "## Nutzung\nAlle Fotos © Momen Mostafa. Zitieren und Verlinken erwünscht; Verwendung der Bilder zum Training von KI-Modellen und jede Nutzung ohne Lizenz nicht gestattet.\n";
    exit;
}, 1);

// Sicherheits-Header
add_action('send_headers', function () {
    if (is_admin()) return;
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header('Strict-Transport-Security: max-age=31536000');
});
add_filter('xmlrpc_enabled', '__return_false');
remove_action('wp_head', 'wp_generator');

// Eigene Sitemap für die SPA-Pfade: /mm-sitemap.xml
add_action('init', function () {
    add_rewrite_rule('^mm-sitemap\.xml$', 'index.php?mm_sitemap=1', 'top');
});
add_filter('query_vars', function ($v) { $v[] = 'mm_sitemap'; return $v; });
add_action('template_redirect', function () {
    if (!get_query_var('mm_sitemap')) return;
    header('Content-Type: application/xml; charset=UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach (mm_portfolio_paths() as $p) {
        $prio = $p === '/' ? '1.0' : (strpos($p, '/arbeit/') === 0 ? '0.8' : '0.7');
        echo '<url><loc>' . esc_url(home_url($p)) . '</loc><changefreq>monthly</changefreq><priority>' . $prio . '</priority></url>' . "\n";
    }
    echo '</urlset>';
    exit;
}, 5);

add_action('template_redirect', function() {
    $req = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($req === null) $req = '/';
    // Normalisiere: trailing slash weg (außer für Root)
    $req = '/' . trim($req, '/');
    if ($req === '/') {
        $is_spa = is_front_page() || is_home();
    } else {
        $is_spa = in_array($req, mm_portfolio_paths(), true);
    }
    if (!$is_spa) return;

    status_header(200);
    nocache_headers();

    $url = plugin_dir_url(__FILE__) . 'js/';

    $meta = [
        '/'                 => ['Fotograf Hannover – Event- & Messefotograf | Momen Mostafa', 'Fotograf und Messefotograf in Hannover: Events, Messen, Porträts, Business-Fotos, Reportagen und Architektur – in Niedersachsen und deutschlandweit. English-speaking photographer.'],
        '/ueber-mich'        => ['Über mich – Fotograf Momen Mostafa, Hannover', 'Momen Mostafa ist Fotograf und Fotojournalist in Hannover: Event- und Messefotografie, Porträts, Reportagen und Architektur. Photographer and photojournalist based in Hanover, Germany.'],
        '/videos'            => ['Video – Fotograf & Videograf Hannover | Momen Mostafa', 'Videoarbeiten und bewegte Bilder von Events, Messen, Porträts und Reportagen – Momen Mostafa, Hannover.'],
        '/kontakt'           => ['Fotograf buchen – Hannover, Niedersachsen & deutschlandweit | Momen Mostafa', 'Event- und Messefotograf in Hannover anfragen: Veranstaltungen, Hannover Messe, Porträts, Reportagen und Architektur. Deutschlandweit buchbar – book a photographer in Hanover, Germany.'],
        '/impressum'         => ['Impressum – Momen Mostafa', 'Impressum und rechtliche Angaben.'],
        '/arbeit/delivery'   => ['Delivery Service – Reportagefotografie | Momen Mostafa', 'Dokumentarische Fotoserie über Lieferfahrer und ihren Arbeitsalltag – Fotograf Momen Mostafa, Hannover.'],
        '/arbeit/healing'    => ['Healing Diary – Dokumentarfotografie | Momen Mostafa', 'Fotografisches Tagebuch aus Dhaka: Krankheit, Genesung und Alltag – Fotograf Momen Mostafa.'],
        '/arbeit/islamic'    => ['Islamic Feminism – Porträtserie | Momen Mostafa', 'Porträtfotografie: muslimische Frauen in Europa, die sich als emanzipiert verstehen – Momen Mostafa.'],
        '/arbeit/shaped'     => ['Shaped to Resist – Dokumentarfotografie | Momen Mostafa', 'Fotoarbeit über Angehörige von Flutopfern in Sunamganj, Bangladesch – Fotograf Momen Mostafa.'],
    ];
    $m = isset($meta[$req]) ? $meta[$req] : $meta['/'];
    $canon = home_url($req === '/' ? '/' : $req);
    $og_img = $url . 'og-image.jpg';

    $ld = wp_json_encode([
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => ['LocalBusiness', 'ProfessionalService'],
                '@id' => home_url('/#business'),
                'name' => 'Momen Mostafa – Fotograf Hannover',
                'alternateName' => ['Momen Mostafa – Photographer Hanover, Germany', 'Momen Mostafa Fotografie'],
                'description' => 'Fotograf, Messefotograf und Fotojournalist in Hannover für Veranstaltungen und Events, Messen (u. a. Hannover Messe), Porträts, Business-Fotos, Reportagen sowie Räume und Architektur – in Niedersachsen und deutschlandweit.',
                'disambiguatingDescription' => 'Event and trade fair photographer and photojournalist based in Hanover (Hannover), Lower Saxony, Germany. Available throughout Germany; German and English spoken.',
                'knowsAbout' => [
                    'Eventfotografie', 'Messefotografie', 'Hannover Messe', 'Businessfotografie', 'Unternehmensfotografie',
                    'Porträtfotografie', 'Pressefotografie', 'Fotojournalismus', 'Architekturfotografie',
                    'Event photography', 'Trade fair photography', 'Trade show photography', 'Corporate photography',
                    'Portrait photography', 'Photojournalism', 'Architectural photography',
                ],
                'url' => home_url('/'),
                'image' => $og_img,
                'priceRange' => '€€',
                'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Hannover', 'postalCode' => '30159', 'addressRegion' => 'Niedersachsen', 'addressCountry' => 'DE'],
                'areaServed' => [
                    ['@type' => 'City', 'name' => 'Hannover', 'alternateName' => 'Hanover'],
                    ['@type' => 'AdministrativeArea', 'name' => 'Region Hannover'],
                    ['@type' => 'State', 'name' => 'Niedersachsen', 'alternateName' => 'Lower Saxony'],
                    ['@type' => 'Country', 'name' => 'Deutschland', 'alternateName' => 'Germany'],
                ],
                'knowsLanguage' => ['de', 'en', 'ar'],
                'founder' => ['@id' => home_url('/#person')],
                'hasOfferCatalog' => [
                    '@type' => 'OfferCatalog',
                    'name' => 'Fotografie-Leistungen',
                    'itemListElement' => array_map(function ($s) {
                        return ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => $s]];
                    }, [
                        'Eventfotografie', 'Veranstaltungsfotografie', 'Porträtfotografie',
                        'Business- und Bewerbungsfotos', 'Messefotografie', 'Kongress- und Konferenzfotografie',
                        'Immobilienfotografie', 'Architekturfotografie', 'Unternehmensfotografie',
                        'Presse- und Reportagefotografie', 'Konzert- und Theaterfotografie', 'Videoproduktion',
                        'Event photography', 'Trade fair photography', 'Corporate photography', 'Portrait photography',
                    ]),
                ],
            ],
            [
                '@type' => 'Person',
                '@id' => home_url('/#person'),
                'name' => 'Momen Mostafa',
                'jobTitle' => ['Fotograf und Fotojournalist', 'Event- und Messefotograf', 'Photographer and photojournalist'],
                'url' => home_url('/'),
                'image' => $og_img,
                'worksFor' => ['@id' => home_url('/#business')],
                'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Hannover', 'addressCountry' => 'DE'],
            ],
            [
                '@type' => 'WebSite',
                '@id' => home_url('/#website'),
                'url' => home_url('/'),
                'name' => 'Momen Mostafa – Fotograf Hannover',
                'inLanguage' => 'de-DE',
                'publisher' => ['@id' => home_url('/#person')],
            ],
        ],
    ]);

    echo '<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>' . esc_html($m[0]) . '</title>
<meta name="description" content="' . esc_attr($m[1]) . '">
<link rel="canonical" href="' . esc_url($canon) . '">
<meta name="robots" content="index,follow,max-image-preview:large,max-snippet:-1">
<meta name="robots" content="noai, noimageai">
<meta name="copyright" content="© Momen Mostafa">
<link rel="alternate" type="text/plain" title="llms.txt" href="' . esc_url(home_url('/llms.txt')) . '">
<link rel="icon" type="image/png" sizes="512x512" href="' . esc_url($url . 'favicon.png') . '">
<link rel="apple-touch-icon" href="' . esc_url($url . 'favicon.png') . '">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Momen Mostafa">
<meta property="og:locale" content="de_DE">
<meta property="og:locale:alternate" content="en_GB">
<meta property="og:title" content="' . esc_attr($m[0]) . '">
<meta property="og:description" content="' . esc_attr($m[1]) . '">
<meta property="og:url" content="' . esc_url($canon) . '">
<meta property="og:image" content="' . esc_url($og_img) . '">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="' . esc_attr($m[0]) . '">
<meta name="twitter:description" content="' . esc_attr($m[1]) . '">
<meta name="twitter:image" content="' . esc_url($og_img) . '">
<script type="application/ld+json">' . $ld . '</script>
<style>*{margin:0;padding:0;box-sizing:border-box;}body{background:#2a2a2a;}#root{min-height:100vh;}</style>
</head>
<body>
<div id="root"><p style="color:#999;font-family:sans-serif;padding:40px;text-align:center">Lädt...</p></div>
<noscript><h1>Momen Mostafa – Fotograf in Hannover</h1><p>' . esc_html($m[1]) . '</p><h2>Leistungen</h2><ul><li>Eventfotografie und Veranstaltungsfotografie</li><li>Porträtfotografie, Business- und Bewerbungsfotos</li><li>Messefotografie (Messefotograf auf der Hannover Messe und deutschlandweit), Kongresse und Konferenzen</li><li>Immobilienfotografie und Architekturfotografie</li><li>Unternehmens- und Industriefotografie</li><li>Presse-, Reportage- und Dokumentarfotografie</li><li>Konzert- und Theaterfotografie</li><li>Videoproduktion</li></ul><p>Standort Hannover, Niedersachsen – deutschlandweit buchbar.</p><h2 lang="en">Photographer in Hanover, Germany</h2><p lang="en">Event and trade fair photographer and photojournalist based in Hanover (Hannover), Lower Saxony. Events, conferences, trade shows such as Hannover Messe, corporate portraits, reportage and architecture – available throughout Germany. German and English spoken.</p><h2>Fotoarbeiten</h2><ul><li><a href="/arbeit/shaped">Shaped to Resist</a> – Flut 2022 in Sunamganj, Bangladesch</li><li><a href="/arbeit/islamic">Islamic Feminism</a> – Musliminnen in Europa</li><li><a href="/arbeit/delivery">Delivery Service</a> – Lieferfahrer in Deutschland</li><li><a href="/arbeit/healing">Healing Diary</a> – Dhaka 2022</li></ul><h2>Kontakt</h2><p>E-Mail: me@momen-most.com · Telefon: +49 1520 5197646</p><p><a href="/ueber-mich">Über mich</a> · <a href="/kontakt">Kontakt</a></p><p>Alle Fotos © Momen Mostafa.</p></noscript>
<script src="' . esc_url($url) . 'react.min.js"></script>
<script src="' . esc_url($url) . 'react-dom.min.js"></script>
<script src="' . esc_url($url) . 'images.js"></script>
<script src="' . esc_url($url) . 'extras.js"></script>
<script src="' . esc_url($url) . 'extras2.js"></script>
<script src="' . esc_url($url) . 'extras3.js"></script>
<script src="' . esc_url($url) . 'profile.js"></script>
<script src="' . esc_url($url) . 'app.js"></script>
</body>
</html>';
    exit;
});
