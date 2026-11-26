<?php
header('Content-Type: application/rss+xml; charset=utf-8');

$domain = 'http://' . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'kokkos.or.kr');

$data_dir = __DIR__ . '/data';
$sermons = json_decode(@file_get_contents($data_dir . '/sermons.json'), true);
if (!$sermons) $sermons = array();

$announcements = json_decode(@file_get_contents($data_dir . '/announcements.json'), true);
if (!$announcements) $announcements = array();

// 날짜 기준 내림차순 정렬 헬퍼
function rss_date_format($date_str) {
  $time = strtotime($date_str);
  if (!$time) $time = time();
  return date(DATE_RSS, $time);
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
  <channel>
    <title>일동성서교회 | 설교 말씀 및 소식 RSS 피드</title>
    <link><?php echo $domain; ?></link>
    <description>경기도 포천시 일동면에 위치한 일동성서교회의 은혜로운 주일 설교 말씀과 교회 소식 피드입니다.</description>
    <language>ko-KR</language>
    <copyright>© <?php echo date('Y'); ?> 일동성서교회 Ildong Bible Church</copyright>
    <pubDate><?php echo date(DATE_RSS); ?></pubDate>
    <atom:link href="<?php echo $domain; ?>/rss.php" rel="self" type="application/rss+xml" />

    <!-- 최근 설교 피드 항목 -->
    <?php foreach (array_slice($sermons, 0, 15) as $s): ?>
      <?php
        $title = isset($s['title']) ? $s['title'] : '설교 말씀';
        $service = isset($s['service']) ? $s['service'] : '주일예배';
        $scripture = isset($s['scripture']) ? $s['scripture'] : '';
        $speaker = isset($s['speaker']) ? $s['speaker'] : '표길홍 목사';
        $summary = isset($s['summary']) ? $s['summary'] : (isset($s['content']) ? $s['content'] : '');
        $date = isset($s['date']) ? $s['date'] : date('Y-m-d');
        $audio = isset($s['audio']) ? $s['audio'] : '';

        $desc = '[' . $service . '] ' . $title;
        if ($scripture) $desc .= ' (' . $scripture . ')';
        if ($speaker) $desc .= ' - ' . $speaker;
        if ($summary) $desc .= "\n\n" . $summary;
      ?>
      <item>
        <title>[설교] <?php echo htmlspecialchars($title); ?> - <?php echo htmlspecialchars($speaker); ?></title>
        <link><?php echo $domain; ?>/sermons.php</link>
        <description><![CDATA[<?php echo nl2br(htmlspecialchars($desc)); ?>]]></description>
        <pubDate><?php echo rss_date_format($date); ?></pubDate>
        <guid isPermaLink="false">sermon-<?php echo isset($s['id']) ? $s['id'] : md5($title . $date); ?></guid>
        <?php if (!empty($audio)): ?>
          <?php $audio_full_url = (strpos($audio, 'http') === 0) ? $audio : ($domain . '/' . ltrim($audio, '/')); ?>
          <enclosure url="<?php echo htmlspecialchars($audio_full_url); ?>" type="audio/mpeg" />
        <?php endif; ?>
      </item>
    <?php endforeach; ?>

    <!-- 최근 교회 소식 피드 항목 -->
    <?php foreach (array_slice($announcements, 0, 10) as $ann): ?>
      <?php
        $ann_title = isset($ann['title']) ? $ann['title'] : '교회 소식';
        $ann_content = isset($ann['content']) ? $ann['content'] : '';
        $ann_date = isset($ann['date']) ? $ann['date'] : date('Y-m-d');
      ?>
      <item>
        <title>[공지] <?php echo htmlspecialchars($ann_title); ?></title>
        <link><?php echo $domain; ?>/index.php#notices</link>
        <description><![CDATA[<?php echo nl2br(htmlspecialchars($ann_content)); ?>]]></description>
        <pubDate><?php echo rss_date_format($ann_date); ?></pubDate>
        <guid isPermaLink="false">notice-<?php echo isset($ann['id']) ? $ann['id'] : md5($ann_title . $ann_date); ?></guid>
      </item>
    <?php endforeach; ?>

  </channel>
</rss>
