<?php
/*
 * robots.txt and sitemap.xml, built from URLROOT so they're right on any domain.
 * public/.htaccess maps /robots.txt -> seo/robots and /sitemap.xml -> seo/sitemap.
 */
class Seo extends Controller
{
    // Public pages listed in the sitemap: path => [change frequency, priority]
    private const PAGES = [
        '' => ['weekly', '1.0'],
        'about' => ['monthly', '0.8'],
    ];

    public function index()
    {
        throw new Exception('Not found');
    }

    public function robots()
    {
        header('Content-Type: text/plain; charset=utf-8');
        // Site may live in a sub-folder (e.g. /fabhub locally); robots paths are from the domain root
        $base = rtrim(parse_url(URLROOT, PHP_URL_PATH) ?? '', '/');
        echo "User-agent: *\n";
        echo "Disallow: $base/admin\n";
        echo "Disallow: $base/users\n";
        echo "\n";
        echo 'Sitemap: ' . URLROOT . "/sitemap.xml\n";
    }

    public function sitemap()
    {
        header('Content-Type: application/xml; charset=utf-8');
        $viewsDir = APPROOT . '/views/';
        $files = ['' => 'index.php', 'about' => 'about.php'];

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach (self::PAGES as $path => [$freq, $priority]) {
            $file = $viewsDir . ($files[$path] ?? '');
            $lastmod = is_file($file) ? date('Y-m-d', filemtime($file)) : date('Y-m-d');
            $loc = htmlspecialchars(URLROOT . '/' . $path, ENT_XML1);
            echo "  <url><loc>$loc</loc><lastmod>$lastmod</lastmod><changefreq>$freq</changefreq><priority>$priority</priority></url>\n";
        }
        // Blog listing and posts
        if ($posts = published_posts()) {
            echo '  <url><loc>' . htmlspecialchars(URLROOT . '/blog', ENT_XML1) . '</loc><changefreq>weekly</changefreq><priority>0.7</priority></url>' . "\n";
            foreach ($posts as $post) {
                $loc = htmlspecialchars(post_url($post), ENT_XML1);
                echo "  <url><loc>$loc</loc><lastmod>" . htmlspecialchars($post['date'], ENT_XML1) . "</lastmod><changefreq>monthly</changefreq><priority>0.6</priority></url>\n";
            }
        }
        // Case study pages
        foreach (content_items('portfolio') as $project) {
            $loc = htmlspecialchars(project_url($project), ENT_XML1);
            echo "  <url><loc>$loc</loc><changefreq>monthly</changefreq><priority>0.6</priority></url>\n";
        }
        echo '</urlset>' . "\n";
    }
}
