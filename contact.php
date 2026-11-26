<?php
$page_title = '오시는 길 | 일동성서교회';
$page_description = '일동성서교회 오시는 길 — 경기도 포천시 일동면 사리재길 9, 연락처 안내';

$data_dir = __DIR__ . '/data';
$data = json_decode(file_get_contents($data_dir . '/contact.json'), true);
if (!$data) $data = array();

include 'includes/header.php';
?>

<main id="main">
<!-- ===== Banner ===== -->
<section class="page-banner">
  <div class="eyebrow">CONTACT</div>
  <h1><?php echo isset($data['banner']['title']) ? $data['banner']['title'] : '오시는 길' ?></h1>
  <p class="subtitle"><?php echo isset($data['banner']['subtitle']) ? $data['banner']['subtitle'] : '일동성서교회에 오시는 방법을 안내합니다' ?></p>
</section>

<!-- ===== Map ===== -->
<div class="map-container">
  <iframe
    src="<?php echo htmlspecialchars(isset($data['map_url']) ? $data['map_url'] : '') ?>"
    title="일동성서교회 위치 지도"
    loading="lazy"
    allowfullscreen
    referrerpolicy="no-referrer-when-downgrade"></iframe>
</div>

<!-- ===== Contact Info + Form ===== -->
<section class="fade-in-up">
  <div class="wrap">
    <div class="contact-grid">
      <!-- Left: Info -->
      <div>
        <div class="section-eyebrow">Information</div>
        <h2 class="section-title" style="margin-bottom:32px;">연락처</h2>

        <div class="info-block">
          <div class="info-label">주소</div>
          <div class="info-value"><?php echo isset($data['info']['address']) ? $data['info']['address'] : '' ?></div>
        </div>
        <div class="info-block">
          <div class="info-label">전화</div>
          <div class="info-value"><a href="tel:<?php echo htmlspecialchars(isset($data['info']['phone']) ? $data['info']['phone'] : '') ?>"><?php echo isset($data['info']['phone']) ? $data['info']['phone'] : '' ?></a></div>
        </div>
        <div class="info-block">
          <div class="info-label">이메일</div>
          <div class="info-value"><a href="mailto:<?php echo htmlspecialchars(isset($data['info']['email']) ? $data['info']['email'] : '') ?>"><?php echo isset($data['info']['email']) ? $data['info']['email'] : '' ?></a></div>
        </div>
        <div class="info-block">
          <div class="info-label">예배 시간</div>
          <div class="info-value">
            <?php echo nl2br(isset($data['worship_summary']) ? $data['worship_summary'] : '') ?>
          </div>
        </div>
      </div>

      <!-- Right: Form -->
      <div>
        <h2 class="section-title" style="margin-bottom:32px;">문의하기</h2>
        <form action="mailto:<?php echo htmlspecialchars(isset($data['email_recipient']) ? $data['email_recipient'] : 'salang3528@gmail.com') ?>" method="POST" enctype="text/plain" class="contact-form">
          <label for="name">이름</label>
          <input type="text" id="name" name="name" required placeholder="이름을 입력하세요">

          <label for="email">이메일</label>
          <input type="email" id="email" name="email" required placeholder="이메일을 입력하세요">

          <label for="phone">연락처</label>
          <input type="tel" id="phone" name="phone" placeholder="연락처를 입력하세요">

          <label for="message">메시지</label>
          <textarea id="message" name="message" rows="5" required placeholder="문의 내용을 입력하세요"></textarea>

          <button type="submit" class="btn-submit">보내기</button>
        </form>
      </div>
    </div>
  </div>
</section>
</main>

<?php include 'includes/footer.php'; ?>
