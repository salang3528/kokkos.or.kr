<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$page_title = '일동성서교회 | 하늘에 속한 모든 신령한 복을 구하라';
$page_description = '일동성서교회 — 경기도 포천시 일동면에 위치한 복음적 독립교회. 개혁주의 신학을 따라 말씀 앞에 서고 삶으로 증인 되기를 힘씁니다.';

$data_dir = __DIR__ . '/data';
$index_data = json_decode(file_get_contents($data_dir . '/index.json'), true);
if (!$index_data) $index_data = array();

$announcements = json_decode(file_get_contents($data_dir . '/announcements.json'), true);
if (!$announcements) $announcements = array();

$notices = json_decode(file_get_contents($data_dir . '/notices.json'), true);
if (!$notices) $notices = array();

include 'includes/header.php';
?>

<main id="main">
<!-- ===== Hero ===== -->
<section class="hero" id="top">
  <div class="hero-glow"></div>
  <div class="hero-content">
    <div class="eyebrow"><?php echo htmlspecialchars(isset($index_data['hero']['eyebrow']) ? $index_data['hero']['eyebrow'] : '경기도 포천 일동면 · 복음적 독립교회') ?></div>
    <h1><?php echo isset($index_data['hero']['title']) ? $index_data['hero']['title'] : '신령한<br>복을 <em>구하라</em>' ?></h1>
    <div class="hero-verse-ref"><?php echo htmlspecialchars(isset($index_data['hero']['verse_ref']) ? $index_data['hero']['verse_ref'] : '에베소서 1:3') ?></div>
    <p class="hero-sub"><?php echo htmlspecialchars(isset($index_data['hero']['sub']) ? $index_data['hero']['sub'] : '은혜로 값없이 주시는 구원을 믿음으로 받아, 개혁주의신학을 따라 말씀 앞에 서고 삶으로 증인 되기를 힘쓰는 공동체입니다.') ?></p>
    <a href="<?php echo htmlspecialchars(isset($index_data['hero']['cta_link']) ? $index_data['hero']['cta_link'] : 'worship.php') ?>" class="hero-cta">예배 안내 보기 →</a>
  </div>
</section>

<!-- ===== 2026년 정갈하고 고급스러운 표어 배너 ===== -->
<section id="motto" class="fade-in-up motto-clean-section">
  <div class="wrap">
    <?php
      $motto_year = isset($index_data['motto']['year']) ? $index_data['motto']['year'] : '2026';
      $motto_title = isset($index_data['motto']['title']) ? $index_data['motto']['title'] : '말씀에 머물고 삶으로 증언하는 교회';
      $motto_verse = isset($index_data['motto']['verse']) ? $index_data['motto']['verse'] : '그러므로 예수께서 자기를 믿은 유대인들에게 이르시되 너희가 내 말에 거하면 참으로 내 제자가 되고 진리를 알지니 진리가 너희를 자유롭게 하리라';
      $motto_cite = isset($index_data['motto']['cite']) ? $index_data['motto']['cite'] : '요한복음 8:31~32';
      $motto_img = isset($index_data['motto']['image']) ? $index_data['motto']['image'] : 'images/motto_2026.png';
    ?>
    <div class="motto-clean-banner">
      <!-- 상단 표어 제목 바 -->
      <div class="motto-clean-header">
        <span class="motto-clean-badge"><?php echo htmlspecialchars($motto_year); ?>년 일동성서교회 표어</span>
        <h2 class="motto-clean-title"><?php echo htmlspecialchars($motto_title); ?></h2>
      </div>

      <!-- 정갈한 2컬럼 레이아웃 -->
      <div class="motto-clean-grid">
        <!-- 왼쪽: 세로 포스터 원본 비율 전체가 자연스럽게 보이는 액자 프레임 -->
        <div class="motto-poster-frame" onclick="openMottoModal('<?php echo htmlspecialchars($motto_img); ?>')">
          <img src="<?php echo htmlspecialchars($motto_img); ?>" alt="<?php echo htmlspecialchars($motto_year); ?>년 표어 포스터" loading="lazy">
        </div>

        <!-- 오른쪽: 깔끔한 말씀 성구 박스 -->
        <div class="motto-scripture-clean-card">
          <div class="scripture-top-row">
            <span class="scripture-tag">📜 표어 성구</span>
            <span class="scripture-cite"><?php echo htmlspecialchars($motto_cite); ?></span>
          </div>
          <blockquote class="scripture-clean-text">
            "<?php echo htmlspecialchars($motto_verse); ?>"
          </blockquote>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ===== About Preview ===== -->
<section id="about" class="fade-in-up">
  <div class="wrap">
    <div class="section-head">
      <div class="section-eyebrow">About</div>
      <h2 class="section-title"><?php echo htmlspecialchars(isset($index_data['about_preview']['title']) ? $index_data['about_preview']['title'] : '한마음을 가진 가족입니다') ?></h2>
    </div>
    <p class="intro-lede">
      <?php echo nl2br(htmlspecialchars(isset($index_data['about_preview']['intro']) ? $index_data['about_preview']['intro'] : '매주 드리는 예배와 다양한 공동체 활동을 통해 서로를 격려하고 힘이 되어 주는 교회, 말씀을 배우고 함께 기도하며 예수성숙해가는 믿음의 동역자들이 모여 있습니다.')) ?>
    </p>
    <div class="pillars">
      <div class="pillar">
        <span class="num">Ⅰ</span>
        <h3>함께하는 기쁨</h3>
        <p>매주 드리는 예배와 다양한 공동체 활동을 통해 서로를 격려하며 한 가족을 이룹니다.</p>
      </div>
      <div class="pillar">
        <span class="num">Ⅱ</span>
        <h3>믿음 안에서 성장</h3>
        <p>말씀을 배우고 함께 기도하며, 믿음의 여정을 함께 걸어갈 동역자들과 예수 그리스도의 사랑 안에서 성숙해갑니다.</p>
      </div>
      <div class="pillar">
        <span class="num">Ⅲ</span>
        <h3>사랑을 나누는 공동체</h3>
        <p>우리의 마음은 지역 사회를 향한 섬김으로 이어집니다. 함께 하나님의 사랑과 행복을 경험합니다.</p>
      </div>
    </div>
  </div>
</section>

<!-- ===== Worship Preview ===== -->
<section class="worship" id="worship">
  <div class="wrap">
    <div class="section-head">
      <div class="section-eyebrow">Worship</div>
      <h2 class="section-title on-dark">예배의 주체는 내가 아니다,<br>나의 삶을 예배처럼</h2>
      <p class="section-desc">말씀을 배우고, 기도하며, 전도하고, 섬기다.</p>
    </div>
    <div class="schedule">
      <div class="schedule-item dawn">
        <span class="time">오전 5:00</span>
        <span class="label">새벽기도회</span>
        <span class="tags">매일 · 말씀과 기도로 여는 하루</span>
      </div>
      <div class="schedule-item">
        <span class="time">오전 9:30</span>
        <span class="label">주일학교</span>
        <span class="tags">주일 · 어린이/청소년</span>
      </div>
      <div class="schedule-item">
        <span class="time">오전 11:00</span>
        <span class="label">주일 오전예배</span>
        <span class="tags">주일 · 말씀배움</span>
      </div>
      <div class="schedule-item">
        <span class="time">오후 2:00</span>
        <span class="label">주일 오후예배</span>
        <span class="tags">주일 · 기도회 · 전도 · 섬김</span>
      </div>
      <div class="schedule-item">
        <span class="time">오후 7:30</span>
        <span class="label">수요 기도회</span>
        <span class="tags">수요일</span>
      </div>
      <div class="schedule-item">
        <span class="time">오후 8:30</span>
        <span class="label">금요 철야예배</span>
        <span class="tags">금요일</span>
      </div>
    </div>
  </div>
</section>

<!-- ===== Church Announcements / Notices ===== -->
<section id="notices" class="fade-in-up">
  <div class="wrap">
    <div class="section-head">
      <div class="section-eyebrow">Announcements</div>
      <h2 class="section-title">교회 소식 및 공지사항</h2>
    </div>
    <div class="notice-grid" id="homeNoticeContainer">
      <?php if (empty($announcements)): ?>
        <div style="text-align:center; padding:30px 0; color:var(--stone);">등록된 공지사항이 없습니다.</div>
      <?php else: ?>
        <?php foreach ($announcements as $n): ?>
          <article class="notice-card">
            <div class="notice-card-date">📢 <?php echo isset($n['date']) ? $n['date'] : '' ?></div>
            <h3 class="notice-card-title"><?php echo isset($n['title']) ? $n['title'] : '' ?></h3>
            <p class="notice-card-content"><?php echo nl2br(isset($n['content']) ? $n['content'] : '') ?></p>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ===== Verse (Monthly / Seasonal) ===== -->
<section class="verse-panel fade-in-up" id="verse">
  <?php
    $fv_text = '가난한 자를 불쌍히 여기는 것은 여호와께 꾸어 드리는 것이니<br>그의 선행을 그에게 갚아 주시리라';
    $fv_cite = '잠언 19장 17절';
    if (isset($notices['featured_verse']['text'])) {
      $fv_text = $notices['featured_verse']['text'];
      $fv_cite = $notices['featured_verse']['cite'];
    }
  ?>
  <blockquote id="homeVerseText"><?php echo $fv_text ?></blockquote>
  <cite id="homeVerseCite"><?php echo isset($fv_cite) ? $fv_cite : '' ?></cite>
</section>

<!-- ===== Pastor ===== -->
<section id="pastor" class="fade-in-up">
  <div class="wrap">
    <div class="pastor">
      <div class="pastor-photo">
        <img src="<?php echo htmlspecialchars(isset($index_data['pastor']['photo']) ? $index_data['pastor']['photo'] : 'images/pastor.jpg') ?>" alt="<?php echo htmlspecialchars(isset($index_data['pastor']['name']) ? $index_data['pastor']['name'] : '표길홍 목사') ?>" loading="lazy">
      </div>
      <div>
        <div class="pastor-role"><?php echo isset($index_data['pastor']['role']) ? $index_data['pastor']['role'] : 'Senior Pastor' ?></div>
        <div class="pastor-name serif"><?php echo isset($index_data['pastor']['name']) ? $index_data['pastor']['name'] : '표길홍' ?></div>
        <div class="pastor-title"><?php echo isset($index_data['pastor']['title']) ? $index_data['pastor']['title'] : '담임목사 · 일동성서교회' ?></div>
        <p class="pastor-quote">
          <?php echo nl2br(isset($index_data['pastor']['quote']) ? $index_data['pastor']['quote'] : '늘 승리하시고 기쁨과 감사가 넘치는 복된 한 해 되시기를 바랍니다.') ?>
        </p>
      </div>
    </div>
  </div>
</section>
</main>

<!-- 이미지 크게 보기 모달 -->
<div id="mottoModal" class="gallery-lightbox" onclick="closeMottoModal()">
  <div class="gallery-lightbox-content" onclick="event.stopPropagation()">
    <button class="gallery-lightbox-close" onclick="closeMottoModal()" title="닫기">&times;</button>
    <img id="mottoModalImg" class="gallery-lightbox-img" src="" alt="2026 표어 포스터">
  </div>
</div>

<style>
/* ================================================================
   2026 표어 정갈한 디자인 (Refined Motto Banner) 스타일
================================================================ */
.motto-clean-section {
  padding: 40px 0 20px;
}

.motto-clean-banner {
  background: linear-gradient(135deg, #C97A3D 0%, #A35C24 100%);
  border-radius: 20px;
  padding: 36px 40px;
  color: #FFFFFF;
  box-shadow: 0 12px 36px rgba(201, 122, 61, 0.22);
}

.motto-clean-header {
  text-align: center;
  margin-bottom: 28px;
}

.motto-clean-badge {
  display: inline-block;
  background: rgba(255, 255, 255, 0.2);
  color: #FFFFFF;
  font-size: 13px;
  font-weight: 700;
  padding: 5px 16px;
  border-radius: 20px;
  letter-spacing: 0.05em;
  backdrop-filter: blur(4px);
  margin-bottom: 10px;
  border: 1px solid rgba(255, 255, 255, 0.3);
}

.motto-clean-title {
  font-family: 'S-CoreDream', 'Pretendard', sans-serif;
  font-size: 32px;
  font-weight: 800;
  color: #FFFFFF;
  line-height: 1.3;
  letter-spacing: -0.02em;
}

.motto-clean-grid {
  display: grid;
  grid-template-columns: 240px 1fr;
  gap: 32px;
  align-items: center;
}

/* 포스터 프레임 (자름 없이 원본 비율 전체 디스플레이) */
.motto-poster-frame {
  cursor: pointer;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 8px 20px rgba(0,0,0,0.25);
  border: 2px solid rgba(255,255,255,0.4);
  background: #000;
  transition: transform 0.3s ease, box-shadow 0.3s ease;
  max-height: 360px;
  display: flex;
  align-items: center;
  justify-content: center;
}
.motto-poster-frame:hover {
  transform: scale(1.02);
  box-shadow: 0 12px 28px rgba(0,0,0,0.35);
  border-color: #FFFFFF;
}
.motto-poster-frame img {
  width: 100%;
  height: 100%;
  max-height: 360px;
  object-fit: contain;
  display: block;
}

/* 오른쪽 깔끔한 말씀 카드 */
.motto-scripture-clean-card {
  background: #FFFFFF;
  color: var(--text-dark);
  border-radius: 14px;
  padding: 32px 36px;
  box-shadow: 0 6px 20px rgba(0,0,0,0.06);
}

.scripture-top-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}

.scripture-tag {
  background: var(--ember);
  color: #FFFFFF;
  font-size: 12px;
  font-weight: 700;
  padding: 4px 12px;
  border-radius: 4px;
}

.scripture-cite {
  font-size: 14.5px;
  font-weight: 700;
  color: var(--ember-dark);
}

.scripture-clean-text {
  font-family: 'Maru Buri', 'Noto Serif KR', serif;
  font-size: 18px;
  line-height: 1.85;
  color: #26221D;
  font-weight: 500;
  margin: 0;
}

@media (max-width: 820px) {
  .motto-clean-banner {
    padding: 24px 20px;
  }
  .motto-clean-title {
    font-size: 24px;
  }
  .motto-clean-grid {
    grid-template-columns: 1fr;
    gap: 20px;
  }
  .motto-poster-frame {
    max-width: 220px;
    margin: 0 auto;
  }
  .motto-scripture-clean-card {
    padding: 22px 24px;
  }
  .scripture-clean-text {
    font-size: 16px;
  }
}
</style>

<script>
function openMottoModal(imgSrc) {
  document.getElementById('mottoModalImg').src = imgSrc;
  document.getElementById('mottoModal').classList.add('active');
  document.body.style.overflow = 'hidden';
}
function closeMottoModal() {
  document.getElementById('mottoModal').classList.remove('active');
  document.body.style.overflow = '';
}
</script>

<?php include 'includes/footer.php'; ?>
