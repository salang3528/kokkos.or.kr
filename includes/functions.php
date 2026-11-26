<?php
/**
 * 일동성서교회 홈페이지 공통 함수 (PHP 5.2+ 호환)
 * - 데이터(JSON) 로딩
 * - 관리자(admin.php)가 입력한 HTML을 안전하게 출력
 */

if (!defined('CMS_DATA_DIR')) {
    define('CMS_DATA_DIR', dirname(dirname(__FILE__)) . '/data');
}

/* ------------------------------------------------------------------
 * 1. 데이터 로딩
 * ------------------------------------------------------------------ */

/** data/{$name}.json 을 배열로 읽어온다 (한 번 읽으면 캐시) */
function cms_data($name) {
    static $cache = array();
    if (isset($cache[$name])) return $cache[$name];

    $file = CMS_DATA_DIR . '/' . $name . '.json';
    $data = array();
    if (file_exists($file)) {
        $decoded = json_decode(file_get_contents($file), true);
        if (is_array($decoded)) $data = $decoded;
    }
    $cache[$name] = $data;
    return $data;
}

/**
 * 중첩 배열에서 'hero.title' 같은 점 표기법으로 값을 꺼낸다.
 * 값이 없거나 빈 문자열이면 $default 를 돌려준다.
 */
function cms_get($arr, $path, $default = '') {
    if (!is_array($arr)) return $default;
    $keys = explode('.', $path);
    $cur = $arr;
    foreach ($keys as $k) {
        if (is_array($cur) && isset($cur[$k])) {
            $cur = $cur[$k];
        } else {
            return $default;
        }
    }
    if ($cur === '' || $cur === null) return $default;
    return $cur;
}

/* ------------------------------------------------------------------
 * 2. 출력 헬퍼
 * ------------------------------------------------------------------ */

/** 순수 텍스트 이스케이프 (속성값 · 링크 등) */
function cms_e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

/** 허용 HTML 태그 목록 */
function cms_allowed_tags() {
    return '<p><br><b><strong><i><em><u><s><del><span><small><mark><sup><sub>'
         . '<a><ul><ol><li><dl><dt><dd><h2><h3><h4><h5><h6><blockquote><hr>'
         . '<img><figure><figcaption><div><section><table><thead><tbody><tfoot><tr><th><td><code><pre>';
}

/**
 * 관리자가 입력한 HTML을 안전하게 정리한다.
 *  - 허용 태그 외 제거 (script / iframe / style / form 등 차단)
 *  - on* 이벤트 속성 제거
 *  - javascript: 링크 제거
 */
function cms_clean_html($html) {
    if ($html === null || $html === '') return '';
    $out = (string)$html;

    // script / style 블록은 내용까지 통째로 제거
    $out = preg_replace('#<\s*(script|style)\b[^>]*>.*?<\s*/\s*\1\s*>#is', '', $out);

    // 허용 태그만 남기기
    $out = strip_tags($out, cms_allowed_tags());

    // onclick="" 같은 이벤트 핸들러 제거
    $out = preg_replace('#\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $out);

    // javascript: / vbscript: 링크 무력화
    $out = preg_replace('#(href|src)\s*=\s*(["\'])\s*(javascript|vbscript)\s*:[^"\']*\2#i', '$1=$2#$2', $out);

    return $out;
}

/**
 * 본문 출력용. 관리자가 HTML 태그를 쓰면 그대로 살리고,
 * 태그 없이 줄바꿈만 넣었다면 <br> 로 바꿔준다.
 */
function cms_rich($text) {
    $html = cms_clean_html($text);
    if ($html === '') return '';
    // 블록/줄바꿈 태그가 이미 있으면 nl2br 을 적용하지 않는다 (이중 줄바꿈 방지)
    if (!preg_match('#<\s*(br|p|div|ul|ol|li|table|blockquote|h[2-6]|figure|section)\b#i', $html)) {
        $html = nl2br($html);
    }
    return $html;
}

/** 한 줄짜리 제목용 (줄바꿈 변환 없이 HTML 만 허용) */
function cms_inline($text) {
    return cms_clean_html($text);
}

/** 배열/문자열 어느 쪽이든 안전하게 출력 */
function cms_echo_rich($text) { echo cms_rich($text); }
