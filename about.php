<?php
$page_title = '소개 | 일동성서교회';
$page_description = '일동성서교회를 소개합니다. 포천 일동면에서 말씀과 기도로 세워진 복음적 공동체.';

$data_dir = __DIR__ . '/data';
$data = json_decode(file_get_contents($data_dir . '/about.json'), true);
if (!$data) $data = array();

include 'includes/header.php';
?>

<main id="main">
<!-- ===== Banner ===== -->
<section class="page-banner">
  <div class="eyebrow">ABOUT US</div>
  <h1><?php echo isset($data['banner']['title']) ? $data['banner']['title'] : '일동성서교회를 소개합니다' ?></h1>
  <p class="subtitle"><?php echo isset($data['banner']['subtitle']) ? $data['banner']['subtitle'] : '포천 일동면에서 말씀과 기도로 세워진 복음적 공동체' ?></p>
</section>

<!-- ===== Vision ===== -->
<section class="fade-in-up">
  <div class="wrap">
    <div class="section-head">
      <div class="section-eyebrow">Vision &amp; Mission</div>
      <h2 class="section-title"><?php echo isset($data['vision']['title']) ? $data['vision']['title'] : '우리의 비전과 사명' ?></h2>
    </div>
    <p class="intro-lede">
      <?php echo nl2br(isset($data['vision']['intro']) ? $data['vision']['intro'] : '') ?>
    </p>
    <div style="background:var(--paper-card); padding:32px; border-radius:8px; border:1px solid var(--line); box-shadow:var(--shadow-sm); margin-top:24px;">
      <h3 style="font-family:'Maru Buri','Gowun Batang',serif; font-size:20px; color:var(--ember); margin-bottom:12px; font-weight:700;"><?php echo isset($data['vision']['extra_title']) ? $data['vision']['extra_title'] : '성서대학교회와 성목회' ?></h3>
      <p style="font-size:15.5px; color:var(--text-dark); line-height:1.9;">
        <?php echo nl2br(isset($data['vision']['extra_content']) ? $data['vision']['extra_content'] : '') ?>
      </p>
    </div>
  </div>
</section>

<!-- ===== Pillars ===== -->
<section class="fade-in-up" style="padding-top:0;">
  <div class="wrap">
    <div class="pillars">
      <?php if (isset($data['pillars']) && is_array($data['pillars'])): ?>
        <?php foreach ($data['pillars'] as $pillar): ?>
        <div class="pillar">
          <span class="num"><?php echo isset($pillar['num']) ? $pillar['num'] : '' ?></span>
          <h3><?php echo isset($pillar['title']) ? $pillar['title'] : '' ?></h3>
          <p><?php echo nl2br(isset($pillar['content']) ? $pillar['content'] : '') ?></p>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ===== History Timeline ===== -->
<section class="fade-in-up" style="background:var(--paper-dim);">
  <div class="wrap">
    <div class="section-head" style="text-align:center;">
      <div class="section-eyebrow">History</div>
      <h2 class="section-title">교회 연혁</h2>
    </div>
    <div class="timeline">
      <?php if (isset($data['history']) && is_array($data['history'])): ?>
        <?php foreach ($data['history'] as $item): ?>
        <div class="timeline-item">
          <h4><?php echo isset($item['title']) ? $item['title'] : '' ?></h4>
          <p><?php echo nl2br(isset($item['content']) ? $item['content'] : '') ?></p>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ===== Pastor ===== -->
<section class="fade-in-up">
  <div class="wrap">
    <div class="section-head" style="text-align:center;">
      <div class="section-eyebrow">Senior Pastor</div>
      <h2 class="section-title">담임목사 소개</h2>
    </div>
    <div class="pastor">
      <div class="pastor-photo">
        <img src="<?php echo htmlspecialchars(isset($data['pastor']['photo']) ? $data['pastor']['photo'] : 'images/pastor.jpg') ?>" alt="표길홍 목사님" loading="lazy">
      </div>
      <div>
        <div class="pastor-role"><?php echo isset($data['pastor']['role']) ? $data['pastor']['role'] : 'Senior Pastor / 담임목사' ?></div>
        <div class="pastor-name serif"><?php echo isset($data['pastor']['name']) ? $data['pastor']['name'] : '표길홍' ?></div>
        <div class="pastor-title"><?php echo isset($data['pastor']['title']) ? $data['pastor']['title'] : '담임목사 · 일동성서교회' ?></div>
        <p class="pastor-quote">
          <?php echo nl2br(isset($data['pastor']['quote']) ? $data['pastor']['quote'] : '') ?>
        </p>
        <p style="font-size:14.5px;color:var(--stone);margin-top:16px;max-width:480px;line-height:1.9;">
          <?php echo nl2br(isset($data['pastor']['bio']) ? $data['pastor']['bio'] : '') ?>
        </p>
      </div>
    </div>
  </div>
</section>

<!-- ===== Verse ===== -->
<section class="verse-panel">
  <blockquote>"<?php echo isset($data['verse']['text']) ? $data['verse']['text'] : '' ?>"</blockquote>
  <cite><?php echo isset($data['verse']['cite']) ? $data['verse']['cite'] : '' ?></cite>
</section>
</main>

<?php include 'includes/footer.php'; ?>
