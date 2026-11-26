<?php
header('Content-Type: text/xml; charset=utf-8');

$domain = 'http://' . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'kokkos.or.kr');

$data_dir = __DIR__ . '/data';
$sermons = json_decode(@file_get_contents($data_dir . '/sermons.json'), true);
$announcements = json_decode(@file_get_contents($data_dir . '/announcements.json'), true);
$gallery = json_decode(@file_get_contents($data_dir . '/gallery.json'), true);

$lastmod_sermon = (!empty($sermons) && isset($sermons[0]['date'])) ? $sermons[0]['date'] : date('Y-m-d');
$lastmod_ann = (!empty($announcements) && isset($announcements[0]['date'])) ? $announcements[0]['date'] : date('Y-m-d');
$lastmod_gallery = (!empty($gallery) && isset($gallery[0]['date'])) ? $gallery[0]['date'] : date('Y-m-d');

$today = date('Y-m-d');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">

  <!-- 메인 홈페이지 -->
  <url>
    <loc><?php echo $domain; ?>/</loc>
    <lastmod><?php echo $lastmod_sermon; ?></lastmod>
    <changefreq>daily</changefreq>
    <priority>1.0</priority>
  </url>

  <!-- 교회 소개 -->
  <url>
    <loc><?php echo $domain; ?>/about.php</loc>
    <lastmod><?php echo $today; ?></lastmod>
    <changefreq>monthly</changefreq>
    <priority>0.8</priority>
  </url>

  <!-- 예배 안내 -->
  <url>
    <loc><?php echo $domain; ?>/worship.php</loc>
    <lastmod><?php echo $today; ?></lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.8</priority>
  </url>

  <!-- 설교 말씀 -->
  <url>
    <loc><?php echo $domain; ?>/sermons.php</loc>
    <lastmod><?php echo $lastmod_sermon; ?></lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.9</priority>
  </url>

  <!-- 행사 갤러리 -->
  <url>
    <loc><?php echo $domain; ?>/gallery.php</loc>
    <lastmod><?php echo $lastmod_gallery; ?></lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.8</priority>
  </url>

  <!-- 오시는 길 -->
  <url>
    <loc><?php echo $domain; ?>/contact.php</loc>
    <lastmod><?php echo $today; ?></lastmod>
    <changefreq>monthly</changefreq>
    <priority>0.8</priority>
  </url>

  <!-- RSS 피드 주소 -->
  <url>
    <loc><?php echo $domain; ?>/rss.php</loc>
    <lastmod><?php echo $lastmod_sermon; ?></lastmod>
    <changefreq>daily</changefreq>
    <priority>0.6</priority>
  </url>

</urlset>
