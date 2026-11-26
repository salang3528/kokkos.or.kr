<?php
$page_title = '갤러리 | 일동성서교회';
$page_description = '일동성서교회의 함께한 소중한 순간들을 기록합니다.';

$data_dir = __DIR__ . '/data';
$gallery = json_decode(file_get_contents($data_dir . '/gallery.json'), true);
if (!$gallery) $gallery = array();

// 날짜 내림차순 정렬 (최신순 YYYY-MM-DD)
usort($gallery, function($a, $b) {
  $dateA = isset($a['date']) ? $a['date'] : '';
  $dateB = isset($b['date']) ? $b['date'] : '';
  return strcmp($dateB, $dateA);
});

// 고유한 년-월 리스트 (빠른 이동 메뉴)
$month_groups = array();
foreach ($gallery as $photo) {
  $date = isset($photo['date']) ? $photo['date'] : '';
  if (strlen($date) >= 7) {
    $ym = substr($date, 0, 7);
    if (!in_array($ym, $month_groups)) {
      $month_groups[] = $ym;
    }
  }
}

// 날짜별 그룹핑 (YYYY-MM-DD 단위)
$grouped_gallery = array();
foreach ($gallery as $photo) {
  $date = isset($photo['date']) ? $photo['date'] : '기타';
  if (!isset($grouped_gallery[$date])) {
    $grouped_gallery[$date] = array();
  }
  $grouped_gallery[$date][] = $photo;
}

// 요일 구하기 헬퍼 함수
function get_korean_weekday($date_str) {
  $week = array('일', '월', '화', '수', '목', '금', '토');
  $time = strtotime($date_str);
  if (!$time) return '';
  return '(' . $week[date('w', $time)] . ')';
}

include 'includes/header.php';
?>

<main id="main">
<!-- ===== Banner ===== -->
<section class="page-banner">
  <div class="eyebrow">GALLERY</div>
  <h1>교회 행사 갤러리</h1>
  <p class="subtitle">함께한 소중한 순간들을 날짜별로 기록합니다.</p>
</section>

<!-- ===== Gallery Section ===== -->
<section class="fade-in-up visible">
  <div class="wrap">
    <div class="section-head" style="text-align:center; margin-bottom:20px;">
      <div class="section-eyebrow">Gallery</div>
      <h2 class="section-title">은혜로운 순간들</h2>
      <p class="section-desc" style="margin:12px auto 0;">스마트폰 갤러리처럼 년·월·일별로 정돈된 교회 활동 기록입니다.</p>
    </div>

    <!-- 스티키 고정 상단 바로가기 바 (스크롤을 내려도 항상 상단에 고정됨) -->
    <?php if (!empty($month_groups)): ?>
    <div class="gallery-quick-nav" id="stickyGalleryNav">
      <span class="nav-label">📅 월별 선택: </span>
      <div class="nav-links">
        <a href="#main" class="nav-chip" onclick="scrollToMonth('main'); return false;">🔝 최상단</a>
        <a href="#galleryContainer" class="nav-chip active" onclick="highlightChip(this); scrollToMonth('galleryContainer'); return false;">전체 보기</a>
        <?php foreach ($month_groups as $ym):
          $y = substr($ym, 0, 4);
          $m = (int)substr($ym, 5, 2);
        ?>
          <a href="#month-<?php echo $ym; ?>" class="nav-chip month-chip" data-month="month-<?php echo $ym; ?>" onclick="highlightChip(this); scrollToMonth('month-<?php echo $ym; ?>'); return false;"><?php echo $y; ?>년 <?php echo $m; ?>월</a>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- 스마트폰 갤러리 컨테이너 -->
    <div class="smartphone-gallery-container" id="galleryContainer">
      <?php if (empty($gallery)): ?>
        <div class="gallery-placeholder" style="grid-column:1/-1; padding:60px; text-align:center;">
          📸 등록된 행사 사진이 없습니다. 관리자 페이지에서 사진을 올려보세요!
        </div>
      <?php else: ?>
        <?php
        $current_month = '';
        $flat_photo_index = 0;
        
        foreach ($grouped_gallery as $date_str => $photos):
          $ym = strlen($date_str) >= 7 ? substr($date_str, 0, 7) : '';
          $year = strlen($date_str) >= 4 ? substr($date_str, 0, 4) : '';
          $month = strlen($date_str) >= 7 ? (int)substr($date_str, 5, 2) : '';
          $day = strlen($date_str) >= 10 ? (int)substr($date_str, 8, 2) : '';
          $weekday = get_korean_weekday($date_str);

          // 월 헤더 출력
          if ($ym !== $current_month):
            $current_month = $ym;
        ?>
            <div id="month-<?php echo $ym; ?>" class="gallery-month-header">
              <h3><?php echo $year; ?>년 <?php echo $month; ?>월</h3>
              <span class="month-count"><?php 
                $m_count = 0;
                foreach($gallery as $p) { if (substr($p['date'], 0, 7) === $ym) $m_count++; }
                echo $m_count . '장의 사진';
              ?></span>
            </div>
        <?php endif; ?>

          <!-- 일자 헤더 -->
          <div class="gallery-day-header">
            <span class="day-icon">🗓️</span>
            <span class="day-date"><?php echo $month; ?>월 <?php echo $day; ?>일 <?php echo $weekday; ?></span>
            <?php if (!empty($photos[0]['group'])): ?>
              <span class="day-group-badge"><?php echo $photos[0]['group']; ?></span>
            <?php endif; ?>
          </div>

          <!-- 해당 일자의 사진 그리드 -->
          <div class="gallery-day-grid">
            <?php foreach ($photos as $photo): ?>
              <div class="smartphone-photo-card" onclick="openLightbox(<?php echo $flat_photo_index; ?>)">
                <div class="photo-img-wrap">
                  <img src="images/gallery/<?php echo htmlspecialchars($photo['file']); ?>" alt="<?php echo htmlspecialchars(isset($photo['title']) ? strip_tags($photo['title']) : '사진'); ?>" loading="lazy">
                  <div class="photo-overlay">
                    <span class="zoom-icon">🔍 크게 보기</span>
                  </div>
                </div>
                <div class="photo-info">
                  <div class="photo-title"><?php echo isset($photo['title']) && $photo['title'] !== '' ? $photo['title'] : '행사 사진'; ?></div>
                  <div class="photo-sub">
                    <span class="photo-tag"><?php echo isset($photo['group']) ? $photo['group'] : '일반'; ?></span>
                    <span class="photo-date"><?php echo isset($photo['date']) ? $photo['date'] : ''; ?></span>
                  </div>
                </div>
              </div>
              <?php $flat_photo_index++; ?>
            <?php endforeach; ?>
          </div>

        <?php endforeach; ?>
      <?php endif; ?>
    </div>

  </div>
</section>
</main>

<!-- 스마트폰 라이트박스 모달 -->
<div id="galleryLightbox" class="gallery-lightbox" onclick="closeLightbox()">
  <div class="gallery-lightbox-content" onclick="event.stopPropagation()">
    <button class="gallery-lightbox-close" onclick="closeLightbox()" title="닫기">&times;</button>
    
    <div class="gallery-lightbox-stage">
      <button class="lightbox-nav-btn prev-btn" onclick="changePhoto(-1)" title="이전 사진">&#10094;</button>
      <img id="lightboxImg" class="gallery-lightbox-img" src="" alt="확대 이미지">
      <button class="lightbox-nav-btn next-btn" onclick="changePhoto(1)" title="다음 사진">&#10095;</button>
    </div>

    <div class="gallery-lightbox-info">
      <div class="lightbox-meta">
        <span id="lightboxGroup" class="lightbox-group-tag"></span>
        <span id="lightboxDate" class="lightbox-date-str"></span>
        <span id="lightboxCounter" class="lightbox-counter"></span>
      </div>
      <h3 id="lightboxTitle" class="gallery-lightbox-title"></h3>
      <div class="lightbox-actions">
        <a id="lightboxDownloadBtn" href="" download class="lightbox-download-link">📥 원본 이미지 다운로드</a>
      </div>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>

<style>
/* 스티키 월별 바로가기 바 (상단 고정) */
.gallery-quick-nav {
  position: sticky;
  top: 70px;
  z-index: 95;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  margin: 20px 0 30px;
  padding: 12px 24px;
  background: rgba(250, 247, 242, 0.94);
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
  border-radius: 40px;
  border: 1px solid rgba(201, 122, 61, 0.2);
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
  flex-wrap: wrap;
  transition: all 0.3s ease;
}

.gallery-quick-nav .nav-label {
  font-size: 13.5px;
  font-weight: 700;
  color: var(--stone);
  margin-right: 4px;
}
.gallery-quick-nav .nav-links {
  display: flex;
  gap: 6px;
  flex-wrap: wrap;
  justify-content: center;
}
.gallery-quick-nav .nav-chip {
  background: var(--paper-card);
  border: 1px solid var(--line);
  padding: 7px 15px;
  border-radius: 30px;
  font-size: 13px;
  font-weight: 600;
  color: var(--stone);
  transition: all .25s ease;
  cursor: pointer;
  box-shadow: var(--shadow-sm);
  text-decoration: none;
}
.gallery-quick-nav .nav-chip:hover {
  background: var(--ember);
  color: #fff;
  border-color: var(--ember);
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}
.gallery-quick-nav .nav-chip.active {
  background: var(--ember);
  color: #fff;
  border-color: var(--ember);
  font-weight: 700;
}

/* 스마트폰 갤러리 컨테이너 */
.smartphone-gallery-container {
  display: flex;
  flex-direction: column;
  gap: 20px;
  margin-top: 10px;
}

.gallery-month-header {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  border-bottom: 2px solid var(--ember);
  padding-bottom: 8px;
  margin-top: 36px;
  scroll-margin-top: 140px; /* 스티키 상단 바 높이 보정 */
}
.gallery-month-header h3 {
  font-family: 'S-CoreDream', sans-serif;
  font-size: 24px;
  font-weight: 800;
  color: var(--text-dark);
}
.gallery-month-header .month-count {
  font-size: 13.5px;
  color: var(--stone);
  font-weight: 600;
}

.gallery-day-header {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-top: 16px;
  font-size: 15.5px;
  font-weight: 700;
  color: var(--text-dark);
}
.day-icon { font-size: 16px; }
.day-group-badge {
  background: var(--paper-warm);
  color: var(--ember-dark);
  font-size: 12px;
  padding: 2px 8px;
  border-radius: 12px;
  font-weight: 600;
}

.gallery-day-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 16px;
}

.smartphone-photo-card {
  background: var(--paper-card);
  border: 1px solid var(--line);
  border-radius: 10px;
  overflow: hidden;
  box-shadow: var(--shadow-sm);
  cursor: pointer;
  transition: transform 0.25s ease, box-shadow 0.25s ease;
}
.smartphone-photo-card:hover {
  transform: translateY(-4px);
  box-shadow: var(--shadow-md);
  border-color: var(--ember-soft);
}

.photo-img-wrap {
  position: relative;
  width: 100%;
  aspect-ratio: 4/3;
  overflow: hidden;
  background: #f0ecdf;
}
.photo-img-wrap img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.4s ease;
}
.smartphone-photo-card:hover img {
  transform: scale(1.06);
}

.photo-overlay {
  position: absolute;
  inset: 0;
  background: rgba(0, 0, 0, 0.4);
  display: flex;
  align-items: center;
  justify-content: center;
  opacity: 0;
  transition: opacity 0.25s ease;
}
.smartphone-photo-card:hover .photo-overlay {
  opacity: 1;
}
.zoom-icon {
  color: #fff;
  font-size: 13px;
  font-weight: 700;
  background: rgba(201, 122, 61, 0.85);
  padding: 6px 14px;
  border-radius: 20px;
  backdrop-filter: blur(4px);
}

.photo-info {
  padding: 12px 14px;
}
.photo-title {
  font-size: 14px;
  font-weight: 700;
  color: var(--text-dark);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  margin-bottom: 4px;
}
.photo-sub {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 12px;
  color: var(--stone);
}
.photo-tag {
  color: var(--ember-dark);
  font-weight: 600;
}

/* 라이트박스 모달 */
.gallery-lightbox-stage {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  max-height: 75vh;
}
.lightbox-nav-btn {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  background: rgba(255, 255, 255, 0.15);
  color: #fff;
  border: none;
  width: 48px;
  height: 48px;
  border-radius: 50%;
  font-size: 22px;
  cursor: pointer;
  z-index: 10;
  transition: background 0.2s, transform 0.2s;
  backdrop-filter: blur(4px);
}
.lightbox-nav-btn:hover {
  background: var(--ember);
  transform: translateY(-50%) scale(1.1);
}
.prev-btn { left: 10px; }
.next-btn { right: 10px; }

.lightbox-meta {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  margin-bottom: 8px;
}
.lightbox-group-tag {
  background: var(--ember);
  color: #fff;
  font-size: 11px;
  font-weight: 700;
  padding: 3px 8px;
  border-radius: 4px;
}
.lightbox-date-str {
  font-size: 13px;
  color: rgba(255, 255, 255, 0.7);
}
.lightbox-counter {
  font-size: 12px;
  color: rgba(255, 255, 255, 0.5);
  margin-left: 8px;
}
.lightbox-download-link {
  display: inline-block;
  margin-top: 14px;
  font-size: 13px;
  color: #fff;
  background: rgba(255, 255, 255, 0.15);
  padding: 6px 16px;
  border-radius: 20px;
  border: 1px solid rgba(255, 255, 255, 0.2);
  transition: background 0.2s;
}
.lightbox-download-link:hover {
  background: var(--ember);
  border-color: var(--ember);
}

@media (max-width: 600px) {
  .gallery-quick-nav {
    top: 60px;
    padding: 8px 12px;
    gap: 6px;
  }
  .gallery-day-grid {
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
  }
  .photo-info { padding: 8px 10px; }
  .photo-title { font-size: 13px; }
  .lightbox-nav-btn { width: 38px; height: 38px; font-size: 18px; }
}
</style>

<script>
// 플랫 갤러리 배열 (최신순)
const galleryData = <?php echo json_encode(array_values($gallery)); ?>;
let currentIndex = 0;

function openLightbox(index) {
  if (index < 0 || index >= galleryData.length) return;
  currentIndex = index;
  updateLightbox();
  document.getElementById('galleryLightbox').classList.add('active');
  document.body.style.overflow = 'hidden';
}

function closeLightbox() {
  document.getElementById('galleryLightbox').classList.remove('active');
  document.body.style.overflow = '';
}

function changePhoto(direction) {
  currentIndex += direction;
  if (currentIndex < 0) currentIndex = galleryData.length - 1;
  if (currentIndex >= galleryData.length) currentIndex = 0;
  updateLightbox();
}

function updateLightbox() {
  const photo = galleryData[currentIndex];
  if (!photo) return;

  const img = document.getElementById('lightboxImg');
  const title = document.getElementById('lightboxTitle');
  const date = document.getElementById('lightboxDate');
  const group = document.getElementById('lightboxGroup');
  const counter = document.getElementById('lightboxCounter');
  const downloadBtn = document.getElementById('lightboxDownloadBtn');

  const imgPath = `images/gallery/${photo.file}`;
  img.src = imgPath;
  title.innerHTML = photo.title || '행사 사진';
  date.textContent = photo.date || '';
  group.innerHTML = photo.group || '일반';
  counter.textContent = `(${currentIndex + 1} / ${galleryData.length})`;
  downloadBtn.href = imgPath;
}

// 스티키 헤더 수치를 고려한 정확한 스크롤 함수
function scrollToMonth(targetId) {
  const target = document.getElementById(targetId);
  if (target) {
    const offset = 140; // 스티키 바 + 헤더 보정 높이
    const targetPos = target.getBoundingClientRect().top + window.pageYOffset - offset;
    window.scrollTo({ top: targetPos, behavior: 'smooth' });
  }
}

// 클릭한 칩 강조 활성화
function highlightChip(el) {
  document.querySelectorAll('.gallery-quick-nav .nav-chip').forEach(chip => {
    chip.classList.remove('active');
  });
  if (el) el.classList.add('active');
}

// 스크롤 시 위치 감지하여 해당 월 칩 자동 활성화
window.addEventListener('scroll', () => {
  const monthHeaders = document.querySelectorAll('.gallery-month-header');
  const scrollPos = window.pageYOffset + 160;

  monthHeaders.forEach(header => {
    const id = header.getAttribute('id');
    const top = header.offsetTop;
    const height = header.offsetHeight;

    if (scrollPos >= top) {
      const activeChip = document.querySelector(`.nav-chip[data-month="${id}"]`);
      if (activeChip) {
        document.querySelectorAll('.gallery-quick-nav .nav-chip').forEach(c => c.classList.remove('active'));
        activeChip.classList.add('active');
      }
    }
  });
}, { passive: true });

// 터치 스와이프 지원 (모바일)
let touchStartX = 0;
let touchEndX = 0;
const lightboxEl = document.getElementById('galleryLightbox');

lightboxEl.addEventListener('touchstart', (e) => {
  touchStartX = e.changedTouches[0].screenX;
}, false);

lightboxEl.addEventListener('touchend', (e) => {
  touchEndX = e.changedTouches[0].screenX;
  handleSwipe();
}, false);

function handleSwipe() {
  const diff = touchEndX - touchStartX;
  if (Math.abs(diff) > 50) {
    if (diff < 0) changePhoto(1);  // 오른쪽 스와이프 -> 다음
    else changePhoto(-1);          // 왼쪽 스와이프 -> 이전
  }
}

// 키보드 조작
document.addEventListener('keydown', (e) => {
  if (!document.getElementById('galleryLightbox').classList.contains('active')) return;
  if (e.key === 'Escape') closeLightbox();
  if (e.key === 'ArrowLeft') changePhoto(-1);
  if (e.key === 'ArrowRight') changePhoto(1);
});
</script>
