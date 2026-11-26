<?php
$page_title = '말씀 | 일동성서교회';
$page_description = '일동성서교회의 주일 설교 말씀과 은혜로운 공동체의 기록을 나눕니다.';

$data_dir = __DIR__ . '/data';
$sermons = json_decode(file_get_contents($data_dir . '/sermons.json'), true);
if (!$sermons) $sermons = array();

$notices = json_decode(file_get_contents($data_dir . '/notices.json'), true);
if (!$notices) $notices = array();

$gallery = json_decode(file_get_contents($data_dir . '/gallery.json'), true);
if (!$gallery) $gallery = array();

include 'includes/header.php';
?>

<main id="main">
<!-- ===== Banner ===== -->
<section class="page-banner">
  <div class="eyebrow">SERMONS</div>
  <h1>말씀</h1>
  <p class="subtitle">하나님의 말씀으로 세워지는 믿음의 공동체</p>
</section>

<!-- ===== Featured Verse ===== -->
<section class="verse-panel" id="featuredVerseSection">
  <?php
    $fv_text = '모든 성경은 하나님의 감동으로 된 것으로 교훈과 책망과<br>바르게 함과 의로 교육하기에 유익하니';
    $fv_cite = '디모데후서 3:16';
    if (isset($notices['featured_verse']['text'])) {
      $fv_text = $notices['featured_verse']['text'];
      $fv_cite = $notices['featured_verse']['cite'];
    }
  ?>
  <blockquote id="featuredVerseText"><?php echo $fv_text ?></blockquote>
  <cite id="featuredVerseCite"><?php echo isset($fv_cite) ? $fv_cite : '' ?></cite>
</section>

<!-- ===== Recent Audio Sermons (MP3) ===== -->
<section class="fade-in-up">
  <div class="wrap">
    <div class="section-head" style="text-align:center;">
      <div class="section-eyebrow">Audio Sermons</div>
      <h2 class="section-title">설교 말씀 듣기</h2>
      <p class="section-desc" style="margin:16px auto 0;">일동성서교회의 은혜로운 설교 말씀을 언제 어디서든 들으실 수 있습니다.</p>
    </div>

    <div class="audio-sermon-grid" id="sermonsContainer">
      <?php if (empty($sermons)): ?>
        <div style="text-align:center; padding:40px 0; color:var(--stone); grid-column:1/-1;">등록된 설교 말씀이 없습니다.</div>
      <?php else: ?>
        <?php foreach ($sermons as $s): ?>
          <article class="audio-sermon-card">
            <div class="audio-sermon-meta">
              <span class="audio-service-badge"><?php echo isset($s['service']) ? $s['service'] : '주일예배' ?></span>
              <span class="audio-sermon-date">📅 <?php echo isset($s['date']) ? $s['date'] : '' ?></span>
              <span>👤 <?php echo isset($s['speaker']) ? $s['speaker'] : '표길홍 목사' ?></span>
            </div>
            <h3 class="audio-sermon-title"><?php echo isset($s['title']) ? $s['title'] : '' ?></h3>
            <?php if (!empty($s['scripture'])): ?>
              <div class="audio-sermon-scripture">📖 <?php echo $s['scripture'] ?></div>
            <?php endif; ?>
            <?php if (!empty($s['summary']) || !empty($s['content'])): ?>
              <p class="audio-sermon-desc"><?php echo nl2br(isset($s['summary']) ? $s['summary'] : (isset($s['content']) ? $s['content'] : '')) ?></p>
            <?php endif; ?>
            <?php if (!empty($s['audio'])): ?>
              <div class="audio-player-wrapper">
                <audio controls preload="none">
                  <source src="<?php echo htmlspecialchars($s['audio']) ?>">
                  브라우저가 오디오 재생을 지원하지 않습니다.
                </audio>
              </div>
            <?php else: ?>
              <div style="font-size:12.5px; color:#888; margin-top:8px;">(음성 파일 준비 중)</div>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ===== Weekly Scripture ===== -->
<section class="bg-dark fade-in-up">
  <div class="wrap">
    <div class="section-head" style="text-align:center;">
      <div class="section-eyebrow">This Week</div>
      <h2 class="section-title on-dark">이번 주 말씀</h2>
    </div>
    <div class="scripture-grid" id="weeklyScripturesContainer">
      <?php if (empty($notices['weekly_scriptures'])): ?>
        <p style="text-align:center; color:#fff; opacity:0.7;">이번 주 말씀이 등록되지 않았습니다.</p>
      <?php else: ?>
        <?php foreach ($notices['weekly_scriptures'] as $item): ?>
          <div class="scripture-card">
            <blockquote>"<?php echo isset($item['text']) ? $item['text'] : '' ?>"</blockquote>
            <cite><?php echo isset($item['cite']) ? $item['cite'] : '' ?></cite>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

</main>

<?php include 'includes/footer.php'; ?>
