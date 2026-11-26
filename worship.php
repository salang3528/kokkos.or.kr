<?php
$page_title = '예배안내 | 일동성서교회';
$page_description = '일동성서교회 예배 시간 안내 — 새벽기도, 주일예배, 수요·금요기도회';

$data_dir = __DIR__ . '/data';
$data = json_decode(file_get_contents($data_dir . '/worship.json'), true);
if (!$data) $data = array();

include 'includes/header.php';
?>

<main id="main">
<!-- ===== Banner ===== -->
<section class="page-banner">
  <div class="eyebrow">WORSHIP</div>
  <h1><?php echo isset($data['banner']['title']) ? $data['banner']['title'] : '예배 안내' ?></h1>
  <p class="subtitle"><?php echo isset($data['banner']['subtitle']) ? $data['banner']['subtitle'] : '말씀을 배우고, 기도하며, 전도하고, 섬기는 일동성서교회의 한 주간' ?></p>
</section>

<!-- ===== Schedule ===== -->
<section class="worship">
  <div class="wrap">
    <div class="section-head">
      <div class="section-eyebrow">Schedule</div>
      <h2 class="section-title on-dark"><?php echo isset($data['schedule']['title']) ? $data['schedule']['title'] : '예배 시간' ?></h2>
      <p class="section-desc"><?php echo isset($data['schedule']['desc']) ? $data['schedule']['desc'] : '일동성서교회는 매일 새벽기도로 하루를 열고, 주일예배와 기도회를 통해 하나님께 나아갑니다.' ?></p>
    </div>
    <div class="schedule">
      <?php if (isset($data['schedule']['items']) && is_array($data['schedule']['items'])): ?>
        <?php foreach ($data['schedule']['items'] as $item): ?>
        <div class="schedule-item <?php echo (isset($item['label']) && strpos($item['label'], '새벽') !== false) ? 'dawn' : '' ?>">
          <span class="time"><?php echo isset($item['time']) ? $item['time'] : '' ?></span>
          <span class="label"><?php echo isset($item['label']) ? $item['label'] : '' ?></span>
          <span class="tags"><?php echo isset($item['tags']) ? $item['tags'] : '' ?></span>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ===== Details ===== -->
<section class="fade-in-up">
  <div class="wrap">
    <div class="section-head" style="text-align:center;">
      <div class="section-eyebrow">Details</div>
      <h2 class="section-title">예배 안내 상세</h2>
    </div>
    <div class="detail-cards">
      <?php if (isset($data['details']) && is_array($data['details'])): ?>
        <?php foreach ($data['details'] as $detail): ?>
        <div class="detail-card">
          <h3><?php echo isset($detail['title']) ? $detail['title'] : '' ?></h3>
          <p><?php echo nl2br(isset($detail['content']) ? $detail['content'] : '') ?></p>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ===== Ministry ===== -->
<section class="fade-in-up" style="background:var(--paper-dim);">
  <div class="wrap">
    <div class="section-head" style="text-align:center;">
      <div class="section-eyebrow">Ministry</div>
      <h2 class="section-title"><?php echo isset($data['ministry']['title']) ? $data['ministry']['title'] : '교육 및 사역' ?></h2>
    </div>
    <p style="text-align:center;font-size:15px;color:var(--stone);max-width:520px;margin:0 auto;line-height:1.9;">
      <?php echo nl2br(isset($data['ministry']['content']) ? $data['ministry']['content'] : '') ?>
    </p>
    <?php if (!empty($data['ministry']['contact'])): ?>
    <p style="text-align:center;margin-top:20px;font-size:17px;font-weight:500;color:var(--ember);">
      <a href="tel:<?php echo htmlspecialchars($data['ministry']['contact']) ?>">☎ <?php echo isset($data['ministry']['contact']) ? $data['ministry']['contact'] : '' ?></a>
    </p>
    <?php endif; ?>
  </div>
</section>

<!-- ===== Verse ===== -->
<section class="verse-panel">
  <blockquote>"<?php echo isset($data['verse']['text']) ? $data['verse']['text'] : '' ?>"</blockquote>
  <cite><?php echo isset($data['verse']['cite']) ? $data['verse']['cite'] : '' ?></cite>
</section>
</main>

<?php include 'includes/footer.php'; ?>
