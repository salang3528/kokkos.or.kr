<?php
session_start();
header('Content-Type: text/html; charset=utf-8');

// 경로 및 디렉토리 설정 (PHP 5.2+ 호환)
$BASE_DIR = dirname(__FILE__);
$DATA_DIR = $BASE_DIR . '/data';
$AUDIO_DIR = $BASE_DIR . '/audio';
$GALLERY_DIR = $BASE_DIR . '/images/gallery';

if (!is_dir($DATA_DIR)) @mkdir($DATA_DIR, 0755, true);
if (!is_dir($AUDIO_DIR)) @mkdir($AUDIO_DIR, 0755, true);
if (!is_dir($GALLERY_DIR)) @mkdir($GALLERY_DIR, 0755, true);

$AUTH_FILE = $DATA_DIR . '/auth.json';
$SERMONS_FILE = $DATA_DIR . '/sermons.json';
$GALLERY_FILE = $DATA_DIR . '/gallery.json';
$NOTICES_FILE = $DATA_DIR . '/notices.json';
$ANNOUNCEMENTS_FILE = $DATA_DIR . '/announcements.json';
$INDEX_FILE = $DATA_DIR . '/index.json';
$ABOUT_FILE = $DATA_DIR . '/about.json';
$WORSHIP_FILE = $DATA_DIR . '/worship.json';
$CONTACT_FILE = $DATA_DIR . '/contact.json';

// 비밀번호 해시 호환 함수
function hash_password_safe($password) {
    if (function_exists('password_hash')) {
        return password_hash($password, PASSWORD_DEFAULT);
    }
    return 'sha1:' . sha1('salt_ildong_' . $password);
}

function verify_password_safe($password, $hash, $plain_fallback) {
    if ($password === $plain_fallback) return true;
    if (function_exists('password_verify') && strpos($hash, '$2y$') === 0) {
        return password_verify($password, $hash);
    }
    if (strpos($hash, 'sha1:') === 0) {
        return $hash === ('sha1:' . sha1('salt_ildong_' . $password));
    }
    return false;
}

// 기본 계정 파일 없으면 생성
if (!file_exists($AUTH_FILE)) {
    $init_auth = array(
        'password_hash' => hash_password_safe('salang3528!'),
        'plain_fallback' => 'salang3528!'
    );
    file_put_contents($AUTH_FILE, json_encode($init_auth));
}

// 헬퍼: JSON 읽기
function get_json($file, $default = array()) {
    if (!file_exists($file)) return $default;
    $content = file_get_contents($file);
    $data = json_decode($content, true);
    return is_array($data) ? $data : $default;
}

// 헬퍼: JSON 쓰기
function set_json($file, $data) {
    if (defined('JSON_UNESCAPED_UNICODE')) {
        file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    } else {
        file_put_contents($file, json_encode($data));
    }
}

$msg = '';
$msg_type = 'success';

// 데이터 전체 백업 다운로드 처리
if (isset($_GET['action']) && $_GET['action'] === 'export_backup') {
    if (!empty($_SESSION['admin_logged_in'])) {
        $backup_data = array(
            'index' => get_json($INDEX_FILE),
            'about' => get_json($ABOUT_FILE),
            'worship' => get_json($WORSHIP_FILE),
            'contact' => get_json($CONTACT_FILE),
            'sermons' => get_json($SERMONS_FILE),
            'gallery' => get_json($GALLERY_FILE),
            'announcements' => get_json($ANNOUNCEMENTS_FILE),
            'notices' => get_json($NOTICES_FILE),
            'exported_at' => date('Y-m-d H:i:s')
        );
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="ildong_church_backup_' . date('Ymd_His') . '.json"');
        echo json_encode($backup_data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}

// 로그아웃 처리
$get_action = isset($_GET['action']) ? $_GET['action'] : '';
if ($get_action === 'logout') {
    unset($_SESSION['admin_logged_in']);
    session_destroy();
    header('Location: admin.php');
    exit;
}

// 로그인 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $pw = isset($_POST['password']) ? trim($_POST['password']) : '';
    $auth = get_json($AUTH_FILE);
    $hash = isset($auth['password_hash']) ? $auth['password_hash'] : '';
    $plain = isset($auth['plain_fallback']) ? $auth['plain_fallback'] : 'salang3528!';

    if (verify_password_safe($pw, $hash, $plain)) {
        $_SESSION['admin_logged_in'] = true;
        header('Location: admin.php');
        exit;
    } else {
        $msg = '비밀번호가 일치하지 않습니다.';
        $msg_type = 'error';
    }
}

$is_logged_in = !empty($_SESSION['admin_logged_in']);

// 로그인 후 관리 작업 처리
if ($is_logged_in && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    // ==========================================
    // 1. 메인 페이지 저장 (INDEX)
    // ==========================================
    if ($action === 'save_index_page') {
        $data = get_json($INDEX_FILE, array());
        $data['hero']['eyebrow'] = isset($_POST['hero_eyebrow']) ? trim($_POST['hero_eyebrow']) : '';
        $data['hero']['title'] = isset($_POST['hero_title']) ? trim($_POST['hero_title']) : '';
        $data['hero']['sub'] = isset($_POST['hero_sub']) ? trim($_POST['hero_sub']) : '';
        $data['hero']['verse_ref'] = isset($_POST['hero_verse']) ? trim($_POST['hero_verse']) : '';
        $data['hero']['cta_link'] = isset($_POST['hero_cta']) ? trim($_POST['hero_cta']) : 'worship.php';
        
        // 2026 표어 설정
        if (!isset($data['motto'])) $data['motto'] = array();
        $data['motto']['year'] = isset($_POST['motto_year']) ? trim($_POST['motto_year']) : '2026';
        $data['motto']['title'] = isset($_POST['motto_title']) ? trim($_POST['motto_title']) : '말씀에 머물고 삶으로 증언하는 교회';
        $data['motto']['verse'] = isset($_POST['motto_verse']) ? trim($_POST['motto_verse']) : '';
        $data['motto']['cite'] = isset($_POST['motto_cite']) ? trim($_POST['motto_cite']) : '';

        if (isset($_FILES['motto_image']) && $_FILES['motto_image']['error'] === UPLOAD_ERR_OK) {
            $info = pathinfo($_FILES['motto_image']['name']);
            $ext = strtolower(isset($info['extension']) ? $info['extension'] : 'png');
            $new_filename = 'motto_' . date('Ymd_His') . '.' . $ext;
            if (move_uploaded_file($_FILES['motto_image']['tmp_name'], $BASE_DIR . '/images/' . $new_filename)) {
                $data['motto']['image'] = 'images/' . $new_filename;
            }
        }

        $data['about_preview']['title'] = isset($_POST['about_title']) ? trim($_POST['about_title']) : '';
        $data['about_preview']['intro'] = isset($_POST['about_intro']) ? trim($_POST['about_intro']) : '';
        $data['pastor']['quote'] = isset($_POST['pastor_quote']) ? trim($_POST['pastor_quote']) : '';

        set_json($INDEX_FILE, $data);
        $msg = '메인 페이지 및 2026 표어 설정이 저장되었습니다!';
    }

    // ==========================================
    // 2. 교회 소개 페이지 저장 (ABOUT)
    // ==========================================
    if ($action === 'save_about_page') {
        $data = get_json($ABOUT_FILE, array());
        $data['banner']['title'] = isset($_POST['banner_title']) ? trim($_POST['banner_title']) : '';
        $data['banner']['subtitle'] = isset($_POST['banner_sub']) ? trim($_POST['banner_sub']) : '';
        
        $data['vision']['title'] = isset($_POST['vision_title']) ? trim($_POST['vision_title']) : '';
        $data['vision']['intro'] = isset($_POST['vision_intro']) ? trim($_POST['vision_intro']) : '';
        $data['vision']['extra_title'] = isset($_POST['vision_extra_title']) ? trim($_POST['vision_extra_title']) : '';
        $data['vision']['extra_content'] = isset($_POST['vision_extra_content']) ? trim($_POST['vision_extra_content']) : '';

        // Pillars 3개
        $data['pillars'] = array(
            array(
                'num' => 'Ⅰ',
                'title' => isset($_POST['pillar1_title']) ? trim($_POST['pillar1_title']) : '',
                'content' => isset($_POST['pillar1_content']) ? trim($_POST['pillar1_content']) : ''
            ),
            array(
                'num' => 'Ⅱ',
                'title' => isset($_POST['pillar2_title']) ? trim($_POST['pillar2_title']) : '',
                'content' => isset($_POST['pillar2_content']) ? trim($_POST['pillar2_content']) : ''
            ),
            array(
                'num' => 'Ⅲ',
                'title' => isset($_POST['pillar3_title']) ? trim($_POST['pillar3_title']) : '',
                'content' => isset($_POST['pillar3_content']) ? trim($_POST['pillar3_content']) : ''
            )
        );

        // 목사님 소개
        $data['pastor']['name'] = isset($_POST['pastor_name']) ? trim($_POST['pastor_name']) : '';
        $data['pastor']['role'] = isset($_POST['pastor_role']) ? trim($_POST['pastor_role']) : '';
        $data['pastor']['title'] = isset($_POST['pastor_title']) ? trim($_POST['pastor_title']) : '';
        $data['pastor']['quote'] = isset($_POST['pastor_quote']) ? trim($_POST['pastor_quote']) : '';
        $data['pastor']['bio'] = isset($_POST['pastor_bio']) ? trim($_POST['pastor_bio']) : '';

        // 목사님 사진 파일 교체
        if (isset($_FILES['pastor_photo']) && $_FILES['pastor_photo']['error'] === UPLOAD_ERR_OK) {
            $info = pathinfo($_FILES['pastor_photo']['name']);
            $ext = strtolower(isset($info['extension']) ? $info['extension'] : 'jpg');
            $new_filename = 'pastor_' . date('Ymd_His') . '.' . $ext;
            if (move_uploaded_file($_FILES['pastor_photo']['tmp_name'], $BASE_DIR . '/images/' . $new_filename)) {
                $data['pastor']['photo'] = 'images/' . $new_filename;
            }
        }

        $data['verse']['text'] = isset($_POST['verse_text']) ? trim($_POST['verse_text']) : '';
        $data['verse']['cite'] = isset($_POST['verse_cite']) ? trim($_POST['verse_cite']) : '';

        set_json($ABOUT_FILE, $data);
        $msg = '교회 소개 페이지 설정이 저장되었습니다!';
    }

    // 2-1. 교회 연혁 항목 추가
    if ($action === 'add_history_item') {
        $data = get_json($ABOUT_FILE, array());
        if (!isset($data['history']) || !is_array($data['history'])) $data['history'] = array();
        
        $title = isset($_POST['title']) ? trim($_POST['title']) : '';
        $content = isset($_POST['content']) ? trim($_POST['content']) : '';

        if (!empty($title)) {
            $data['history'][] = array('title' => $title, 'content' => $content);
            set_json($ABOUT_FILE, $data);
            $msg = '연혁 항목이 추가되었습니다!';
        }
    }

    // 2-2. 교회 연혁 항목 삭제
    if ($action === 'delete_history_item') {
        $data = get_json($ABOUT_FILE, array());
        $index = isset($_POST['index']) ? (int)$_POST['index'] : -1;
        if (isset($data['history'][$index])) {
            array_splice($data['history'], $index, 1);
            set_json($ABOUT_FILE, $data);
            $msg = '연혁 항목이 삭제되었습니다.';
        }
    }

    // ==========================================
    // 3. 예배 안내 페이지 저장 (WORSHIP)
    // ==========================================
    if ($action === 'save_worship_page') {
        $data = get_json($WORSHIP_FILE, array());
        $data['banner']['title'] = isset($_POST['banner_title']) ? trim($_POST['banner_title']) : '';
        $data['banner']['subtitle'] = isset($_POST['banner_sub']) ? trim($_POST['banner_sub']) : '';
        
        $data['schedule']['title'] = isset($_POST['schedule_title']) ? trim($_POST['schedule_title']) : '';
        $data['schedule']['desc'] = isset($_POST['schedule_desc']) ? trim($_POST['schedule_desc']) : '';

        // 예배 상세 안내 3개
        $data['details'] = array(
            array('title' => isset($_POST['detail1_title']) ? trim($_POST['detail1_title']) : '', 'content' => isset($_POST['detail1_content']) ? trim($_POST['detail1_content']) : ''),
            array('title' => isset($_POST['detail2_title']) ? trim($_POST['detail2_title']) : '', 'content' => isset($_POST['detail2_content']) ? trim($_POST['detail2_content']) : ''),
            array('title' => isset($_POST['detail3_title']) ? trim($_POST['detail3_title']) : '', 'content' => isset($_POST['detail3_content']) ? trim($_POST['detail3_content']) : '')
        );

        $data['ministry']['title'] = isset($_POST['ministry_title']) ? trim($_POST['ministry_title']) : '';
        $data['ministry']['content'] = isset($_POST['ministry_content']) ? trim($_POST['ministry_content']) : '';
        $data['ministry']['contact'] = isset($_POST['ministry_contact']) ? trim($_POST['ministry_contact']) : '';

        $data['verse']['text'] = isset($_POST['verse_text']) ? trim($_POST['verse_text']) : '';
        $data['verse']['cite'] = isset($_POST['verse_cite']) ? trim($_POST['verse_cite']) : '';

        set_json($WORSHIP_FILE, $data);
        $msg = '예배 안내 페이지 내용이 저장되었습니다!';
    }

    // 3-1. 예배 시간표 항목 추가
    if ($action === 'add_worship_schedule') {
        $data = get_json($WORSHIP_FILE, array());
        if (!isset($data['schedule']['items'])) $data['schedule']['items'] = array();
        
        $time = isset($_POST['time']) ? trim($_POST['time']) : '';
        $label = isset($_POST['label']) ? trim($_POST['label']) : '';
        $tags = isset($_POST['tags']) ? trim($_POST['tags']) : '';

        if (!empty($time) && !empty($label)) {
            $data['schedule']['items'][] = array('time' => $time, 'label' => $label, 'tags' => $tags);
            set_json($WORSHIP_FILE, $data);
            $msg = '예배 시간표 항목이 추가되었습니다!';
        }
    }

    // 3-2. 예배 시간표 항목 삭제
    if ($action === 'delete_worship_schedule') {
        $data = get_json($WORSHIP_FILE, array());
        $index = isset($_POST['index']) ? (int)$_POST['index'] : -1;
        if (isset($data['schedule']['items'][$index])) {
            array_splice($data['schedule']['items'], $index, 1);
            set_json($WORSHIP_FILE, $data);
            $msg = '예배 시간표 항목이 삭제되었습니다.';
        }
    }

    // ==========================================
    // 4. 오시는 길 페이지 저장 (CONTACT)
    // ==========================================
    if ($action === 'save_contact_page') {
        $data = get_json($CONTACT_FILE, array());
        $data['banner']['title'] = isset($_POST['banner_title']) ? trim($_POST['banner_title']) : '';
        $data['banner']['subtitle'] = isset($_POST['banner_sub']) ? trim($_POST['banner_sub']) : '';
        
        $data['info']['address'] = isset($_POST['info_address']) ? trim($_POST['info_address']) : '';
        $data['info']['phone'] = isset($_POST['info_phone']) ? trim($_POST['info_phone']) : '';
        $data['info']['email'] = isset($_POST['info_email']) ? trim($_POST['info_email']) : '';
        
        $data['worship_summary'] = isset($_POST['worship_summary']) ? trim($_POST['worship_summary']) : '';
        $data['map_url'] = isset($_POST['map_url']) ? trim($_POST['map_url']) : '';
        $data['email_recipient'] = isset($_POST['email_recipient']) ? trim($_POST['email_recipient']) : '';

        set_json($CONTACT_FILE, $data);
        $msg = '오시는 길 페이지 정보가 저장되었습니다!';
    }

    // ==========================================
    // 5. 설교 음성 추가 / 수정 / 삭제 (SERMONS)
    // ==========================================
    if ($action === 'add_sermon') {
        $date = isset($_POST['date']) && $_POST['date'] ? trim($_POST['date']) : date('Y-m-d');
        $service = isset($_POST['service']) ? trim($_POST['service']) : '주일 오전예배';
        $title = isset($_POST['title']) ? trim($_POST['title']) : '';
        $scripture = isset($_POST['scripture']) ? trim($_POST['scripture']) : '';
        $speaker = isset($_POST['speaker']) ? trim($_POST['speaker']) : '표길홍 담임목사';
        $summary = isset($_POST['summary']) ? trim($_POST['summary']) : '';
        $audio_url_input = isset($_POST['audio_url_input']) ? trim($_POST['audio_url_input']) : '';

        if (empty($title)) {
            $msg = '설교 제목을 입력해주세요.';
            $msg_type = 'error';
        } else {
            $audio_path = $audio_url_input;
            if (isset($_FILES['audio_file']) && $_FILES['audio_file']['error'] === UPLOAD_ERR_OK) {
                $info = pathinfo($_FILES['audio_file']['name']);
                $ext = isset($info['extension']) ? strtolower($info['extension']) : '';
                $allowed = array('mp3', 'm4a', 'wav', 'aac', 'ogg', 'wma');
                if (in_array($ext, $allowed)) {
                    $new_filename = 'sermon_' . date('Ymd_His') . '_' . rand(100, 999) . '.' . $ext;
                    $target_file = $AUDIO_DIR . '/' . $new_filename;
                    if (move_uploaded_file($_FILES['audio_file']['tmp_name'], $target_file)) {
                        $audio_path = 'audio/' . $new_filename;
                    }
                } else {
                    $msg = '음성 파일(mp3, m4a, wav 등)만 업로드할 수 있습니다.';
                    $msg_type = 'error';
                }
            }

            if (empty($msg)) {
                $sermons = get_json($SERMONS_FILE, array());
                $new_item = array(
                    'id' => uniqid(),
                    'date' => $date,
                    'service' => $service,
                    'title' => $title,
                    'scripture' => $scripture,
                    'speaker' => $speaker,
                    'summary' => $summary,
                    'audio' => $audio_path
                );
                array_unshift($sermons, $new_item);
                set_json($SERMONS_FILE, $sermons);
                $msg = '설교가 성공적으로 등록되었습니다!';
            }
        }
    }

    if ($action === 'edit_sermon') {
        $id = isset($_POST['id']) ? $_POST['id'] : '';
        $date = isset($_POST['date']) ? trim($_POST['date']) : date('Y-m-d');
        $service = isset($_POST['service']) ? trim($_POST['service']) : '주일 오전예배';
        $title = isset($_POST['title']) ? trim($_POST['title']) : '';
        $scripture = isset($_POST['scripture']) ? trim($_POST['scripture']) : '';
        $speaker = isset($_POST['speaker']) ? trim($_POST['speaker']) : '표길홍 담임목사';
        $summary = isset($_POST['summary']) ? trim($_POST['summary']) : '';
        $audio_url_input = isset($_POST['audio_url_input']) ? trim($_POST['audio_url_input']) : '';

        $sermons = get_json($SERMONS_FILE, array());
        $updated = false;

        foreach ($sermons as &$s) {
            if ($s['id'] === $id) {
                $s['date'] = $date;
                $s['service'] = $service;
                $s['title'] = $title;
                $s['scripture'] = $scripture;
                $s['speaker'] = $speaker;
                $s['summary'] = $summary;

                if (!empty($audio_url_input)) {
                    $s['audio'] = $audio_url_input;
                }

                if (isset($_FILES['audio_file']) && $_FILES['audio_file']['error'] === UPLOAD_ERR_OK) {
                    $info = pathinfo($_FILES['audio_file']['name']);
                    $ext = isset($info['extension']) ? strtolower($info['extension']) : '';
                    $allowed = array('mp3', 'm4a', 'wav', 'aac', 'ogg', 'wma');
                    if (in_array($ext, $allowed)) {
                        $new_filename = 'sermon_' . date('Ymd_His') . '_' . rand(100, 999) . '.' . $ext;
                        $target_file = $AUDIO_DIR . '/' . $new_filename;
                        if (move_uploaded_file($_FILES['audio_file']['tmp_name'], $target_file)) {
                            if (!empty($s['audio']) && file_exists($BASE_DIR . '/' . $s['audio'])) {
                                @unlink($BASE_DIR . '/' . $s['audio']);
                            }
                            $s['audio'] = 'audio/' . $new_filename;
                        }
                    }
                }
                $updated = true;
                break;
            }
        }
        unset($s);

        if ($updated) {
            set_json($SERMONS_FILE, $sermons);
            $msg = '설교 내용이 성공적으로 수정되었습니다!';
        } else {
            $msg = '수정할 설교 항목을 찾을 수 없습니다.';
            $msg_type = 'error';
        }
    }

    if ($action === 'delete_sermon') {
        $id = isset($_POST['id']) ? $_POST['id'] : '';
        $sermons = get_json($SERMONS_FILE, array());
        $new_sermons = array();
        foreach ($sermons as $s) {
            if ($s['id'] === $id) {
                if (!empty($s['audio']) && file_exists($BASE_DIR . '/' . $s['audio'])) {
                    @unlink($BASE_DIR . '/' . $s['audio']);
                }
            } else {
                $new_sermons[] = $s;
            }
        }
        set_json($SERMONS_FILE, $new_sermons);
        $msg = '설교가 삭제되었습니다.';
    }

    // ==========================================
    // 6. 공지사항 추가 / 수정 / 삭제 (ANNOUNCEMENTS)
    // ==========================================
    if ($action === 'add_announcement') {
        $title = isset($_POST['title']) ? trim($_POST['title']) : '';
        $date = isset($_POST['date']) && $_POST['date'] ? trim($_POST['date']) : date('Y-m-d');
        $content = isset($_POST['content']) ? trim($_POST['content']) : '';

        if (empty($title)) {
            $msg = '공지사항 제목을 입력해주세요.';
            $msg_type = 'error';
        } else {
            $announcements = get_json($ANNOUNCEMENTS_FILE, array());
            $new_item = array(
                'id' => uniqid(),
                'date' => $date,
                'title' => $title,
                'content' => $content
            );
            array_unshift($announcements, $new_item);
            set_json($ANNOUNCEMENTS_FILE, $announcements);
            $msg = '공지사항이 등록되었습니다!';
        }
    }

    if ($action === 'edit_announcement') {
        $id = isset($_POST['id']) ? $_POST['id'] : '';
        $title = isset($_POST['title']) ? trim($_POST['title']) : '';
        $date = isset($_POST['date']) ? trim($_POST['date']) : date('Y-m-d');
        $content = isset($_POST['content']) ? trim($_POST['content']) : '';

        $announcements = get_json($ANNOUNCEMENTS_FILE, array());
        $updated = false;
        foreach ($announcements as &$a) {
            if ($a['id'] === $id) {
                $a['title'] = $title;
                $a['date'] = $date;
                $a['content'] = $content;
                $updated = true;
                break;
            }
        }
        unset($a);

        if ($updated) {
            set_json($ANNOUNCEMENTS_FILE, $announcements);
            $msg = '공지사항이 수정되었습니다!';
        }
    }

    if ($action === 'delete_announcement') {
        $id = isset($_POST['id']) ? $_POST['id'] : '';
        $announcements = get_json($ANNOUNCEMENTS_FILE, array());
        $new_ann = array();
        foreach ($announcements as $a) {
            if ($a['id'] !== $id) {
                $new_ann[] = $a;
            }
        }
        set_json($ANNOUNCEMENTS_FILE, $new_ann);
        $msg = '공지사항이 삭제되었습니다.';
    }

    // ==========================================
    // 7. 갤러리 사진 등록 (다중 업로드 지원) / 수정 / 삭제
    // ==========================================
    if ($action === 'add_gallery') {
        $title = isset($_POST['title']) ? trim($_POST['title']) : '';
        $group = isset($_POST['group']) && $_POST['group'] ? trim($_POST['group']) : '절기/행사';
        $custom_group = isset($_POST['custom_group']) ? trim($_POST['custom_group']) : '';
        if (!empty($custom_group)) $group = $custom_group;

        $date = isset($_POST['date']) && $_POST['date'] ? trim($_POST['date']) : date('Y-m-d');

        if (isset($_FILES['photo_files']) && !empty($_FILES['photo_files']['name'][0])) {
            $files = $_FILES['photo_files'];
            $count = count($files['name']);
            $uploaded_count = 0;
            $errors = array();

            for ($i = 0; $i < $count; $i++) {
                if ($files['error'][$i] === UPLOAD_ERR_OK) {
                    $filename = $files['name'][$i];
                    $tmp_name = $files['tmp_name'][$i];

                    $info = pathinfo($filename);
                    $ext = isset($info['extension']) ? strtolower($info['extension']) : '';
                    $allowed = array('jpg', 'jpeg', 'png', 'webp', 'gif');

                    if (in_array($ext, $allowed)) {
                        $new_filename = 'event_' . date('Ymd_His') . '_' . rand(100, 999) . '_' . $i . '.' . $ext;
                        $target_file = $GALLERY_DIR . '/' . $new_filename;

                        if (move_uploaded_file($tmp_name, $target_file)) {
                            $gallery = get_json($GALLERY_FILE, array());
                            $new_item = array(
                                'id' => uniqid(),
                                'group' => $group,
                                'date' => $date,
                                'title' => $title,
                                'file' => $new_filename
                            );
                            array_unshift($gallery, $new_item);
                            set_json($GALLERY_FILE, $gallery);
                            $uploaded_count++;
                        }
                    } else {
                        $errors[] = $filename;
                    }
                }
            }

            if ($uploaded_count > 0) {
                $msg = $uploaded_count . '장의 사진이 갤러리에 등록되었습니다!';
            } else {
                $msg = '업로드할 수 없거나 지원하지 않는 이미지 형식을 선택하셨습니다.';
                $msg_type = 'error';
            }
        } else {
            $msg = '업로드할 사진 파일을 선택해주세요.';
            $msg_type = 'error';
        }
    }

    if ($action === 'edit_gallery') {
        $id = isset($_POST['id']) ? $_POST['id'] : '';
        $title = isset($_POST['title']) ? trim($_POST['title']) : '';
        $group = isset($_POST['group']) ? trim($_POST['group']) : '절기/행사';
        $custom_group = isset($_POST['custom_group']) ? trim($_POST['custom_group']) : '';
        if (!empty($custom_group)) $group = $custom_group;

        $date = isset($_POST['date']) ? trim($_POST['date']) : date('Y-m-d');

        $gallery = get_json($GALLERY_FILE, array());
        $updated = false;

        foreach ($gallery as &$g) {
            if ($g['id'] === $id) {
                $g['title'] = $title;
                $g['group'] = $group;
                $g['date'] = $date;

                if (isset($_FILES['photo_file']) && $_FILES['photo_file']['error'] === UPLOAD_ERR_OK) {
                    $info = pathinfo($_FILES['photo_file']['name']);
                    $ext = isset($info['extension']) ? strtolower($info['extension']) : '';
                    $allowed = array('jpg', 'jpeg', 'png', 'webp', 'gif');
                    if (in_array($ext, $allowed)) {
                        $new_filename = 'event_' . date('Ymd_His') . '_' . rand(100, 999) . '.' . $ext;
                        $target_file = $GALLERY_DIR . '/' . $new_filename;
                        if (move_uploaded_file($_FILES['photo_file']['tmp_name'], $target_file)) {
                            if (!empty($g['file']) && file_exists($GALLERY_DIR . '/' . $g['file'])) {
                                @unlink($GALLERY_DIR . '/' . $g['file']);
                            }
                            $g['file'] = $new_filename;
                        }
                    }
                }
                $updated = true;
                break;
            }
        }
        unset($g);

        if ($updated) {
            set_json($GALLERY_FILE, $gallery);
            $msg = '갤러리 사진 정보가 수정되었습니다!';
        }
    }

    if ($action === 'delete_gallery') {
        $id = isset($_POST['id']) ? $_POST['id'] : '';
        $gallery = get_json($GALLERY_FILE, array());
        $new_gallery = array();
        foreach ($gallery as $g) {
            if ($g['id'] === $id) {
                if (!empty($g['file']) && file_exists($GALLERY_DIR . '/' . $g['file'])) {
                    @unlink($GALLERY_DIR . '/' . $g['file']);
                }
            } else {
                $new_gallery[] = $g;
            }
        }
        set_json($GALLERY_FILE, $new_gallery);
        $msg = '사진이 삭제되었습니다.';
    }

    // ==========================================
    // 8. 대표 성구 및 주간 말씀 저장 (NOTICES)
    // ==========================================
    if ($action === 'update_notices') {
        $data = array(
            'featured_verse' => array(
                'text' => isset($_POST['featured_text']) ? trim($_POST['featured_text']) : '',
                'cite' => isset($_POST['featured_cite']) ? trim($_POST['featured_cite']) : ''
            ),
            'weekly_scriptures' => array(
                array('text' => isset($_POST['scripture_1_text']) ? trim($_POST['scripture_1_text']) : '', 'cite' => isset($_POST['scripture_1_cite']) ? trim($_POST['scripture_1_cite']) : ''),
                array('text' => isset($_POST['scripture_2_text']) ? trim($_POST['scripture_2_text']) : '', 'cite' => isset($_POST['scripture_2_cite']) ? trim($_POST['scripture_2_cite']) : ''),
                array('text' => isset($_POST['scripture_3_text']) ? trim($_POST['scripture_3_text']) : '', 'cite' => isset($_POST['scripture_3_cite']) ? trim($_POST['scripture_3_cite']) : ''),
            )
        );
        set_json($NOTICES_FILE, $data);
        $msg = '말씀 및 성구 정보가 저장되었습니다.';
    }

    // ==========================================
    // 9. 관리자 비밀번호 변경
    // ==========================================
    if ($action === 'change_password') {
        $curr_pw = isset($_POST['current_password']) ? trim($_POST['current_password']) : '';
        $new_pw = isset($_POST['new_password']) ? trim($_POST['new_password']) : '';
        $auth = get_json($AUTH_FILE);
        $hash = isset($auth['password_hash']) ? $auth['password_hash'] : '';
        $plain = isset($auth['plain_fallback']) ? $auth['plain_fallback'] : 'salang3528!';

        if (!verify_password_safe($curr_pw, $hash, $plain)) {
            $msg = '현재 비밀번호가 일치하지 않습니다.';
            $msg_type = 'error';
        } elseif (strlen($new_pw) < 4) {
            $msg = '새 비밀번호는 최소 4자리 이상이어야 합니다.';
            $msg_type = 'error';
        } else {
            set_json($AUTH_FILE, array(
                'password_hash' => hash_password_safe($new_pw),
                'plain_fallback' => $new_pw
            ));
            $msg = '관리자 비밀번호가 성공적으로 변경되었습니다.';
        }
    }

    // ==========================================
    // 10. 백업 파일 업로드 복원 (RESTORE)
    // ==========================================
    if ($action === 'import_backup') {
        if (isset($_FILES['backup_file']) && $_FILES['backup_file']['error'] === UPLOAD_ERR_OK) {
            $content = file_get_contents($_FILES['backup_file']['tmp_name']);
            $backup = json_decode($content, true);

            if (is_array($backup)) {
                if (isset($backup['index'])) set_json($INDEX_FILE, $backup['index']);
                if (isset($backup['about'])) set_json($ABOUT_FILE, $backup['about']);
                if (isset($backup['worship'])) set_json($WORSHIP_FILE, $backup['worship']);
                if (isset($backup['contact'])) set_json($CONTACT_FILE, $backup['contact']);
                if (isset($backup['sermons'])) set_json($SERMONS_FILE, $backup['sermons']);
                if (isset($backup['gallery'])) set_json($GALLERY_FILE, $backup['gallery']);
                if (isset($backup['announcements'])) set_json($ANNOUNCEMENTS_FILE, $backup['announcements']);
                if (isset($backup['notices'])) set_json($NOTICES_FILE, $backup['notices']);
                $msg = '백업 데이터가 성공적으로 복원되었습니다!';
            } else {
                $msg = '올바른 백업 JSON 파일이 아닙니다.';
                $msg_type = 'error';
            }
        }
    }
}

// 화면 렌더링용 데이터 로드
$sermons_list = get_json($SERMONS_FILE, array());
$gallery_list = get_json($GALLERY_FILE, array());
$announcements_list = get_json($ANNOUNCEMENTS_FILE, array());
$notices_data = get_json($NOTICES_FILE, array(
    'featured_verse' => array('text' => '모든 성경은 하나님의 감동으로 된 것으로 교훈과 책망과 바르게 함과 의로 교육하기에 유익하니', 'cite' => '디모데후서 3:16'),
    'weekly_scriptures' => array(
        array('text' => '여호와는 나의 목자시니 내게 부족함이 없으리로다', 'cite' => '시편 23:1'),
        array('text' => '항상 기뻐하라 쉬지 말고 기도하라 범사에 감사하라', 'cite' => '데살로니가전서 5:16-18'),
        array('text' => '가난한 자를 불쌍히 여기는 것은 여호와께 꾸어 드리는 것이니', 'cite' => '잠언 19:17')
    )
));

$index_data = get_json($INDEX_FILE);
$about_data = get_json($ABOUT_FILE);
$contact_data = get_json($CONTACT_FILE);
$worship_data = get_json($WORSHIP_FILE);
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>일동성서교회 | 통합 관리자 센터</title>
<link rel="stylesheet" as="style" crossorigin href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/static/pretendard.min.css" />
<style>
  @font-face {
    font-family: 'S-CoreDream';
    src: url('https://fastly.jsdelivr.net/gh/projectnoonnu/noonfonts_six@1.2/S-CoreDream-6Bold.woff') format('woff');
    font-weight: 700;
    font-style: normal;
  }
  @font-face {
    font-family: 'S-CoreDream';
    src: url('https://fastly.jsdelivr.net/gh/projectnoonnu/noonfonts_six@1.2/S-CoreDream-7ExtraBold.woff') format('woff');
    font-weight: 800;
    font-style: normal;
  }
  :root {
    --paper: #FAF7F2;
    --paper-card: #FFFFFF;
    --paper-dim: #F3EFE6;
    --ember: #C97A3D;
    --ember-dark: #A55D25;
    --text-dark: #221E1A;
    --stone: #6E685E;
    --border: rgba(0,0,0,0.08);
    --border-strong: rgba(0,0,0,0.15);
    --success: #2E7D32;
    --error: #C62828;
    --shadow-sm: 0 2px 8px rgba(0,0,0,0.03);
    --shadow-md: 0 6px 20px rgba(0,0,0,0.06);
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    font-family: 'Pretendard', 'Noto Sans KR', sans-serif;
    background: var(--paper);
    color: var(--text-dark);
    line-height: 1.65;
    padding-bottom: 60px;
  }
  .wrap { max-width: 1020px; margin: 0 auto; padding: 0 20px; }

  /* 헤더 */
  header.admin-header {
    background: #FFFFFF;
    color: var(--text-dark);
    padding: 18px 0;
    border-bottom: 1px solid var(--border-strong);
    box-shadow: var(--shadow-sm);
  }
  .header-flex {
    display: flex; justify-content: space-between; align-items: center;
  }
  .brand-title {
    font-family: 'Maru Buri', 'Gowun Batang', serif;
    font-size: 20px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 8px;
    color: var(--text-dark);
  }
  .brand-title span.badge {
    background: var(--ember);
    color: #fff;
    font-size: 11px;
    padding: 3px 8px;
    border-radius: 4px;
    font-family: 'Pretendard', sans-serif;
    font-weight: 700;
  }
  .header-actions { display: flex; gap: 8px; }
  .header-actions a {
    color: var(--text-dark);
    text-decoration: none;
    font-size: 13.5px;
    font-weight: 600;
    padding: 7px 14px;
    border-radius: 5px;
    background: var(--paper-dim);
    border: 1px solid var(--border);
    transition: 0.2s;
  }
  .header-actions a:hover {
    background: var(--ember);
    color: #fff;
    border-color: var(--ember);
  }

  /* 요약 대시보드 통계 카드 */
  .stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 14px;
    margin: 24px 0;
  }
  @media (max-width: 760px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
  .stat-card {
    background: #fff;
    padding: 20px;
    border-radius: 8px;
    border: 1px solid var(--border);
    box-shadow: var(--shadow-sm);
  }
  .stat-label { font-size: 12.5px; font-weight: 600; color: var(--stone); margin-bottom: 4px; }
  .stat-val { font-size: 26px; font-weight: 700; color: var(--ember); font-family: 'S-CoreDream', sans-serif; }

  /* 알림 메시지 */
  .alert {
    padding: 14px 18px;
    border-radius: 6px;
    margin: 20px 0;
    font-weight: 600;
    font-size: 14px;
  }
  .alert.success { background: #E8F5E9; color: var(--success); border: 1px solid #C8E6C9; }
  .alert.error { background: #FFEBEE; color: var(--error); border: 1px solid #FFCDD2; }

  /* 탭 네비게이션 */
  .tab-nav {
    display: flex;
    gap: 4px;
    margin: 20px 0 24px;
    border-bottom: 2px solid var(--border-strong);
    overflow-x: auto;
    padding-bottom: 2px;
  }
  .tab-btn {
    padding: 11px 16px;
    background: transparent;
    border: none;
    border-bottom: 3px solid transparent;
    font-size: 14.5px;
    font-weight: 700;
    color: var(--stone);
    cursor: pointer;
    white-space: nowrap;
    transition: 0.2s;
  }
  .tab-btn:hover { color: var(--text-dark); }
  .tab-btn.active {
    color: var(--ember);
    border-bottom-color: var(--ember);
  }

  /* 카드 박스 */
  .card {
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 26px;
    margin-bottom: 25px;
    box-shadow: var(--shadow-sm);
  }
  .card h3 {
    font-family: 'S-CoreDream', sans-serif;
    font-size: 19px;
    margin-bottom: 20px;
    color: var(--text-dark);
    border-left: 4px solid var(--ember);
    padding-left: 10px;
    font-weight: 700;
  }

  /* 폼 요소 */
  .form-group { margin-bottom: 16px; }
  .form-group label {
    display: block;
    font-weight: 700;
    font-size: 13.5px;
    margin-bottom: 6px;
    color: var(--text-dark);
  }
  .form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
  }
  @media (max-width: 600px) { .form-row { grid-template-columns: 1fr; } }
  
  input[type="text"], input[type="date"], input[type="password"], input[type="email"], select, textarea {
    width: 100%;
    padding: 11px 13px;
    border: 1px solid var(--border-strong);
    border-radius: 6px;
    font-size: 14.5px;
    background: #FAFAFA;
    font-family: inherit;
    color: var(--text-dark);
  }
  input[type="text"]:focus, select:focus, textarea:focus {
    outline: none;
    border-color: var(--ember);
    background: #fff;
  }
  input[type="file"] {
    display: block;
    width: 100%;
    padding: 10px;
    border: 1px dashed var(--border-strong);
    border-radius: 6px;
    background: var(--paper-dim);
    font-size: 13.5px;
  }
  .btn-submit {
    background: var(--ember);
    color: #fff;
    border: none;
    padding: 13px 24px;
    border-radius: 6px;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    transition: 0.2s;
    display: inline-block;
    width: 100%;
    box-shadow: 0 3px 10px rgba(201,122,61,0.2);
  }
  .btn-submit:hover { background: var(--ember-dark); }
  
  /* 리스트 항목 및 버튼 */
  .item-list { list-style: none; margin-top: 15px; }
  .item-row {
    padding: 16px;
    border-bottom: 1px solid var(--border);
    transition: background .2s;
  }
  .item-row:hover { background: #FAF9F7; }
  .item-row:last-child { border-bottom: none; }
  .item-header-flex {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 14px;
  }
  .item-main { flex: 1; min-width: 0; }
  .item-title { font-weight: 700; font-size: 15.5px; color: var(--text-dark); margin-bottom: 4px; font-family: 'S-CoreDream', sans-serif; }
  .item-sub { font-size: 13px; color: var(--stone); display: flex; flex-wrap: wrap; gap: 10px; }
  .item-badge {
    background: var(--paper-dim);
    color: var(--ember-dark);
    padding: 2px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 700;
  }
  .action-btns {
    display: flex;
    gap: 6px;
  }
  .btn-edit {
    background: #E3F2FD;
    color: #1976D2;
    border: 1px solid #BBDEFB;
    padding: 6px 12px;
    border-radius: 4px;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
  }
  .btn-edit:hover { background: #1976D2; color: #fff; }
  .btn-delete {
    background: #FFEBEE;
    color: var(--error);
    border: 1px solid #FFCDD2;
    padding: 6px 12px;
    border-radius: 4px;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
  }
  .btn-delete:hover { background: var(--error); color: #fff; }

  /* 인라인 수정 박스 */
  .edit-box {
    margin-top: 14px;
    padding: 18px;
    background: var(--paper-dim);
    border-radius: 6px;
    border: 1px solid var(--border-strong);
  }

  /* 갤러리 썸네일 그리드 */
  .gallery-preview-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
    gap: 14px;
    margin-top: 16px;
  }
  .gallery-card-item {
    border: 1px solid var(--border);
    border-radius: 6px;
    overflow: hidden;
    background: #FAFAFA;
    box-shadow: var(--shadow-sm);
  }
  .gallery-card-item img {
    width: 100%;
    height: 110px;
    object-fit: cover;
    display: block;
  }
  .gallery-card-info {
    padding: 10px;
  }
  .gallery-card-title {
    font-size: 13px;
    font-weight: 700;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    margin-bottom: 4px;
  }

  /* 로그인 박스 */
  .login-box {
    max-width: 420px;
    margin: 80px auto;
    background: #fff;
    border: 1px solid var(--border-strong);
    border-radius: 10px;
    padding: 40px 32px;
    box-shadow: var(--shadow-md);
    text-align: center;
  }
  .login-box h2 {
    font-family: 'S-CoreDream', sans-serif;
    font-size: 24px;
    color: var(--text-dark);
    margin-bottom: 8px;
    font-weight: 800;
  }
  .login-box p.desc {
    color: var(--stone);
    font-size: 14px;
    margin-bottom: 24px;
  }
</style>
</head>
<body>

<header class="admin-header">
  <div class="wrap header-flex">
    <div class="brand-title">
      일동성서교회 <span class="badge">통합 관리자 센터</span>
    </div>
    <div class="header-actions">
      <?php if ($is_logged_in): ?>
        <a href="index.php" target="_blank">🌐 홈페이지 보기</a>
        <a href="admin.php?action=logout" style="background:#FFEBEE; color:#C62828; border-color:#FFCDD2;">로그아웃</a>
      <?php else: ?>
        <a href="index.php">홈페이지 바로가기</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<main class="wrap">

<?php if (!$is_logged_in): ?>
  <!-- ===== 로그인 화면 ===== -->
  <div class="login-box">
    <h2>관리자 로그인</h2>
    <p class="desc">일동성서교회 웹사이트 모든 페이지 통합 관리</p>

    <?php if ($msg): ?>
      <div class="alert <?php echo $msg_type; ?>"><?php echo htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <form method="POST" action="admin.php">
      <input type="hidden" name="action" value="login">
      <div class="form-group" style="text-align:left;">
        <label>비밀번호 입력</label>
        <input type="password" name="password" required placeholder="관리자 비밀번호를 입력하세요" autofocus style="width:100%; padding:12px; border:1px solid var(--border-strong); border-radius:6px;">
      </div>
      <button type="submit" class="btn-submit" style="margin-top:10px;">로그인</button>
    </form>
    <div style="margin-top:18px; font-size:12.5px; color:#888;">
      초기 비밀번호: <code>salang3528!</code>
    </div>
  </div>

<?php else: ?>
  <!-- ===== 로그인 완료 후 통합 관리 패널 ===== -->

  <?php if ($msg): ?>
    <div class="alert <?php echo $msg_type; ?>"><?php echo htmlspecialchars($msg) ?></div>
  <?php endif; ?>

  <!-- 상단 요약 통계 -->
  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-label">🎙️ 등록된 말씀 (설교)</div>
      <div class="stat-val"><?php echo count($sermons_list) ?> <span style="font-size:14px;color:var(--stone);font-family:sans-serif;">건</span></div>
    </div>
    <div class="stat-card">
      <div class="stat-label">📢 등록된 교회 소식</div>
      <div class="stat-val"><?php echo count($announcements_list) ?> <span style="font-size:14px;color:var(--stone);font-family:sans-serif;">건</span></div>
    </div>
    <div class="stat-card">
      <div class="stat-label">📸 갤러리 행사 사진</div>
      <div class="stat-val"><?php echo count($gallery_list) ?> <span style="font-size:14px;color:var(--stone);font-family:sans-serif;">장</span></div>
    </div>
    <div class="stat-card">
      <div class="stat-label">⏰ 예배 시간표 항목</div>
      <div class="stat-val"><?php echo isset($worship_data['schedule']['items']) ? count($worship_data['schedule']['items']) : 0 ?> <span style="font-size:14px;color:var(--stone);font-family:sans-serif;">개</span></div>
    </div>
  </div>

  <!-- 전체 페이지 탭 네비게이션 -->
  <div style="background:#E3F2FD; color:#0D47A1; padding:12px 18px; border-radius:6px; margin-bottom:18px; font-size:13.5px; font-weight:600; border:1px solid #BBDEFB;">
    💡 <strong>HTML 태그 직접 적용 가능:</strong> 모든 입력 칸에 <code>&lt;br&gt;</code>(줄바꿈), <code>&lt;strong&gt;</code>(글자 진하게), <code>&lt;span style="color:..."&gt;</code>, <code>&lt;a href="..."&gt;</code>(링크) 등의 HTML 태그를 자유롭게 작성하여 적용하실 수 있습니다!
  </div>

  <div class="tab-nav">
    <button class="tab-btn active" onclick="showTab('index')">🏠 메인 페이지</button>
    <button class="tab-btn" onclick="showTab('about')">🏛️ 교회 소개</button>
    <button class="tab-btn" onclick="showTab('worship')">⏰ 예배 안내</button>
    <button class="tab-btn" onclick="showTab('sermons')">🎙️ 설교/말씀</button>
    <button class="tab-btn" onclick="showTab('announcements')">📢 교회 소식</button>
    <button class="tab-btn" onclick="showTab('gallery')">📸 행사 갤러리</button>
    <button class="tab-btn" onclick="showTab('contact')">🗺️ 오시는 길</button>
    <button class="tab-btn" onclick="showTab('system')">⚙️ 계정 및 데이터 백업</button>
  </div>

  <!-- ================================================================
       TAB 1: 메인 페이지 관리 (index.php)
  ================================================================ -->
  <section id="tab-index" class="tab-content">
    <div class="card">
      <h3>🏠 메인 페이지 (index.php) 설정</h3>
      <form method="POST" action="admin.php" enctype="multipart/form-data">
        <input type="hidden" name="action" value="save_index_page">

        <h4 style="font-size:15px; color:var(--ember); margin-bottom:12px;">1. 히어로 메인 배너</h4>
        <div class="form-group">
          <label>상단 작은 문구 (Eyebrow)</label>
          <input type="text" name="hero_eyebrow" value="<?php echo htmlspecialchars(isset($index_data['hero']['eyebrow']) ? $index_data['hero']['eyebrow'] : '') ?>" placeholder="예: 경기도 포천 일동면 · 복음적 독립교회">
        </div>
        <div class="form-group">
          <label>메인 제목 (HTML 태그 가능, 예: 신령한&lt;br&gt;복을 &lt;em&gt;구하라&lt;/em&gt;)</label>
          <input type="text" name="hero_title" value="<?php echo htmlspecialchars(isset($index_data['hero']['title']) ? $index_data['hero']['title'] : '') ?>">
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>성구 출처</label>
            <input type="text" name="hero_verse" value="<?php echo htmlspecialchars(isset($index_data['hero']['verse_ref']) ? $index_data['hero']['verse_ref'] : '') ?>" placeholder="예: 에베소서 1:3">
          </div>
          <div class="form-group">
            <label>버튼 연결 링크</label>
            <input type="text" name="hero_cta" value="<?php echo htmlspecialchars(isset($index_data['hero']['cta_link']) ? $index_data['hero']['cta_link'] : 'worship.php') ?>">
          </div>
        </div>
        <div class="form-group">
          <label>히어로 설명글</label>
          <textarea name="hero_sub" rows="3"><?php echo htmlspecialchars(isset($index_data['hero']['sub']) ? $index_data['hero']['sub'] : '') ?></textarea>
        </div>

        <hr style="margin:20px 0; border:none; border-top:1px solid var(--border);">

        <h4 style="font-size:15px; color:var(--ember); margin-bottom:12px;">2. 2026년 교회 표어 설정</h4>
        <div class="form-row">
          <div class="form-group">
            <label>표어 연도</label>
            <input type="text" name="motto_year" value="<?php echo htmlspecialchars(isset($index_data['motto']['year']) ? $index_data['motto']['year'] : '2026') ?>">
          </div>
          <div class="form-group">
            <label>표어 제목 (주제)</label>
            <input type="text" name="motto_title" value="<?php echo htmlspecialchars(isset($index_data['motto']['title']) ? $index_data['motto']['title'] : '말씀에 머물고 삶으로 증언하는 교회') ?>">
          </div>
        </div>
        <div class="form-group">
          <label>표어 성구 본문</label>
          <textarea name="motto_verse" rows="3"><?php echo htmlspecialchars(isset($index_data['motto']['verse']) ? $index_data['motto']['verse'] : '그러므로 예수께서 자기를 믿은 유대인들에게 이르시되 너희가 내 말에 거하면 참으로 내 제자가 되고 진리를 알지니 진리를 너희를 자유롭게 하리라') ?></textarea>
        </div>
        <div class="form-group">
          <label>표어 성구 출처 (장/절)</label>
          <input type="text" name="motto_cite" value="<?php echo htmlspecialchars(isset($index_data['motto']['cite']) ? $index_data['motto']['cite'] : '요한복음 8:31~32') ?>">
        </div>
        <div class="form-group">
          <label>표어 배너 이미지 교체 (업로드 시 자동 적용)</label>
          <input type="file" name="motto_image" accept="image/*">
          <?php if (!empty($index_data['motto']['image'])): ?>
            <div style="margin-top:6px; font-size:12px; color:#666;">현재 사용 중인 이미지: <?php echo htmlspecialchars($index_data['motto']['image']); ?></div>
          <?php endif; ?>
        </div>

        <hr style="margin:20px 0; border:none; border-top:1px solid var(--border);">

        <h4 style="font-size:15px; color:var(--ember); margin-bottom:12px;">3. 교회 소개 요약 (About Preview)</h4>
        <div class="form-group">
          <label>소개 요약 제목</label>
          <input type="text" name="about_title" value="<?php echo htmlspecialchars(isset($index_data['about_preview']['title']) ? $index_data['about_preview']['title'] : '') ?>">
        </div>
        <div class="form-group">
          <label>소개 요약 본문</label>
          <textarea name="about_intro" rows="3"><?php echo htmlspecialchars(isset($index_data['about_preview']['intro']) ? $index_data['about_intro'] : (isset($index_data['about_preview']['intro']) ? $index_data['about_preview']['intro'] : '')) ?></textarea>
        </div>

        <hr style="margin:20px 0; border:none; border-top:1px solid var(--border);">

        <h4 style="font-size:15px; color:var(--ember); margin-bottom:12px;">4. 목사님 한 줄 인사말</h4>
        <div class="form-group">
          <label>메인 화면 목사님 메시지</label>
          <textarea name="pastor_quote" rows="3"><?php echo htmlspecialchars(isset($index_data['pastor']['quote']) ? $index_data['pastor']['quote'] : '') ?></textarea>
        </div>

        <button type="submit" class="btn-submit">💾 메인 페이지 & 표어 설정 저장하기</button>
      </form>
    </div>
  </section>

  <!-- ================================================================
       TAB 2: 교회 소개 페이지 관리 (about.php)
  ================================================================ -->
  <section id="tab-about" class="tab-content" style="display:none;">
    <div class="card">
      <h3>🏛️ 교회 소개 페이지 (about.php) 기본 설정</h3>
      <form method="POST" action="admin.php" enctype="multipart/form-data">
        <input type="hidden" name="action" value="save_about_page">

        <h4 style="font-size:15px; color:var(--ember); margin-bottom:12px;">1. 상단 배너</h4>
        <div class="form-row">
          <div class="form-group">
            <label>배너 제목</label>
            <input type="text" name="banner_title" value="<?php echo htmlspecialchars(isset($about_data['banner']['title']) ? $about_data['banner']['title'] : '') ?>">
          </div>
          <div class="form-group">
            <label>배너 서브타이틀</label>
            <input type="text" name="banner_sub" value="<?php echo htmlspecialchars(isset($about_data['banner']['subtitle']) ? $about_data['banner']['subtitle'] : '') ?>">
          </div>
        </div>

        <hr style="margin:20px 0; border:none; border-top:1px solid var(--border);">

        <h4 style="font-size:15px; color:var(--ember); margin-bottom:12px;">2. 비전 & 사명 및 성서대학교회 소개</h4>
        <div class="form-group">
          <label>비전 제목</label>
          <input type="text" name="vision_title" value="<?php echo htmlspecialchars(isset($about_data['vision']['title']) ? $about_data['vision']['title'] : '') ?>">
        </div>
        <div class="form-group">
          <label>비전 소개 본문</label>
          <textarea name="vision_intro" rows="3"><?php echo htmlspecialchars(isset($about_data['vision']['intro']) ? $about_data['vision']['intro'] : '') ?></textarea>
        </div>
        <div class="form-group">
          <label>성서대학교회/성목회 상자 제목</label>
          <input type="text" name="vision_extra_title" value="<?php echo htmlspecialchars(isset($about_data['vision']['extra_title']) ? $about_data['vision']['extra_title'] : '') ?>">
        </div>
        <div class="form-group">
          <label>성서대학교회/성목회 본문</label>
          <textarea name="vision_extra_content" rows="3"><?php echo htmlspecialchars(isset($about_data['vision']['extra_content']) ? $about_data['vision']['extra_content'] : '') ?></textarea>
        </div>

        <hr style="margin:20px 0; border:none; border-top:1px solid var(--border);">

        <h4 style="font-size:15px; color:var(--ember); margin-bottom:12px;">3. 3대 핵심가치 (Pillars)</h4>
        <div style="background:var(--paper-dim); padding:16px; border-radius:6px; margin-bottom:14px;">
          <strong>Ⅰ. 첫 번째 가치:</strong>
          <input type="text" name="pillar1_title" value="<?php echo htmlspecialchars(isset($about_data['pillars'][0]['title']) ? $about_data['pillars'][0]['title'] : '') ?>" style="margin:6px 0;">
          <textarea name="pillar1_content" rows="2"><?php echo htmlspecialchars(isset($about_data['pillars'][0]['content']) ? $about_data['pillars'][0]['content'] : '') ?></textarea>
        </div>

        <div style="background:var(--paper-dim); padding:16px; border-radius:6px; margin-bottom:14px;">
          <strong>Ⅱ. 두 번째 가치:</strong>
          <input type="text" name="pillar2_title" value="<?php echo htmlspecialchars(isset($about_data['pillars'][1]['title']) ? $about_data['pillars'][1]['title'] : '') ?>" style="margin:6px 0;">
          <textarea name="pillar2_content" rows="2"><?php echo htmlspecialchars(isset($about_data['pillars'][1]['content']) ? $about_data['pillars'][1]['content'] : '') ?></textarea>
        </div>

        <div style="background:var(--paper-dim); padding:16px; border-radius:6px; margin-bottom:14px;">
          <strong>Ⅲ. 세 번째 가치:</strong>
          <input type="text" name="pillar3_title" value="<?php echo htmlspecialchars(isset($about_data['pillars'][2]['title']) ? $about_data['pillars'][2]['title'] : '') ?>" style="margin:6px 0;">
          <textarea name="pillar3_content" rows="2"><?php echo htmlspecialchars(isset($about_data['pillars'][2]['content']) ? $about_data['pillars'][2]['content'] : '') ?></textarea>
        </div>

        <hr style="margin:20px 0; border:none; border-top:1px solid var(--border);">

        <h4 style="font-size:15px; color:var(--ember); margin-bottom:12px;">4. 담임목사 소개</h4>
        <div class="form-row">
          <div class="form-group">
            <label>목사님 성함</label>
            <input type="text" name="pastor_name" value="<?php echo htmlspecialchars(isset($about_data['pastor']['name']) ? $about_data['pastor']['name'] : '') ?>">
          </div>
          <div class="form-group">
            <label>직함 (Role)</label>
            <input type="text" name="pastor_role" value="<?php echo htmlspecialchars(isset($about_data['pastor']['role']) ? $about_data['pastor']['role'] : '') ?>">
          </div>
        </div>
        <div class="form-group">
          <label>소속 / 설명 타이틀</label>
          <input type="text" name="pastor_title" value="<?php echo htmlspecialchars(isset($about_data['pastor']['title']) ? $about_data['pastor']['title'] : '') ?>">
        </div>
        <div class="form-group">
          <label>목사님 인삿말 (Quote)</label>
          <textarea name="pastor_quote" rows="2"><?php echo htmlspecialchars(isset($about_data['pastor']['quote']) ? $about_data['pastor']['quote'] : '') ?></textarea>
        </div>
        <div class="form-group">
          <label>목사님 상세 비전 (Bio)</label>
          <textarea name="pastor_bio" rows="3"><?php echo htmlspecialchars(isset($about_data['pastor']['bio']) ? $about_data['pastor']['bio'] : '') ?></textarea>
        </div>
        <div class="form-group">
          <label>목사님 사진 변경 (업로드 시 자동 교체)</label>
          <input type="file" name="pastor_photo" accept="image/*">
          <?php if (!empty($about_data['pastor']['photo'])): ?>
            <div style="margin-top:6px; font-size:12px; color:#666;">현재 사진: <?php echo htmlspecialchars($about_data['pastor']['photo']); ?></div>
          <?php endif; ?>
        </div>

        <hr style="margin:20px 0; border:none; border-top:1px solid var(--border);">

        <h4 style="font-size:15px; color:var(--ember); margin-bottom:12px;">5. 하단 성구</h4>
        <div class="form-group">
          <label>성구 구절</label>
          <textarea name="verse_text" rows="2"><?php echo htmlspecialchars(isset($about_data['verse']['text']) ? $about_data['verse']['text'] : '') ?></textarea>
        </div>
        <div class="form-group">
          <label>성구 출처</label>
          <input type="text" name="verse_cite" value="<?php echo htmlspecialchars(isset($about_data['verse']['cite']) ? $about_data['verse']['cite'] : '') ?>">
        </div>

        <button type="submit" class="btn-submit">💾 교회 소개 기본 정보 저장하기</button>
      </form>
    </div>

    <!-- 교회 연혁 관리 카드 -->
    <div class="card">
      <h3>📜 교회 연혁 (History Timeline) 관리</h3>

      <!-- 연혁 추가 폼 -->
      <form method="POST" action="admin.php" style="background:var(--paper-dim); padding:18px; border-radius:6px; margin-bottom:20px;">
        <input type="hidden" name="action" value="add_history_item">
        <h4 style="font-size:14px; color:var(--ember); margin-bottom:10px;">+ 새 연혁 항목 추가</h4>
        <div class="form-row">
          <div class="form-group">
            <label>연도/일자 (제목)</label>
            <input type="text" name="title" placeholder="예: 1970년 5월 10일 또는 교회 창립" required>
          </div>
          <div class="form-group">
            <label>연혁 상세 내용</label>
            <input type="text" name="content" placeholder="예: 경기도 포천군 일동면에 교회 개척..." required>
          </div>
        </div>
        <button type="submit" class="btn-submit" style="padding:8px 16px; font-size:13.5px; width:auto;">+ 연혁 항목 추가</button>
      </form>

      <!-- 연혁 목록 -->
      <h4 style="font-size:14px; color:var(--text-dark); margin-bottom:10px;">등록된 연혁 목록 (<?php echo isset($about_data['history']) ? count($about_data['history']) : 0; ?>개)</h4>
      <?php if (!empty($about_data['history'])): ?>
        <ul class="item-list">
          <?php foreach ($about_data['history'] as $h_idx => $h_item): ?>
            <li class="item-row">
              <div class="item-header-flex">
                <div class="item-main">
                  <div class="item-title">📌 <?php echo htmlspecialchars(isset($h_item['title']) ? $h_item['title'] : '') ?></div>
                  <div style="font-size:14px; color:#555; margin-top:4px;"><?php echo htmlspecialchars(isset($h_item['content']) ? $h_item['content'] : '') ?></div>
                </div>
                <form method="POST" action="admin.php" onsubmit="return confirm('이 연혁 항목을 삭제하시겠습니까?');">
                  <input type="hidden" name="action" value="delete_history_item">
                  <input type="hidden" name="index" value="<?php echo $h_idx; ?>">
                  <button type="submit" class="btn-delete">🗑️ 삭제</button>
                </form>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p style="color:#888; font-size:13.5px;">등록된 연혁이 없습니다.</p>
      <?php endif; ?>
    </div>
  </section>

  <!-- ================================================================
       TAB 3: 예배 안내 페이지 관리 (worship.php)
  ================================================================ -->
  <section id="tab-worship" class="tab-content" style="display:none;">
    <div class="card">
      <h3>⏰ 예배 안내 페이지 (worship.php) 기본 설정</h3>
      <form method="POST" action="admin.php">
        <input type="hidden" name="action" value="save_worship_page">

        <h4 style="font-size:15px; color:var(--ember); margin-bottom:12px;">1. 상단 배너</h4>
        <div class="form-row">
          <div class="form-group">
            <label>배너 제목</label>
            <input type="text" name="banner_title" value="<?php echo htmlspecialchars(isset($worship_data['banner']['title']) ? $worship_data['banner']['title'] : '') ?>">
          </div>
          <div class="form-group">
            <label>배너 서브타이틀</label>
            <input type="text" name="banner_sub" value="<?php echo htmlspecialchars(isset($worship_data['banner']['subtitle']) ? $worship_data['banner']['subtitle'] : '') ?>">
          </div>
        </div>

        <hr style="margin:20px 0; border:none; border-top:1px solid var(--border);">

        <h4 style="font-size:15px; color:var(--ember); margin-bottom:12px;">2. 예배 시간표 섹션 소개</h4>
        <div class="form-group">
          <label>시간표 섹션 제목</label>
          <input type="text" name="schedule_title" value="<?php echo htmlspecialchars(isset($worship_data['schedule']['title']) ? $worship_data['schedule']['title'] : '') ?>">
        </div>
        <div class="form-group">
          <label>시간표 섹션 설명</label>
          <textarea name="schedule_desc" rows="2"><?php echo htmlspecialchars(isset($worship_data['schedule']['desc']) ? $worship_data['schedule']['desc'] : '') ?></textarea>
        </div>

        <hr style="margin:20px 0; border:none; border-top:1px solid var(--border);">

        <h4 style="font-size:15px; color:var(--ember); margin-bottom:12px;">3. 예배 안내 상세 카드 (3개)</h4>
        <div style="background:var(--paper-dim); padding:14px; border-radius:6px; margin-bottom:12px;">
          <label>카드 #1 제목 / 내용</label>
          <input type="text" name="detail1_title" value="<?php echo htmlspecialchars(isset($worship_data['details'][0]['title']) ? $worship_data['details'][0]['title'] : '') ?>" style="margin:4px 0 8px;">
          <textarea name="detail1_content" rows="2"><?php echo htmlspecialchars(isset($worship_data['details'][0]['content']) ? $worship_data['details'][0]['content'] : '') ?></textarea>
        </div>

        <div style="background:var(--paper-dim); padding:14px; border-radius:6px; margin-bottom:12px;">
          <label>카드 #2 제목 / 내용</label>
          <input type="text" name="detail2_title" value="<?php echo htmlspecialchars(isset($worship_data['details'][1]['title']) ? $worship_data['details'][1]['title'] : '') ?>" style="margin:4px 0 8px;">
          <textarea name="detail2_content" rows="2"><?php echo htmlspecialchars(isset($worship_data['details'][1]['content']) ? $worship_data['details'][1]['content'] : '') ?></textarea>
        </div>

        <div style="background:var(--paper-dim); padding:14px; border-radius:6px; margin-bottom:12px;">
          <label>카드 #3 제목 / 내용</label>
          <input type="text" name="detail3_title" value="<?php echo htmlspecialchars(isset($worship_data['details'][2]['title']) ? $worship_data['details'][2]['title'] : '') ?>" style="margin:4px 0 8px;">
          <textarea name="detail3_content" rows="2"><?php echo htmlspecialchars(isset($worship_data['details'][2]['content']) ? $worship_data['details'][2]['content'] : '') ?></textarea>
        </div>

        <hr style="margin:20px 0; border:none; border-top:1px solid var(--border);">

        <h4 style="font-size:15px; color:var(--ember); margin-bottom:12px;">4. 교육 및 사역 안내</h4>
        <div class="form-group">
          <label>섹션 제목</label>
          <input type="text" name="ministry_title" value="<?php echo htmlspecialchars(isset($worship_data['ministry']['title']) ? $worship_data['ministry']['title'] : '') ?>">
        </div>
        <div class="form-group">
          <label>사역 안내 본문</label>
          <textarea name="ministry_content" rows="2"><?php echo htmlspecialchars(isset($worship_data['ministry']['content']) ? $worship_data['ministry']['content'] : '') ?></textarea>
        </div>
        <div class="form-group">
          <label>문의 전화번호</label>
          <input type="text" name="ministry_contact" value="<?php echo htmlspecialchars(isset($worship_data['ministry']['contact']) ? $worship_data['ministry']['contact'] : '') ?>">
        </div>

        <hr style="margin:20px 0; border:none; border-top:1px solid var(--border);">

        <h4 style="font-size:15px; color:var(--ember); margin-bottom:12px;">5. 하단 성구</h4>
        <div class="form-group">
          <label>성구 구절</label>
          <textarea name="verse_text" rows="2"><?php echo htmlspecialchars(isset($worship_data['verse']['text']) ? $worship_data['verse']['text'] : '') ?></textarea>
        </div>
        <div class="form-group">
          <label>성구 출처</label>
          <input type="text" name="verse_cite" value="<?php echo htmlspecialchars(isset($worship_data['verse']['cite']) ? $worship_data['verse']['cite'] : '') ?>">
        </div>

        <button type="submit" class="btn-submit">💾 예배 안내 기본 정보 저장하기</button>
      </form>
    </div>

    <!-- 예배 시간표 항목 관리 카드 -->
    <div class="card">
      <h3>📅 예배 시간표 항목 목록 관리</h3>

      <!-- 예배 시간표 추가 폼 -->
      <form method="POST" action="admin.php" style="background:var(--paper-dim); padding:18px; border-radius:6px; margin-bottom:20px;">
        <input type="hidden" name="action" value="add_worship_schedule">
        <h4 style="font-size:14px; color:var(--ember); margin-bottom:10px;">+ 새 예배 시간표 추가</h4>
        <div class="form-row">
          <div class="form-group">
            <label>예배 시간</label>
            <input type="text" name="time" placeholder="예: 오전 11:00" required>
          </div>
          <div class="form-group">
            <label>예배명 (라벨)</label>
            <input type="text" name="label" placeholder="예: 주일 오전예배" required>
          </div>
        </div>
        <div class="form-group">
          <label>비고/설명 (태그)</label>
          <input type="text" name="tags" placeholder="예: 주일 · 말씀배움">
        </div>
        <button type="submit" class="btn-submit" style="padding:8px 16px; font-size:13.5px; width:auto;">+ 시간표 항목 추가</button>
      </form>

      <!-- 예배 시간표 목록 -->
      <h4 style="font-size:14px; color:var(--text-dark); margin-bottom:10px;">등록된 예배 시간표 (<?php echo isset($worship_data['schedule']['items']) ? count($worship_data['schedule']['items']) : 0; ?>개)</h4>
      <?php if (!empty($worship_data['schedule']['items'])): ?>
        <ul class="item-list">
          <?php foreach ($worship_data['schedule']['items'] as $s_idx => $s_item): ?>
            <li class="item-row">
              <div class="item-header-flex">
                <div class="item-main">
                  <div class="item-title">⏰ <?php echo htmlspecialchars(isset($s_item['label']) ? $s_item['label'] : '') ?> (<?php echo htmlspecialchars(isset($s_item['time']) ? $s_item['time'] : '') ?>)</div>
                  <div style="font-size:13px; color:#666; margin-top:2px;"><?php echo htmlspecialchars(isset($s_item['tags']) ? $s_item['tags'] : '') ?></div>
                </div>
                <form method="POST" action="admin.php" onsubmit="return confirm('이 시간표 항목을 삭제하시겠습니까?');">
                  <input type="hidden" name="action" value="delete_worship_schedule">
                  <input type="hidden" name="index" value="<?php echo $s_idx; ?>">
                  <button type="submit" class="btn-delete">🗑️ 삭제</button>
                </form>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p style="color:#888; font-size:13.5px;">등록된 시간표 항목이 없습니다.</p>
      <?php endif; ?>
    </div>
  </section>

  <!-- ================================================================
       TAB 4: 설교 / 말씀 관리 (sermons.php)
  ================================================================ -->
  <section id="tab-sermons" class="tab-content" style="display:none;">
    <div class="card">
      <h3>🎙️ 새 설교 말씀 등록</h3>
      <form method="POST" action="admin.php" enctype="multipart/form-data">
        <input type="hidden" name="action" value="add_sermon">
        
        <div class="form-row">
          <div class="form-group">
            <label>예배 구분</label>
            <select name="service">
              <option value="주일 오전예배" selected>주일 오전예배</option>
              <option value="주일 오후예배">주일 오후예배</option>
              <option value="수요 기도회">수요 기도회</option>
              <option value="금요 철야예배">금요 철야예배</option>
              <option value="새벽 기도회">새벽 기도회</option>
              <option value="특별 예배">특별 예배</option>
            </select>
          </div>
          <div class="form-group">
            <label>설교 일자</label>
            <input type="date" name="date" value="<?php echo date('Y-m-d') ?>" required>
          </div>
        </div>

        <div class="form-group">
          <label>설교 제목 *</label>
          <input type="text" name="title" placeholder="예: 하늘에 속한 복을 누리는 삶" required>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>성경 본문</label>
            <input type="text" name="scripture" placeholder="예: 에베소서 1:3-14">
          </div>
          <div class="form-group">
            <label>설교자</label>
            <input type="text" name="speaker" value="표길홍 담임목사">
          </div>
        </div>

        <div class="form-group">
          <label>설교 요약 / 말씀 내용 (선택사항)</label>
          <textarea name="summary" rows="3" placeholder="설교의 핵심 요약이나 묵상 내용을 짧게 입력하세요."></textarea>
        </div>

        <div class="form-group">
          <label>설교 음성 파일 선택 (MP3, M4A 등)</label>
          <input type="file" name="audio_file" accept="audio/*">
        </div>

        <div class="form-group">
          <label>또는 음성 파일 직접 주소/파일명 입력 (선택사항)</label>
          <input type="text" name="audio_url_input" placeholder="예: audio/sermon_2026.mp3 또는 외부링크">
        </div>

        <button type="submit" class="btn-submit">🎙️ 설교 등록하기</button>
      </form>
    </div>

    <!-- 등록된 설교 목록 -->
    <div class="card">
      <h3>등록된 설교 목록 (<?php echo count($sermons_list) ?>개) - 수정 및 삭제</h3>
      <?php if (empty($sermons_list)): ?>
        <p style="color:#888; font-size:14px; text-align:center; padding:20px 0;">아직 등록된 설교가 없습니다.</p>
      <?php else: ?>
        <ul class="item-list">
          <?php foreach ($sermons_list as $s): ?>
            <li class="item-row">
              <div class="item-header-flex">
                <div class="item-main">
                  <div class="item-title"><?php echo htmlspecialchars($s['title']) ?></div>
                  <div class="item-sub">
                    <span class="item-badge"><?php echo htmlspecialchars($s['service']) ?></span>
                    <span>📅 <?php echo htmlspecialchars($s['date']) ?></span>
                    <?php if (!empty($s['scripture'])): ?>
                      <span>📖 <?php echo htmlspecialchars($s['scripture']) ?></span>
                    <?php endif; ?>
                    <span>👤 <?php echo htmlspecialchars(isset($s['speaker']) ? $s['speaker'] : '표길홍 목사') ?></span>
                  </div>
                  <?php if (!empty($s['summary']) || !empty($s['content'])): ?>
                    <p style="font-size:13.5px; color:#555; margin-top:6px; white-space:pre-line;"><?php echo htmlspecialchars(!empty($s['summary']) ? $s['summary'] : $s['content']) ?></p>
                  <?php endif; ?>
                </div>

                <div class="action-btns">
                  <button type="button" class="btn-edit" onclick="toggleEdit('sermon-edit-<?php echo htmlspecialchars($s['id']) ?>')">✏️ 수정</button>
                  <form method="POST" action="admin.php" onsubmit="return confirm('이 설교를 정말 삭제하시겠습니까?');" style="display:inline;">
                    <input type="hidden" name="action" value="delete_sermon">
                    <input type="hidden" name="id" value="<?php echo htmlspecialchars($s['id']) ?>">
                    <button type="submit" class="btn-delete">🗑️ 삭제</button>
                  </form>
                </div>
              </div>

              <?php if (!empty($s['audio'])): ?>
                <div style="margin-top:10px;">
                  <audio controls preload="none" style="width:100%; height:34px;">
                    <source src="<?php echo htmlspecialchars($s['audio']) ?>">
                  </audio>
                </div>
              <?php endif; ?>

              <!-- 인라인 수정 폼 -->
              <div id="sermon-edit-<?php echo htmlspecialchars($s['id']) ?>" class="edit-box" style="display:none;">
                <h4 style="font-size:14px; color:var(--ember); margin-bottom:12px;">✏️ 설교 정보 수정</h4>
                <form method="POST" action="admin.php" enctype="multipart/form-data">
                  <input type="hidden" name="action" value="edit_sermon">
                  <input type="hidden" name="id" value="<?php echo htmlspecialchars($s['id']) ?>">

                  <div class="form-row">
                    <div class="form-group">
                      <label>예배 구분</label>
                      <select name="service">
                        <option value="주일 오전예배" <?php echo ($s['service']==='주일 오전예배')?'selected':'' ?>>주일 오전예배</option>
                        <option value="주일 오후예배" <?php echo ($s['service']==='주일 오후예배')?'selected':'' ?>>주일 오후예배</option>
                        <option value="수요 기도회" <?php echo ($s['service']==='수요 기도회')?'selected':'' ?>>수요 기도회</option>
                        <option value="금요 철야예배" <?php echo ($s['service']==='금요 철야예배')?'selected':'' ?>>금요 철야예배</option>
                        <option value="새벽 기도회" <?php echo ($s['service']==='새벽 기도회')?'selected':'' ?>>새벽 기도회</option>
                        <option value="특별 예배" <?php echo ($s['service']==='특별 예배')?'selected':'' ?>>특별 예배</option>
                      </select>
                    </div>
                    <div class="form-group">
                      <label>설교 일자</label>
                      <input type="date" name="date" value="<?php echo htmlspecialchars($s['date']) ?>" required>
                    </div>
                  </div>

                  <div class="form-group">
                    <label>설교 제목</label>
                    <input type="text" name="title" value="<?php echo htmlspecialchars($s['title']) ?>" required>
                  </div>

                  <div class="form-row">
                    <div class="form-group">
                      <label>성경 본문</label>
                      <input type="text" name="scripture" value="<?php echo htmlspecialchars(isset($s['scripture'])?$s['scripture']:'') ?>">
                    </div>
                    <div class="form-group">
                      <label>설교자</label>
                      <input type="text" name="speaker" value="<?php echo htmlspecialchars(isset($s['speaker'])?$s['speaker']:'표길홍 담임목사') ?>">
                    </div>
                  </div>

                  <div class="form-group">
                    <label>설교 요약 / 말씀 내용</label>
                    <textarea name="summary" rows="3"><?php echo htmlspecialchars(isset($s['summary'])?$s['summary']:(isset($s['content'])?$s['content']:'')) ?></textarea>
                  </div>

                  <div class="form-group">
                    <label>음성 파일 교체 (선택사항)</label>
                    <input type="file" name="audio_file" accept="audio/*">
                  </div>

                  <div class="form-group">
                    <label>음성 주소/파일명 수정</label>
                    <input type="text" name="audio_url_input" value="<?php echo htmlspecialchars(isset($s['audio'])?$s['audio']:'') ?>">
                  </div>

                  <div style="display:flex; gap:10px; margin-top:10px;">
                    <button type="submit" class="btn-submit" style="background:#1976D2;">💾 수정사항 저장</button>
                    <button type="button" class="btn-delete" style="background:#eee; color:#333; border:1px solid #ccc; font-weight:normal;" onclick="toggleEdit('sermon-edit-<?php echo htmlspecialchars($s['id']) ?>')">취소</button>
                  </div>
                </form>
              </div>

            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>

    <!-- 대표 성구 및 주간 말씀 카드 관리 -->
    <div class="card">
      <h3>📖 대표 성구 및 이번 주 말씀 관리</h3>
      <form method="POST" action="admin.php">
        <input type="hidden" name="action" value="update_notices">

        <h4 style="font-size:15px; margin-bottom:12px; color:var(--ember);">1. 상단 대표 성구 (디폴트 성구)</h4>
        <div class="form-group">
          <label>성경 구절 본문</label>
          <textarea name="featured_text" rows="2"><?php echo htmlspecialchars(isset($notices_data['featured_verse']['text']) ? $notices_data['featured_verse']['text'] : '') ?></textarea>
        </div>
        <div class="form-group">
          <label>출처 (성경 장/절)</label>
          <input type="text" name="featured_cite" value="<?php echo htmlspecialchars(isset($notices_data['featured_verse']['cite']) ? $notices_data['featured_verse']['cite'] : '') ?>" placeholder="예: 디모데후서 3:16">
        </div>

        <hr style="margin:20px 0; border:none; border-top:1px solid var(--border);">

        <h4 style="font-size:15px; margin-bottom:12px; color:var(--ember);">2. 이번 주 말씀 (3개 카드)</h4>
        <?php for ($i = 0; $i < 3; $i++): ?>
          <?php
            $item_text = isset($notices_data['weekly_scriptures'][$i]['text']) ? $notices_data['weekly_scriptures'][$i]['text'] : '';
            $item_cite = isset($notices_data['weekly_scriptures'][$i]['cite']) ? $notices_data['weekly_scriptures'][$i]['cite'] : '';
          ?>
          <div style="background:var(--paper-dim); padding:14px; border-radius:6px; margin-bottom:12px;">
            <div class="form-group">
              <label>카드 #<?php echo $i + 1; ?> 구절</label>
              <input type="text" name="scripture_<?php echo $i + 1; ?>_text" value="<?php echo htmlspecialchars($item_text) ?>">
            </div>
            <div class="form-group" style="margin-bottom:0;">
              <label>카드 #<?php echo $i + 1; ?> 출처</label>
              <input type="text" name="scripture_<?php echo $i + 1; ?>_cite" value="<?php echo htmlspecialchars($item_cite) ?>" placeholder="예: 시편 23:1">
            </div>
          </div>
        <?php endfor; ?>

        <button type="submit" class="btn-submit">💾 말씀/성구 저장하기</button>
      </form>
    </div>
  </section>

  <!-- ================================================================
       TAB 5: 교회 소식 / 공지사항 관리 (announcements.json)
  ================================================================ -->
  <section id="tab-announcements" class="tab-content" style="display:none;">
    <div class="card">
      <h3>📢 새 교회 소식 / 공지사항 등록</h3>
      <form method="POST" action="admin.php">
        <input type="hidden" name="action" value="add_announcement">
        
        <div class="form-row">
          <div class="form-group">
            <label>소식 작성일자</label>
            <input type="date" name="date" value="<?php echo date('Y-m-d') ?>" required>
          </div>
          <div class="form-group">
            <label>소식 제목 *</label>
            <input type="text" name="title" placeholder="예: 사택 이전 안내, 한국성서대학 강의 안내 등" required>
          </div>
        </div>

        <div class="form-group">
          <label>소식 상세 내용</label>
          <textarea name="content" rows="4" placeholder="성도님들께 전할 상세한 내용을 입력하세요."></textarea>
        </div>

        <button type="submit" class="btn-submit">📢 교회 소식 등록하기</button>
      </form>
    </div>

    <div class="card">
      <h3>등록된 소식 목록 (<?php echo count($announcements_list) ?>개) - 수정 및 삭제</h3>
      <?php if (empty($announcements_list)): ?>
        <p style="color:#888; font-size:14px; text-align:center; padding:20px 0;">아직 등록된 공지사항이 없습니다.</p>
      <?php else: ?>
        <ul class="item-list">
          <?php foreach ($announcements_list as $ann): ?>
            <li class="item-row">
              <div class="item-header-flex">
                <div class="item-main">
                  <div class="item-title">📢 <?php echo htmlspecialchars($ann['title']) ?></div>
                  <div class="item-sub">
                    <span>📅 <?php echo htmlspecialchars($ann['date']) ?></span>
                  </div>
                  <?php if (!empty($ann['content'])): ?>
                    <p style="font-size:14px; color:#555; margin-top:6px; white-space:pre-line;"><?php echo htmlspecialchars($ann['content']) ?></p>
                  <?php endif; ?>
                </div>

                <div class="action-btns">
                  <button type="button" class="btn-edit" onclick="toggleEdit('ann-edit-<?php echo htmlspecialchars($ann['id']) ?>')">✏️ 수정</button>
                  <form method="POST" action="admin.php" onsubmit="return confirm('이 소식을 삭제하시겠습니까?');" style="display:inline;">
                    <input type="hidden" name="action" value="delete_announcement">
                    <input type="hidden" name="id" value="<?php echo htmlspecialchars($ann['id']) ?>">
                    <button type="submit" class="btn-delete">🗑️ 삭제</button>
                  </form>
                </div>
              </div>

              <!-- 인라인 수정 폼 -->
              <div id="ann-edit-<?php echo htmlspecialchars($ann['id']) ?>" class="edit-box" style="display:none;">
                <h4 style="font-size:14px; color:var(--ember); margin-bottom:12px;">✏️ 소식 내용 수정</h4>
                <form method="POST" action="admin.php">
                  <input type="hidden" name="action" value="edit_announcement">
                  <input type="hidden" name="id" value="<?php echo htmlspecialchars($ann['id']) ?>">

                  <div class="form-row">
                    <div class="form-group">
                      <label>작성일자</label>
                      <input type="date" name="date" value="<?php echo htmlspecialchars($ann['date']) ?>" required>
                    </div>
                    <div class="form-group">
                      <label>소식 제목</label>
                      <input type="text" name="title" value="<?php echo htmlspecialchars($ann['title']) ?>" required>
                    </div>
                  </div>

                  <div class="form-group">
                    <label>소식 내용</label>
                    <textarea name="content" rows="4"><?php echo htmlspecialchars(isset($ann['content'])?$ann['content']:'') ?></textarea>
                  </div>

                  <div style="display:flex; gap:10px; margin-top:10px;">
                    <button type="submit" class="btn-submit" style="background:#1976D2;">💾 수정사항 저장</button>
                    <button type="button" class="btn-delete" style="background:#eee; color:#333; border:1px solid #ccc; font-weight:normal;" onclick="toggleEdit('ann-edit-<?php echo htmlspecialchars($ann['id']) ?>')">취소</button>
                  </div>
                </form>
              </div>

            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </section>

  <!-- ================================================================
       TAB 6: 행사 갤러리 관리 (gallery.php)
  ================================================================ -->
  <section id="tab-gallery" class="tab-content" style="display:none;">
    <div class="card">
      <h3>📸 새 행사 사진 등록 (다중 파일 업로드 지원)</h3>
      <form method="POST" action="admin.php" enctype="multipart/form-data">
        <input type="hidden" name="action" value="add_gallery">
        
        <div class="form-row">
          <div class="form-group">
            <label>사진 그룹 (카테고리)</label>
            <select name="group" id="groupSelect" onchange="toggleCustomGroup(this, 'customGroupWrap')">
              <option value="절기/행사" selected>절기/행사 (부활절, 성탄절 등)</option>
              <option value="주일학교">주일학교 / 학생부 / 청년부</option>
              <option value="성가대/찬양">성가대 / 찬양팀</option>
              <option value="봉사/모임">봉사 / 구역 / 전도</option>
              <option value="일반">일반 / 기타</option>
              <option value="__custom__">✏️ 직접 그룹 이름 입력</option>
            </select>
          </div>

          <div class="form-group" id="customGroupWrap" style="display:none;">
            <label>직접 그룹 이름 입력</label>
            <input type="text" name="custom_group" placeholder="예: 어버이날, 수련회 등">
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>행사 일자 (YYYY-MM-DD)</label>
            <input type="date" name="date" value="<?php echo date('Y-m-d') ?>">
          </div>
          <div class="form-group">
            <label>행사 제목 / 사진 설명</label>
            <input type="text" name="title" placeholder="예: 2026년 어버이날 감사 예배">
          </div>
        </div>

        <div class="form-group">
          <label>사진 파일 선택 (여러 장 동시에 선택 가능 - Ctrl 또는 Shift 키 이용) *</label>
          <input type="file" name="photo_files[]" accept="image/*" multiple required>
        </div>

        <button type="submit" class="btn-submit">📸 사진 등록하기 (다중 업로드)</button>
      </form>
    </div>

    <div class="card">
      <h3>등록된 갤러리 사진 (<?php echo count($gallery_list) ?>장) - 관리 및 수정</h3>
      <?php if (empty($gallery_list)): ?>
        <p style="color:#888; font-size:14px; text-align:center; padding:20px 0;">아직 등록된 사진이 없습니다.</p>
      <?php else: ?>
        <div class="gallery-preview-grid">
          <?php foreach ($gallery_list as $g): ?>
            <?php $grp = isset($g['group']) ? $g['group'] : '절기/행사'; ?>
            <div class="gallery-card-item">
              <img src="images/gallery/<?php echo htmlspecialchars($g['file']) ?>" alt="<?php echo htmlspecialchars(isset($g['title'])?$g['title']:'') ?>">
              <div class="gallery-card-info">
                <span class="item-badge" style="display:inline-block; margin-bottom:4px;"><?php echo htmlspecialchars($grp) ?></span>
                <div class="gallery-card-title"><?php echo htmlspecialchars(isset($g['title']) && $g['title'] !== '' ? $g['title'] : '사진') ?></div>
                <div style="font-size:11px; color:#888; margin-bottom:8px;"><?php echo htmlspecialchars($g['date']) ?></div>
                
                <div style="display:flex; gap:4px;">
                  <button type="button" class="btn-edit" style="flex:1; padding:4px; font-size:11px;" onclick="toggleEdit('gallery-edit-<?php echo htmlspecialchars($g['id']) ?>')">✏️ 수정</button>
                  <form method="POST" action="admin.php" onsubmit="return confirm('이 사진을 삭제하시겠습니까?');" style="flex:1;">
                    <input type="hidden" name="action" value="delete_gallery">
                    <input type="hidden" name="id" value="<?php echo htmlspecialchars($g['id']) ?>">
                    <button type="submit" class="btn-delete" style="width:100%; padding:4px; font-size:11px; text-align:center;">🗑️ 삭제</button>
                  </form>
                </div>
              </div>

              <!-- 갤러리 인라인 수정 폼 -->
              <div id="gallery-edit-<?php echo htmlspecialchars($g['id']) ?>" class="edit-box" style="display:none; margin:10px; font-size:12px;">
                <form method="POST" action="admin.php" enctype="multipart/form-data">
                  <input type="hidden" name="action" value="edit_gallery">
                  <input type="hidden" name="id" value="<?php echo htmlspecialchars($g['id']) ?>">

                  <div class="form-group">
                    <label style="font-size:12px;">그룹 (카테고리)</label>
                    <input type="text" name="group" value="<?php echo htmlspecialchars($grp) ?>" required style="padding:6px; font-size:12px;">
                  </div>

                  <div class="form-group">
                    <label style="font-size:12px;">제목</label>
                    <input type="text" name="title" value="<?php echo htmlspecialchars(isset($g['title'])?$g['title']:'') ?>" style="padding:6px; font-size:12px;">
                  </div>
                  <div class="form-group">
                    <label style="font-size:12px;">일자 (YYYY-MM-DD)</label>
                    <input type="date" name="date" value="<?php echo htmlspecialchars($g['date']) ?>" style="padding:6px; font-size:12px;">
                  </div>
                  <div class="form-group">
                    <label style="font-size:12px;">사진 교체 (선택)</label>
                    <input type="file" name="photo_file" accept="image/*" style="font-size:11px; padding:4px;">
                  </div>
                  <div style="display:flex; gap:5px; margin-top:8px;">
                    <button type="submit" class="btn-submit" style="padding:6px; font-size:12px; background:#1976D2;">저장</button>
                    <button type="button" class="btn-delete" style="padding:6px; font-size:12px; background:#eee; color:#333; border:1px solid #ccc; font-weight:normal;" onclick="toggleEdit('gallery-edit-<?php echo htmlspecialchars($g['id']) ?>')">취소</button>
                  </div>
                </form>
              </div>

            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- ================================================================
       TAB 7: 오시는 길 관리 (contact.php)
  ================================================================ -->
  <section id="tab-contact" class="tab-content" style="display:none;">
    <div class="card">
      <h3>🗺️ 오시는 길 페이지 (contact.php) 설정</h3>
      <form method="POST" action="admin.php">
        <input type="hidden" name="action" value="save_contact_page">

        <h4 style="font-size:15px; color:var(--ember); margin-bottom:12px;">1. 상단 배너</h4>
        <div class="form-row">
          <div class="form-group">
            <label>배너 제목</label>
            <input type="text" name="banner_title" value="<?php echo htmlspecialchars(isset($contact_data['banner']['title']) ? $contact_data['banner']['title'] : '') ?>">
          </div>
          <div class="form-group">
            <label>배너 서브타이틀</label>
            <input type="text" name="banner_sub" value="<?php echo htmlspecialchars(isset($contact_data['banner']['subtitle']) ? $contact_data['banner']['subtitle'] : '') ?>">
          </div>
        </div>

        <hr style="margin:20px 0; border:none; border-top:1px solid var(--border);">

        <h4 style="font-size:15px; color:var(--ember); margin-bottom:12px;">2. 교회 연락처 정보</h4>
        <div class="form-group">
          <label>교회 주소</label>
          <input type="text" name="info_address" value="<?php echo htmlspecialchars(isset($contact_data['info']['address']) ? $contact_data['info']['address'] : '') ?>">
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>전화번호</label>
            <input type="text" name="info_phone" value="<?php echo htmlspecialchars(isset($contact_data['info']['phone']) ? $contact_data['info']['phone'] : '') ?>">
          </div>
          <div class="form-group">
            <label>이메일 주소</label>
            <input type="text" name="info_email" value="<?php echo htmlspecialchars(isset($contact_data['info']['email']) ? $contact_data['info']['email'] : '') ?>">
          </div>
        </div>

        <div class="form-group">
          <label>예배시간 요약 문구 (줄바꿈 가능)</label>
          <textarea name="worship_summary" rows="3"><?php echo htmlspecialchars(isset($contact_data['worship_summary']) ? $contact_data['worship_summary'] : '') ?></textarea>
        </div>

        <hr style="margin:20px 0; border:none; border-top:1px solid var(--border);">

        <h4 style="font-size:15px; color:var(--ember); margin-bottom:12px;">3. 지도 및 문의하기 수신 설정</h4>
        <div class="form-group">
          <label>지도 Embed URL (네이버 지도 / 구글 지도 iframe 주소)</label>
          <input type="text" name="map_url" value="<?php echo htmlspecialchars(isset($contact_data['map_url']) ? $contact_data['map_url'] : '') ?>" placeholder="https://naver.me/... 또는 Google Maps iframe URL">
        </div>
        <div class="form-group">
          <label>문의메일 수신 이메일 주소</label>
          <input type="email" name="email_recipient" value="<?php echo htmlspecialchars(isset($contact_data['email_recipient']) ? $contact_data['email_recipient'] : 'salang3528@gmail.com') ?>">
        </div>

        <button type="submit" class="btn-submit">💾 오시는 길 정보 저장하기</button>
      </form>
    </div>
  </section>

  <!-- ================================================================
       TAB 8: 시스템 & 백업 관리 (system)
  ================================================================ -->
  <section id="tab-system" class="tab-content" style="display:none;">
    <div class="card" style="max-width:650px;">
      <h3>🔐 관리자 비밀번호 변경</h3>
      <form method="POST" action="admin.php">
        <input type="hidden" name="action" value="change_password">
        
        <div class="form-group">
          <label>현재 비밀번호</label>
          <input type="password" name="current_password" required placeholder="현재 비밀번호를 입력하세요">
        </div>

        <div class="form-group">
          <label>새 비밀번호 (4자리 이상)</label>
          <input type="password" name="new_password" required placeholder="새로 사용할 비밀번호를 입력하세요">
        </div>

        <button type="submit" class="btn-submit">🔐 비밀번호 변경하기</button>
      </form>
    </div>

    <div class="card" style="max-width:650px;">
      <h3>💾 전체 데이터 백업 & 복원</h3>
      <p style="font-size:14px; color:var(--stone); margin-bottom:16px;">
        웹사이트의 모든 페이지 데이터(설교, 공지, 갤러리, 소개, 오시는길 등)를 파일로 저장하거나 복원할 수 있습니다.
      </p>

      <div style="background:var(--paper-dim); padding:18px; border-radius:6px; margin-bottom:20px;">
        <h4 style="font-size:14px; color:var(--ember); margin-bottom:8px;">1. 전체 데이터 백업 파일 내보내기</h4>
        <p style="font-size:13px; color:#666; margin-bottom:12px;">현재 웹사이트의 모든 데이터를 하나의 JSON 파일로 다운로드합니다.</p>
        <a href="admin.php?action=export_backup" class="btn-submit" style="display:inline-block; width:auto; padding:10px 20px; text-decoration:none; text-align:center;">📥 백업 파일 다운로드 (.json)</a>
      </div>

      <div style="background:var(--paper-dim); padding:18px; border-radius:6px;">
        <h4 style="font-size:14px; color:var(--ember); margin-bottom:8px;">2. 백업 데이터 파일에서 복원하기</h4>
        <form method="POST" action="admin.php" enctype="multipart/form-data" onsubmit="return confirm('정말로 백업 파일의 데이터로 기존 웹사이트 데이터를 덮어쓰시겠습니까?');">
          <input type="hidden" name="action" value="import_backup">
          <div class="form-group">
            <label>다운로드받았던 백업 JSON 파일 선택</label>
            <input type="file" name="backup_file" accept=".json" required>
          </div>
          <button type="submit" class="btn-submit" style="background:#2E7D32;">📤 백업 데이터 복원하기</button>
        </form>
      </div>
    </div>
  </section>

<?php endif; ?>

</main>

<script>
function showTab(tabId) {
  var contents = document.querySelectorAll('.tab-content');
  for (var i = 0; i < contents.length; i++) {
    contents[i].style.display = 'none';
  }
  var btns = document.querySelectorAll('.tab-btn');
  for (var j = 0; j < btns.length; j++) {
    btns[j].classList.remove('active');
  }

  var target = document.getElementById('tab-' + tabId);
  if (target) target.style.display = 'block';

  for (var k = 0; k < btns.length; k++) {
    if (btns[k].getAttribute('onclick').indexOf(tabId) !== -1) {
      btns[k].classList.add('active');
    }
  }
}

function toggleEdit(id) {
  var el = document.getElementById(id);
  if (el) {
    if (el.style.display === 'none' || el.style.display === '') {
      el.style.display = 'block';
    } else {
      el.style.display = 'none';
    }
  }
}

function toggleCustomGroup(selectEl, customWrapId) {
  var wrap = document.getElementById(customWrapId);
  if (!wrap) return;
  if (selectEl.value === '__custom__') {
    wrap.style.display = 'block';
  } else {
    wrap.style.display = 'none';
  }
}
</script>
</body>
</html>
