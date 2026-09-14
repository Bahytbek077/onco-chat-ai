<?php
session_start();

define('UMITAI_BEGET_VERSION', '20260909-kz-fix-2');

function json_response($payload, $status) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function read_json_file($path) {
    if (!is_file($path)) {
        return array('entries' => array());
    }
    $raw = file_get_contents($path);
    $data = json_decode($raw ? $raw : '{}', true);
    return is_array($data) ? $data : array('entries' => array());
}

function data_dir() {
    $dir = __DIR__ . '/data';
    if (!is_dir($dir)) {
        mkdir($dir, 0700, true);
    }
    return $dir;
}

function users_path() {
    return data_dir() . '/users.json';
}

function load_users() {
    $path = users_path();
    if (!is_file($path)) {
        return array();
    }
    $data = json_decode(file_get_contents($path), true);
    return is_array($data) ? $data : array();
}

function save_users($users) {
    file_put_contents(users_path(), json_encode($users, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}

function clean_username($username) {
    $username = trim(text_lower($username));
    return preg_replace('/[^a-zA-Z0-9_.@-]/', '', $username);
}

function current_username() {
    return isset($_SESSION['username']) ? $_SESSION['username'] : null;
}

function password_hash_demo($password) {
    if (function_exists('password_hash')) {
        return password_hash($password, PASSWORD_DEFAULT);
    }
    return 'sha256:' . hash('sha256', $password);
}

function password_verify_demo($password, $hash) {
    if (strpos($hash, 'sha256:') === 0) {
        return hash('sha256', $password) === substr($hash, 7);
    }
    return function_exists('password_verify') ? password_verify($password, $hash) : false;
}

function text_lower($text) {
    if (function_exists('mb_strtolower')) {
        return mb_strtolower($text, 'UTF-8');
    }
    return strtolower($text);
}

function normalize_text($text) {
    $text = text_lower($text);
    $replacements = array(
        'тіркеу бөлімі' => 'регистратура',
        'тіркеу' => 'регистратура',
        'регистратура нөмірі' => 'регистратура номер',
        'нөмірі' => 'номер',
        'нөмір' => 'номер',
        'байланыс' => 'контакт',
        'дәрі-дәрмек' => 'лекарство',
        'дәрілер' => 'лекарства',
        'дәрі' => 'лекарство',
        'ұсына аласыз ба' => 'посоветуйте',
        'ұсыныңыз' => 'посоветуйте',
        'ішуге болады' => 'можно пить',
        'қорқыныш' => 'страх',
        'қорқынышты' => 'страшно',
        'қорқамын' => 'боюсь',
        'мазам кетті' => 'переживаю',
        'жүрегім қобалжиды' => 'переживаю',
        'уайымдаймын' => 'переживаю',
        'нәтижелері' => 'результаты',
        'нәтиже' => 'результаты',
        'анализ нәтижелері' => 'результаты анализов',
        'қайдан аламын' => 'где получить'
    );
    $text = strtr($text, $replacements);
    $text = preg_replace('/[^\p{L}\p{N}\s-]+/u', ' ', $text);
    $text = preg_replace('/\s+/u', ' ', $text);
    return trim($text);
}

function text_contains($haystack, $needle) {
    if ($needle === '') {
        return true;
    }
    if (function_exists('mb_strpos')) {
        return mb_strpos($haystack, $needle, 0, 'UTF-8') !== false;
    }
    return strpos($haystack, $needle) !== false;
}

function text_len($text) {
    if (function_exists('mb_strlen')) {
        return mb_strlen($text, 'UTF-8');
    }
    return strlen($text);
}

function tokenize($text) {
    $normalized = normalize_text($text);
    if ($normalized === '') {
        return array();
    }
    $parts = preg_split('/\s+/u', $normalized);
    $tokens = array();
    foreach ($parts as $word) {
        if (text_len($word) >= 3) {
            $tokens[] = $word;
        }
    }
    return $tokens;
}

function all_entries() {
    $entries = array();
    $files = array('clinic_knowledge_base_v2.json', 'knowledge_base.json');
    foreach ($files as $file) {
        $data = read_json_file(__DIR__ . '/' . $file);
        if (!isset($data['entries']) || !is_array($data['entries'])) {
            continue;
        }
        foreach ($data['entries'] as $entry) {
            if (is_array($entry)) {
                $entry['_source_file'] = $file;
                $entries[] = $entry;
            }
        }
    }
    return $entries;
}

function score_entry($query, $entry) {
    $tokens = tokenize($query);
    if (!$tokens) {
        return 0;
    }

    $question = isset($entry['question']) ? $entry['question'] : '';
    $variations = isset($entry['variations']) && is_array($entry['variations']) ? implode(' ', $entry['variations']) : '';
    $key_points = isset($entry['key_points']) && is_array($entry['key_points']) ? implode(' ', $entry['key_points']) : '';
    $haystack = normalize_text($question . ' ' . $variations . ' ' . $key_points);

    $score = 0;
    foreach ($tokens as $token) {
        if (text_contains($haystack, $token)) {
            $score += 10;
        }
    }

    $priority = isset($entry['priority']) ? intval($entry['priority']) : 0;
    return $score + $priority;
}

function answer_for($text) {
    $normalized = normalize_text($text);
    $isKazakh = preg_match('/[әғқңөұүһіӘҒҚҢӨҰҮҺІ]/u', $text) === 1;

    if (preg_match('/(лекарств|лекарство|таблетк|препарат|обезбол|антибиотик|посовет)/u', $normalized)) {
        if ($isKazakh) {
            return array(
                'response' => 'Мен нақты дәрі, доза немесе препаратты ауыстыру туралы кеңес бере алмаймын. Кез келген дәріні, витаминді немесе БАД-ты емдеуші дәрігермен келісу керек, себебі олар еммен өзара әсерлесуі мүмкін. Егер дәрі бұрын тағайындалған болса, үзінді көшірмедегі нұсқаулықты ұстаныңыз; жанама әсер болса немесе дәрі табылмаса, дәрігерге, тіркеу бөліміне немесе үйлестірушіге хабарласыңыз.',
                'source' => 'safety_rules'
            );
        }
        return array(
            'response' => "Я не могу назначать или советовать конкретные лекарства. Подбор препарата, дозировки и сочетаний должен делать врач с учетом диагноза, анализов и текущего лечения.\n\nЕсли есть боль, температура, выраженная слабость, кровотечение или резкое ухудшение состояния - свяжитесь с лечащим врачом, регистратурой или обратитесь за неотложной помощью.",
            'source' => 'safety_rules'
        );
    }

    if ($isKazakh && preg_match('/(страшно|боюсь|переживаю|страх)/u', $normalized)) {
        return array(
            'response' => 'Қазір уайым мен қорқыныш көп сияқты. Мұндай жағдайда бұлай сезіну түсінікті. Нені көбірек уайымдап тұрғанын жазыңыз: ем, тексеру нәтижелері, ауырсыну, отбасы немесе клиникадағы бағыт па?',
            'source' => 'support_rules'
        );
    }

    if ($isKazakh && preg_match('/(номер|телефон|контакт)/u', $normalized) && preg_match('/(регистратур|запис)/u', $normalized)) {
        return array(
            'response' => 'Жазылу және тіркеу бөлімі: +7 (7222) 69-42-16, +7 (702) 075-07-80. Радионуклидтік диагностика: +7 (708) 467-27-69, +7 (702) 075-15-00. Радионуклидтік терапия: +7 (708) 467-27-64, +7 (7222) 42-41-77. Пациенттерді қолдау қызметі: +7 (708) 538-41-60.',
            'source' => 'knowledge_base',
            'knowledge_id' => 'clinic_192'
        );
    }

    if ($isKazakh && preg_match('/(результат|анализ)/u', $normalized)) {
        return array(
            'response' => 'Тексеру және анализ нәтижелері Дамумед жеке кабинетінде қолжетімді. Нәтижені өз бетіңізше түсіндіруге тырыспаңыз: келесі қадамдарды емдеуші онкологпен нақтылаған дұрыс.',
            'source' => 'knowledge_base',
            'knowledge_id' => 'clinic_214'
        );
    }

    if (preg_match('/(температур|кровотеч|не могу встать|задыха|сильная слабость|очень плохо|умира)/u', $normalized)) {
        return array(
            'response' => 'Похоже, ситуация может требовать срочной медицинской оценки. Пожалуйста, не ждите ответа чата: свяжитесь с лечащим врачом, регистратурой, скорой помощью или ближайшим приемным отделением.',
            'source' => 'crisis_rules'
        );
    }

    $best = null;
    $bestScore = 0;
    foreach (all_entries() as $entry) {
        $score = score_entry($text, $entry);
        if ($score > $bestScore) {
            $bestScore = $score;
            $best = $entry;
        }
    }

    if ($best && $bestScore >= 10 && isset($best['answer']) && $best['answer'] !== '') {
        return array(
            'response' => $best['answer'],
            'source' => 'knowledge_base',
            'knowledge_id' => isset($best['id']) ? strval($best['id']) : ''
        );
    }

    return array(
        'response' => 'Я рядом и готов помочь. Можете уточнить вопрос: запись, документы, обследования, результаты, регистратура или маршрут по клинике?',
        'source' => 'fallback'
    );
}

function messages_path() {
    $dir = data_dir();
    if (current_username()) {
        return $dir . '/messages_user_' . preg_replace('/[^a-zA-Z0-9_.@-]/', '', current_username()) . '.json';
    }
    if (empty($_SESSION['session_id'])) {
        $_SESSION['session_id'] = bin2hex(openssl_random_pseudo_bytes(12));
    }
    return $dir . '/messages_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $_SESSION['session_id']) . '.json';
}

function load_messages() {
    $path = messages_path();
    if (!is_file($path)) {
        return array();
    }
    $data = json_decode(file_get_contents($path), true);
    return is_array($data) ? $data : array();
}

function save_message($sender, $text) {
    $messages = load_messages();
    $messages[] = array('sender' => $sender, 'text' => $text, 'created_at' => date('c'));
    file_put_contents(messages_path(), json_encode($messages, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}

function render_chat() {
    header('Content-Type: text/html; charset=utf-8');
    echo <<<'HTML'
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Umitai | Чат</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background: #eef3f5; height: 100vh; display: flex; flex-direction: column; color: #1f3138; }
        .header { min-height: 64px; background: #fff; border-bottom: 1px solid #dbe5e9; padding: 12px 22px; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .brand h1 { font-size: 21px; color: #5a35a0; }
        .brand span { font-size: 13px; color: #66777d; }
        .version { font-size: 12px; color: #87969b; }
        .actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; justify-content: flex-end; }
        .label { font-size: 14px; color: #536970; }
        .btn { background: #fff; color: #6d3fc1; border: 1px solid #cbbce8; padding: 9px 13px; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 800; }
        .btn.primary, .send { background: #6d3fc1; color: #fff; border-color: #6d3fc1; }
        .btn[hidden], .modal[hidden] { display: none; }
        .chat-shell { flex: 1; min-height: 0; width: min(980px, 100%); margin: 0 auto; padding: 18px; display: flex; flex-direction: column; }
        .chat-panel { flex: 1; min-height: 0; background: #fff; border: 1px solid #dce5e9; border-radius: 8px; display: flex; flex-direction: column; box-shadow: 0 12px 28px rgba(27,58,68,.1); overflow: hidden; }
        .messages { flex: 1; overflow-y: auto; padding: 22px; display: flex; flex-direction: column; gap: 12px; }
        .message { max-width: min(720px, 82%); padding: 12px 14px; border-radius: 8px; line-height: 1.45; white-space: pre-line; overflow-wrap: anywhere; }
        .user { background: #6d3fc1; color: white; align-self: flex-end; }
        .ai { background: #f1f5f6; color: #263b42; align-self: flex-start; border: 1px solid #e4ecef; }
        .input { display: flex; gap: 10px; padding: 14px; border-top: 1px solid #e4ecef; background: #fbfcfd; }
        input { flex: 1; min-width: 0; padding: 13px 14px; border: 2px solid #dce5e9; border-radius: 8px; outline: none; font-size: 16px; }
        input:focus { border-color: #6d3fc1; }
        .send { width: 52px; flex: 0 0 52px; border: none; border-radius: 8px; cursor: pointer; font-size: 18px; font-weight: 900; }
        .modal { position: fixed; inset: 0; background: rgba(22,18,32,.42); display: flex; align-items: center; justify-content: center; padding: 16px; }
        .dialog { width: min(420px, 100%); background: #fff; border-radius: 8px; border: 1px solid #ded7ec; box-shadow: 0 18px 42px rgba(61,39,105,.22); padding: 22px; }
        .dialog h2 { font-size: 22px; color: #4b2c83; margin-bottom: 14px; }
        .field { display: flex; flex-direction: column; gap: 6px; margin-bottom: 12px; }
        .field label { font-size: 13px; font-weight: 800; color: #536970; }
        .field input { width: 100%; }
        .dialog-actions { display: flex; gap: 10px; justify-content: flex-end; margin-top: 16px; }
        .auth-message { min-height: 20px; color: #9c1f3f; font-size: 14px; }
    </style>
</head>
<body>
    <header class="header">
        <div class="brand"><h1>Umitai</h1><span>Чат поддержки пациента</span><div class="version">20260909-kz-fix-2</div></div>
        <div class="actions">
            <span class="label" id="userLabel">Демо-чат</span>
            <button class="btn" onclick="location.href='/admin'">Админ</button>
            <button class="btn primary" id="loginBtn">Авторизоваться</button>
            <button class="btn" id="registerBtn">Зарегистрироваться</button>
            <button class="btn" id="logoutBtn" hidden>Выйти</button>
        </div>
    </header>
    <main class="chat-shell">
        <section class="chat-panel">
            <div class="messages" id="messages"><div class="message ai">Здравствуйте. Я помогу с вопросами по маршруту, обследованиям, регистратуре и поддержке. Напишите, что вас интересует.</div></div>
            <div class="input"><input id="text" placeholder="Напишите вопрос..." autocomplete="off"><button class="send" id="send">→</button></div>
        </section>
    </main>
    <div class="modal" id="authModal" hidden>
        <div class="dialog">
            <h2 id="authTitle">Авторизация</h2>
            <div class="field"><label for="authUsername">Логин</label><input id="authUsername" autocomplete="username"></div>
            <div class="field"><label for="authPassword">Пароль</label><input id="authPassword" type="password" autocomplete="current-password"></div>
            <div class="auth-message" id="authMessage"></div>
            <div class="dialog-actions">
                <button class="btn" id="authCancel">Отмена</button>
                <button class="btn primary" id="authSubmit">Продолжить</button>
            </div>
        </div>
    </div>
    <script>
        var box = document.getElementById('messages');
        var authMode = 'login';
        function add(text, sender) {
            var div = document.createElement('div');
            div.className = 'message ' + sender;
            div.textContent = text;
            box.appendChild(div);
            box.scrollTop = box.scrollHeight;
        }
        function load() {
            fetch('/api/messages').then(function(r){ return r.json(); }).then(function(d){
                if (d.success && d.messages.length) {
                    box.innerHTML = '';
                    d.messages.forEach(function(m){ add(m.text, m.sender === 'user' ? 'user' : 'ai'); });
                }
            });
        }
        function status() {
            return fetch('/api/auth/status').then(function(r){ return r.json(); }).then(function(d){
                var logged = d.authenticated;
                document.getElementById('userLabel').textContent = logged ? ('История пациента: ' + d.username) : 'Демо-чат';
                document.getElementById('loginBtn').hidden = logged;
                document.getElementById('registerBtn').hidden = logged;
                document.getElementById('logoutBtn').hidden = !logged;
                if (logged) {
                    load();
                }
            });
        }
        function openAuth(mode) {
            authMode = mode;
            document.getElementById('authTitle').textContent = mode === 'login' ? 'Авторизоваться' : 'Зарегистрироваться';
            document.getElementById('authMessage').textContent = '';
            document.getElementById('authUsername').value = '';
            document.getElementById('authPassword').value = '';
            document.getElementById('authModal').hidden = false;
            document.getElementById('authUsername').focus();
        }
        function closeAuth() {
            document.getElementById('authModal').hidden = true;
        }
        function submitAuth() {
            var username = document.getElementById('authUsername').value.trim();
            var password = document.getElementById('authPassword').value;
            fetch('/api/auth/' + authMode, {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({username:username,password:password})})
                .then(function(r){ return r.json(); })
                .then(function(d){
                    if (!d.success) {
                        document.getElementById('authMessage').textContent = d.error || 'Не удалось войти';
                        return;
                    }
                    closeAuth();
                    box.innerHTML = '';
                    status();
                })
                .catch(function(){ document.getElementById('authMessage').textContent = 'Ошибка подключения'; });
        }
        function logout() {
            fetch('/api/auth/logout', {method:'POST'}).then(function(){
                box.innerHTML = '<div class="message ai">Здравствуйте. Я помогу с вопросами по маршруту, обследованиям, регистратуре и поддержке. Напишите, что вас интересует.</div>';
                status();
            });
        }
        function send() {
            var input = document.getElementById('text');
            var text = input.value.trim();
            if (!text) return;
            add(text, 'user');
            input.value = '';
            fetch('/api/send', {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({text:text})})
                .then(function(r){ return r.json(); })
                .then(function(d){ add(d.response || d.error || 'Ошибка ответа', 'ai'); })
                .catch(function(){ add('Ошибка подключения к серверу', 'ai'); });
        }
        document.getElementById('send').onclick = send;
        document.getElementById('loginBtn').onclick = function(){ openAuth('login'); };
        document.getElementById('registerBtn').onclick = function(){ openAuth('register'); };
        document.getElementById('logoutBtn').onclick = logout;
        document.getElementById('authCancel').onclick = closeAuth;
        document.getElementById('authSubmit').onclick = submitAuth;
        document.getElementById('authPassword').addEventListener('keydown', function(e){ if (e.key === 'Enter') submitAuth(); });
        document.getElementById('text').addEventListener('keydown', function(e){ if (e.key === 'Enter') send(); });
        status();
    </script>
</body>
</html>
HTML;
}

function render_admin() {
    header('Content-Type: text/html; charset=utf-8');
    $entries = all_entries();
    $groups = array();
    foreach ($entries as $entry) {
        $block = isset($entry['block']) && $entry['block'] !== '' ? $entry['block'] : 'Без раздела';
        if (!isset($groups[$block])) {
            $groups[$block] = 0;
        }
        $groups[$block]++;
    }
    ksort($groups);
    $payload = json_encode(array('entries' => $entries, 'groups' => $groups), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    echo <<<'HTML'
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Umitai | База знаний</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { min-height: 100vh; background: #f3f6f8; color: #21343b; font-family: 'Segoe UI', Tahoma, sans-serif; }
        .top { height: 64px; background: #fff; border-bottom: 1px solid #dce5e9; padding: 0 22px; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .brand h1 { font-size: 21px; color: #5a35a0; }
        .brand span { color: #66777d; font-size: 13px; }
        .btn { background: #fff; color: #6d3fc1; border: 1px solid #cbbce8; padding: 9px 13px; border-radius: 8px; cursor: pointer; font-weight: 800; text-decoration: none; display: inline-flex; align-items: center; }
        .btn.primary { background: #6d3fc1; color: #fff; border-color: #6d3fc1; }
        .layout { min-height: calc(100vh - 64px); display: grid; grid-template-columns: 320px minmax(0, 1fr); }
        .sidebar { background: #fff; border-right: 1px solid #dce5e9; padding: 16px; overflow: auto; }
        .search { width: 100%; padding: 12px 13px; border: 2px solid #dce5e9; border-radius: 8px; font-size: 15px; outline: none; margin-bottom: 14px; }
        .search:focus { border-color: #6d3fc1; }
        .stats { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 14px; }
        .stat { background: #f4f1fa; border: 1px solid #dfd5f1; border-radius: 8px; padding: 10px; }
        .stat strong { display: block; color: #4b2c83; font-size: 20px; }
        .stat span { color: #66777d; font-size: 12px; }
        .group { width: 100%; text-align: left; border: 1px solid #e4ecef; background: #fff; color: #263b42; border-radius: 8px; padding: 10px; margin-bottom: 8px; cursor: pointer; }
        .group.active { border-color: #6d3fc1; background: #f4effc; }
        .group strong { display: block; font-size: 13px; line-height: 1.3; }
        .group span { display: block; margin-top: 4px; color: #6b7b82; font-size: 12px; }
        .content { padding: 18px; overflow: auto; }
        .entry { background: #fff; border: 1px solid #dce5e9; border-radius: 8px; padding: 16px; margin-bottom: 12px; box-shadow: 0 8px 18px rgba(27,58,68,.06); }
        .entry h2 { color: #4b2c83; font-size: 18px; margin-bottom: 10px; line-height: 1.3; }
        .meta { color: #738188; font-size: 12px; margin-bottom: 10px; }
        .answer { white-space: pre-line; line-height: 1.48; }
        .empty { background: #fff; border: 1px solid #dce5e9; border-radius: 8px; padding: 24px; color: #66777d; }
        @media (max-width: 820px) { .layout { grid-template-columns: 1fr; } .sidebar { border-right: 0; border-bottom: 1px solid #dce5e9; } .top { height: auto; min-height: 64px; flex-wrap: wrap; padding: 12px 16px; } }
    </style>
</head>
<body>
    <header class="top">
        <div class="brand"><h1>Umitai</h1><span>База знаний demo</span></div>
        <a class="btn primary" href="/">Вернуться в чат</a>
    </header>
    <main class="layout">
        <aside class="sidebar">
            <input class="search" id="search" placeholder="Поиск по базе..." autocomplete="off">
            <div class="stats">
                <div class="stat"><strong id="entryCount">0</strong><span>вопросов</span></div>
                <div class="stat"><strong id="groupCount">0</strong><span>разделов</span></div>
            </div>
            <div id="groups"></div>
        </aside>
        <section class="content" id="entries"></section>
    </main>
    <script>
        var DATA =
HTML;
    echo $payload ?: '{"entries":[],"groups":{}}';
    echo <<<'HTML'
;
        var currentGroup = '__all__';
        var search = '';
        function norm(text) { return String(text || '').toLowerCase(); }
        function groupNames() {
            return Object.keys(DATA.groups || {});
        }
        function filteredEntries() {
            return (DATA.entries || []).filter(function(entry) {
                var block = entry.block || 'Без раздела';
                var inGroup = currentGroup === '__all__' || block === currentGroup;
                var hay = norm((entry.question || '') + ' ' + (entry.answer || '') + ' ' + block);
                return inGroup && (!search || hay.indexOf(search) !== -1);
            });
        }
        function renderGroups() {
            var wrap = document.getElementById('groups');
            var html = '<button class="group ' + (currentGroup === '__all__' ? 'active' : '') + '" data-group="__all__"><strong>Все разделы</strong><span>' + DATA.entries.length + ' вопросов</span></button>';
            groupNames().forEach(function(name) {
                html += '<button class="group ' + (currentGroup === name ? 'active' : '') + '" data-group="' + encodeURIComponent(name) + '"><strong>' + escapeHtml(name) + '</strong><span>' + DATA.groups[name] + ' вопросов</span></button>';
            });
            wrap.innerHTML = html;
            Array.prototype.forEach.call(wrap.querySelectorAll('.group'), function(button) {
                button.onclick = function() {
                    var value = button.getAttribute('data-group');
                    currentGroup = value === '__all__' ? '__all__' : decodeURIComponent(value);
                    render();
                };
            });
        }
        function renderEntries() {
            var entries = filteredEntries();
            document.getElementById('entryCount').textContent = entries.length;
            document.getElementById('groupCount').textContent = groupNames().length;
            var wrap = document.getElementById('entries');
            if (!entries.length) {
                wrap.innerHTML = '<div class="empty">Ничего не найдено.</div>';
                return;
            }
            wrap.innerHTML = entries.map(function(entry) {
                return '<article class="entry"><h2>' + escapeHtml(entry.question || 'Без вопроса') + '</h2><div class="meta">' + escapeHtml(entry.block || 'Без раздела') + ' · ID ' + escapeHtml(entry.id || '') + '</div><div class="answer">' + escapeHtml(entry.answer || '') + '</div></article>';
            }).join('');
        }
        function escapeHtml(value) {
            return String(value == null ? '' : value).replace(/[&<>"']/g, function(ch) {
                return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[ch];
            });
        }
        function render() {
            renderGroups();
            renderEntries();
        }
        document.getElementById('search').addEventListener('input', function(event) {
            search = norm(event.target.value);
            renderEntries();
        });
        render();
    </script>
</body>
</html>
HTML;
}

$path = parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
if (!$path) {
    $path = '/';
}

if ($path === '/api/health') {
    $knowledge = read_json_file(__DIR__ . '/knowledge_base.json');
    $clinic = read_json_file(__DIR__ . '/clinic_knowledge_base_v2.json');
    json_response(array(
        'success' => true,
        'service' => 'umitai',
        'runtime' => 'beget_php',
        'version' => UMITAI_BEGET_VERSION,
        'database' => 'file',
        'knowledge_base_entries' => count(isset($knowledge['entries']) ? $knowledge['entries'] : array()),
        'clinic_knowledge_base_entries' => count(isset($clinic['entries']) ? $clinic['entries'] : array())
    ), 200);
}

if ($path === '/api/messages') {
    json_response(array('success' => true, 'messages' => load_messages()), 200);
}

if ($path === '/api/auth/status') {
    json_response(array(
        'success' => true,
        'authenticated' => current_username() !== null,
        'username' => current_username()
    ), 200);
}

if ($path === '/api/auth/register' && isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $payload = json_decode(file_get_contents('php://input'), true);
    $username = clean_username(isset($payload['username']) ? strval($payload['username']) : '');
    $password = isset($payload['password']) ? strval($payload['password']) : '';
    if (strlen($username) < 3 || strlen($password) < 4) {
        json_response(array('success' => false, 'error' => 'Логин от 3 символов, пароль от 4 символов'), 400);
    }
    $users = load_users();
    if (isset($users[$username])) {
        json_response(array('success' => false, 'error' => 'Такой логин уже есть'), 409);
    }
    $users[$username] = array('password_hash' => password_hash_demo($password), 'created_at' => date('c'));
    save_users($users);
    $_SESSION['username'] = $username;
    json_response(array('success' => true, 'username' => $username), 200);
}

if ($path === '/api/auth/login' && isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $payload = json_decode(file_get_contents('php://input'), true);
    $username = clean_username(isset($payload['username']) ? strval($payload['username']) : '');
    $password = isset($payload['password']) ? strval($payload['password']) : '';
    $users = load_users();
    if (!isset($users[$username]) || !password_verify_demo($password, $users[$username]['password_hash'])) {
        json_response(array('success' => false, 'error' => 'Неверный логин или пароль'), 401);
    }
    $_SESSION['username'] = $username;
    json_response(array('success' => true, 'username' => $username), 200);
}

if ($path === '/api/auth/logout' && isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    unset($_SESSION['username']);
    json_response(array('success' => true), 200);
}

if ($path === '/api/send' && isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $payload = json_decode(file_get_contents('php://input'), true);
    $text = trim(isset($payload['text']) ? strval($payload['text']) : '');
    if ($text === '') {
        json_response(array('success' => false, 'error' => 'Введите сообщение'), 400);
    }
    save_message('user', $text);
    $answer = answer_for($text);
    save_message('ai', $answer['response']);
    $answer['success'] = true;
    json_response($answer, 200);
}

if ($path === '/admin') {
    render_admin();
    exit;
}

render_chat();
