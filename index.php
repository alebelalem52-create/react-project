<?php
declare(strict_types=1);
session_start();

/**
 * ---------------------------------------------------------
 * 1. CONFIGURATION & PORTFOLIO DATA
 * ---------------------------------------------------------
 */
$config = [
    'owner_name'      => 'Alebel Alem',
    'owner_email'     => 'alebelalem12@gmail.com',
    'send_email'      => false, // Set to true on a live server with mail/SMTP configured
    'storage_file'    => __DIR__ . '/data/messages.json',
    'rate_limit_sec'  => 30,    // Minimum seconds between submissions per session
];

// Central project repository (used on both Home and Projects pages)
// Tip: Later, you can replace this array with a MySQL PDO query.
$projects = [
    [
        'badge'       => 'CLASS PROJECT · 2019',
        'title'       => 'Bots for different purposes',
        'description' => 'I built this Bot to master HTML and CSS, and I am advancing it with JavaScript for interactivity and PHP & MySQL for backend functionality.',
        'tags'        => ['HTML', 'CSS', 'JavaScript', 'PHP'],
        'image'       => 'projects.jpg',
        'image_alt'   => 'Screenshot of Bots project',
        'art_class'   => 'art-one',
        'link'        => 'index.php?page=projects',
        'link_text'   => 'View project ↗',
        'featured'    => true,
    ],
    [
        'badge'       => 'PROJECT 02 · WEB APP',
        'title'       => 'Interactive Portfolio & Backend',
        'description' => 'A responsive multi-page portfolio featuring dark/light theme persistence, dynamic routing, and a secure PHP contact & feedback handler.',
        'tags'        => ['JavaScript', 'PHP', 'Responsive CSS'],
        'image'       => '',
        'image_alt'   => '',
        'art_class'   => 'art-two',
        'link'        => 'https://github.com/alebelalem52-create',
        'link_text'   => 'Source on GitHub ↗',
        'featured'    => true,
    ],
    [
        'badge'       => 'PROJECT 03 · EXPERIMENT',
        'title'       => 'UI & Component Lab',
        'description' => 'Exploring accessible form controls, React state patterns, and lightweight CSS grid systems.',
        'tags'        => ['React', 'CSS Grid', 'UI/UX'],
        'image'       => '',
        'image_alt'   => '',
        'art_class'   => 'art-three',
        'link'        => 'https://github.com/alebelalem52-create',
        'link_text'   => 'Explore code ↗',
        'featured'    => false,
    ],
];

/**
 * ---------------------------------------------------------
 * 2. SECURITY HELPERS (CSRF, Escaping, Storage)
 * ---------------------------------------------------------
 */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function saveMessage(string $filePath, array $entry): bool
{
    $dir = dirname($filePath);
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return false;
    }

    $existing = [];
    if (file_exists($filePath)) {
        $raw = file_get_contents($filePath);
        $decoded = json_decode($raw ?: '[]', true);
        if (is_array($decoded)) {
            $existing = $decoded;
        }
    }

    $existing[] = $entry;
    return file_put_contents(
        $filePath,
        json_encode($existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        LOCK_EX
    ) !== false;
}

/**
 * ---------------------------------------------------------
 * 3. ROUTING & FORM SUBMISSION HANDLER
 * ---------------------------------------------------------
 */
$allowedPages = [
    'home'     => 'index.html',
    'about'    => 'about.html',
    'projects' => 'projects.html',
    'contact'  => 'contact.html',
];

$page = strtolower(trim((string)($_GET['page'] ?? 'home')));
if (!array_key_exists($page, $allowedPages)) {
    http_response_code(404);
    $page = 'home';
}

$errors = [];
$old = ['name' => '', 'email' => '', 'subject' => 'Project Inquiry', 'message' => ''];
$flashSuccess = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $page === 'contact') {
    $token    = (string)($_POST['csrf_token'] ?? '');
    $honeypot = trim((string)($_POST['website'] ?? '')); // Hidden anti-spam field

    $old['name']    = trim((string)($_POST['name'] ?? ''));
    $old['email']   = trim((string)($_POST['email'] ?? ''));
    $old['subject'] = trim((string)($_POST['subject'] ?? 'General Feedback'));
    $old['message'] = trim((string)($_POST['message'] ?? ''));

    // 1. CSRF check
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $errors[] = 'Invalid security token. Please refresh the page and try again.';
    }

    // 2. Bot honeypot check
    if ($honeypot !== '') {
        $errors[] = 'Spam submission blocked.';
    }

    // 3. Rate limiting check
    $lastSubmit = (int)($_SESSION['last_contact_submit'] ?? 0);
    if (time() - $lastSubmit < $config['rate_limit_sec']) {
        $wait = $config['rate_limit_sec'] - (time() - $lastSubmit);
        $errors[] = "Please wait {$wait} seconds before sending another message.";
    }

    // 4. Field validation
    if (mb_strlen($old['name']) < 2 || mb_strlen($old['name']) > 80) {
        $errors[] = 'Please enter your name (2–80 characters).';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (mb_strlen($old['message']) < 10 || mb_strlen($old['message']) > 2000) {
        $errors[] = 'Your message must be between 10 and 2,000 characters.';
    }

    // 5. Process valid submission (Post/Redirect/Get pattern)
    if (empty($errors)) {
        $record = [
            'id'         => uniqid('msg_', true),
            'created_at' => date('c'),
            'ip'         => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'name'       => $old['name'],
            'email'      => $old['email'],
            'subject'    => $old['subject'],
            'message'    => $old['message'],
        ];

        $saved = saveMessage($config['storage_file'], $record);

        if ($config['send_email']) {
            $mailSubject = "[Portfolio] {$old['subject']} from {$old['name']}";
            $mailBody    = "Name: {$old['name']}\nEmail: {$old['email']}\n\n{$old['message']}";
            $headers     = "From: noreply@" . ($_SERVER['HTTP_HOST'] ?? 'localhost') . "\r\n"
                         . "Reply-To: {$old['email']}\r\n";
            @mail($config['owner_email'], $mailSubject, $mailBody, $headers);
        }

        if ($saved) {
            $_SESSION['last_contact_submit'] = time();
            $_SESSION['flash_success'] = 'Thank you, ' . e($old['name']) . '! Your message has been received.';
            header('Location: index.php?page=contact#contact-form');
            exit;
        }

        $errors[] = 'Could not save your message on the server. Check folder permissions.';
    }
}

/**
 * ---------------------------------------------------------
 * 4. HTML RENDERING & ENHANCEMENT HELPERS
 * ---------------------------------------------------------
 */
// function renderProjectCards(array $projects, bool $onlyFeatured = false): string
// {
//     $html = '';
//     foreach ($projects as $proj) {
//         if ($onlyFeatured && empty($proj['featured'])) {
//             continue;
//         }

//         $media = !empty($proj['image'])
//             ? '<img src="' . e($proj['image']) . '" alt="' . e($proj['image_alt'] ?: $proj['title']) . '">'
//             : '<div class="project-art ' . e($proj['art_class']) . '" aria-hidden="true"></div>';

//         $tagsHtml = '';
//         if (!empty($proj['tags'])) {
//             $chips = array_map(static fn(string $tag): string => '<span>' . e($tag) . '</span>', $proj['tags']);
//             $tagsHtml = '<div class="chips">' . implode('', $chips) . '</div>';
//         }

//         $linkHtml = !empty($proj['link'])
//             ? '<a class="text-link" href="' . e($proj['link']) . '">' . e($proj['link_text'] ?: 'View project ↗') . '</a>'
//             : '';

//         $html .= <<<HTML
//         <article class="project-card">
//           {$media}
//           <div class="project-copy">
//             <p class="number">{$proj['badge']}</p>
//             <h3>{$proj['title']}</h3>
//             <p>{$proj['description']}</p>
//             {$tagsHtml}
//             {$linkHtml}
//           </div>
//         </article>
//         HTML;
//     }
//     return $html;
// }

// function renderContactSection(string $csrfToken, array $old, array $errors, string $flashSuccess): string
// {
//     $alertHtml = '';
//     if ($flashSuccess !== '') {
//         $alertHtml = '<p class="note" role="status" style="border-left: 4px solid var(--green);"><strong>Sent:</strong> ' . $flashSuccess . '</p>';
//     } elseif (!empty($errors)) {
//         $items = implode('', array_map(static fn(string $err): string => '<li>' . e($err) . '</li>', $errors));
//         $alertHtml = '<div class="note" role="alert" style="border-left: 4px solid var(--coral);"><strong>Please fix the following:</strong><ul>' . $items . '</ul></div>';
//     }

//     $nameVal    = e($old['name']);
//     $emailVal   = e($old['email']);
//     $subjectVal = e($old['subject']);
//     $msgVal     = e($old['message']);
//     $tokenVal   = e($csrfToken);

//     return <<<HTML
//     <section class="section container" id="contact-form">
//       <p class="eyebrow">Direct message</p>
//       <h2 class="section-title">Send a message or feedback.</h2>
//       {$alertHtml}
//       <form class="contact-form" method="post" action="index.php?page=contact#contact-form" novalidate>
//         <input type="hidden" name="csrf_token" value="{$tokenVal}">
//         <!-- Honeypot field for bots -->
//         <div style="position:absolute;left:-9999px;" aria-hidden="true">
//           <label for="website">Website</label>
//           <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
//         </div>

//         <label for="name">Your Name</label>
//         <input type="text" id="name" name="name" value="{$nameVal}" placeholder="e.g. Meron Tadesse" required>

//         <label for="email">Email Address</label>
//         <input type="email" id="email" name="email" value="{$emailVal}" placeholder="you@example.com" required>

//         <label for="subject">Topic <span>(optional)</span></label>
//         <input type="text" id="subject" name="subject" value="{$subjectVal}" placeholder="Project inquiry, collaboration, feedback...">

//         <label for="message">Message / Feedback</label>
//         <textarea id="message" name="message" rows="5" placeholder="Write your message or portfolio feedback here..." required>{$msgVal}</textarea>

//         <div class="actions">
//           <button class="button" type="submit">Send Message ↗</button>
//         </div>
//         <p class="form-note">Protected with CSRF verification &amp; spam filtering.</p>
//       </form>
//     </section>
//     HTML;
// }

/**
 * ---------------------------------------------------------
 * 5. LOAD & TRANSFORM TARGET HTML TEMPLATE
 * ---------------------------------------------------------
 */
// $templateFile = __DIR__ . '/' . $allowedPages[$page];
// if (!file_exists($templateFile)) {
//     http_response_code(500);
//     exit('Template file missing: ' . e($allowedPages[$page]));
// }

// $html = (string)file_get_contents($templateFile);

// Rewrite static .html navigation links so everything routes cleanly through index.php
// $routeReplacements = [
//     'href="index.html"'    => 'href="index.php?page=home"',
//     'href="about.html"'    => 'href="index.php?page=about"',
//     'href="projects.html"' => 'href="index.php?page=projects"',
//     'href="contact.html"'  => 'href="index.php?page=contact"',
// ];
// $html = strtr($html, $routeReplacements);

// // Page-specific dynamic upgrades
// if ($page === 'home') {
//     $featuredCards = renderProjectCards($projects, true);
//     $html = preg_replace(
//         '/<div class="project-grid">.*?<\/div>\s*<p class="note">.*?<\/p>/s',
//         '<div class="project-grid">' . $featuredCards . '</div>',
//         $html,
//         1
//     ) ?? $html;
// }

// if ($page === 'projects') {
//     $allCards = renderProjectCards($projects, false);
//     $html = preg_replace(
//         '/<div class="project-grid project-grid-three">.*?<\/div>\s*<p class="note">.*?<\/p>/s',
//         '<div class="project-grid project-grid-three">' . $allCards . '</div>',
//         $html,
//         1
//     ) ?? $html;
// }

// if ($page === 'contact') {
//     // Ensure the Theme button also exists in contact.html header so theme.js never errors on null
//     if (strpos($html, 'class="theme-toggle"') === false) {
//         $html = str_replace(
//             '</nav>',
//             "</nav>\n    <button class=\"theme-toggle\" type=\"button\">Theme</button>",
//             $html
//         );
//     }

    // Remove the unsubmitted raw <textarea> from the footer and inject the full secure form in <main>
//     $html = preg_replace('/<textarea name="Comment" id="feedback">.*?<\/textarea>/s', '', $html) ?? $html;
//     $contactFormSection = renderContactSection($_SESSION['csrf_token'], $old, $errors, $flashSuccess);
//     $html = str_replace('</main>', $contactFormSection . "\n  </main>", $html);
// }

// echo $html;