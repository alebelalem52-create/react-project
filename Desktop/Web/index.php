<?php
declare(strict_types=1);

$isSecure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && strtolower((string) $_SERVER['HTTPS']) !== 'off';
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isSecure,
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; object-src 'none'");

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function textLength(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function postText(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

$requestedPage = $_GET['page'] ?? 'home';
$page = is_string($requestedPage) ? $requestedPage : '';
$allowedPages = ['home', 'about', 'projects', 'contact'];
if (!in_array($page, $allowedPages, true)) {
    http_response_code(404);
    $page = 'not-found';
}

$projects = [
    [
        'category' => 'CLASS PROJECT · 2019',
        'title' => 'Bots for different purposes',
        'description' => 'A practice project built with HTML and CSS. The next steps are adding JavaScript interactions and PHP with a database.',
        'tags' => ['HTML', 'CSS'],
        'image' => 'projects.jpg',
        'alt' => 'Preview of the bots project',
    ],
];

$titles = [
    'home' => 'Home',
    'about' => 'About',
    'projects' => 'Projects',
    'contact' => 'Contact',
    'not-found' => 'Page not found',
];
$pageTitle = ($titles[$page] ?? 'Portfolio') . ' — Alebel Alem';
$descriptions = [
    'home' => 'The portfolio of Alebel Alem, a Software Engineering student learning by building for the web.',
    'about' => 'About Alebel Alem, Software Engineering student at Bahir Dar University.',
    'projects' => 'Selected class and personal projects by Alebel Alem.',
    'contact' => 'Contact Alebel Alem and find his profiles online.',
    'not-found' => 'The requested page could not be found.',
];
$description = $descriptions[$page] ?? $descriptions['not-found'];

if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$contactNotice = $_SESSION['contact_notice'] ?? null;
unset($_SESSION['contact_notice']);
if (!is_array($contactNotice)) {
    $contactNotice = null;
}

$errors = [];
$formName = '';
$formEmail = '';
$formMessage = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if ($page !== 'contact') {
        http_response_code(405);
        $errors['form'] = 'This form can only be submitted from the contact page.';
    } else {
        $formName = preg_replace('/[\r\n\t]+/', ' ', postText('name')) ?? '';
        $formEmail = postText('email');
        $formMessage = postText('message');
        $formMessage = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $formMessage) ?? '';
        $formMessage = str_replace(["\r\n", "\r"], "\n", $formMessage);

        $sessionToken = $_SESSION['csrf_token'] ?? '';
        $submittedToken = postText('csrf_token');

        if (!is_string($sessionToken) || $sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
            $errors['form'] = 'Your form session expired. Refresh the page and try again.';
        } elseif (postText('website') !== '') {
            // Quietly accept the submission to avoid teaching automated spam what was detected.
            $_SESSION['contact_notice'] = [
                'type' => 'success',
                'message' => 'Thanks for reaching out. Your message has been submitted.',
            ];
            header('Location: index.php?page=contact', true, 303);
            exit;
        } else {
            if (textLength($formName) < 2 || textLength($formName) > 80) {
                $errors['name'] = 'Enter a name between 2 and 80 characters.';
            }
            if (textLength($formEmail) > 254 || filter_var($formEmail, FILTER_VALIDATE_EMAIL) === false) {
                $errors['email'] = 'Enter a valid email address.';
            }
            if (textLength($formMessage) < 10 || textLength($formMessage) > 5000) {
                $errors['message'] = 'Your message must be between 10 and 5,000 characters.';
            }

            if ($errors === []) {
                $lastSent = (int) ($_SESSION['contact_last_sent'] ?? 0);
                if ($lastSent > 0 && time() - $lastSent < 30) {
                    $errors['form'] = 'Please wait a little before sending another message.';
                } else {
                    $recipient = trim((string) (getenv('PORTFOLIO_CONTACT_TO') ?: ''));
                    $sender = trim((string) (getenv('PORTFOLIO_CONTACT_FROM') ?: ''));

                    if (filter_var($recipient, FILTER_VALIDATE_EMAIL) === false ||
                        filter_var($sender, FILTER_VALIDATE_EMAIL) === false) {
                        $errors['form'] = 'The contact form is not configured yet. Please use the email link below.';
                    } elseif (!function_exists('mail')) {
                        $errors['form'] = 'Email delivery is unavailable on this server. Please use the email link below.';
                    } else {
                        $mailBody = "New portfolio contact message\n\n"
                            . "Name: " . $formName . "\n"
                            . "Email: " . $formEmail . "\n\n"
                            . "Message:\n" . $formMessage . "\n";
                        $mailHeaders = "From: Portfolio Website <" . $sender . ">\r\n"
                            . "Reply-To: " . $formEmail . "\r\n"
                            . "MIME-Version: 1.0\r\n"
                            . "Content-Type: text/plain; charset=UTF-8";

                        $sent = @mail($recipient, 'New portfolio contact message', $mailBody, $mailHeaders);
                        if ($sent) {
                            $_SESSION['contact_last_sent'] = time();
                            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                            $_SESSION['contact_notice'] = [
                                'type' => 'success',
                                'message' => 'Thanks for your message. It has been accepted for delivery.',
                            ];
                            header('Location: index.php?page=contact', true, 303);
                            exit;
                        }

                        $errors['form'] = 'The message could not be sent right now. Please use the email link below.';
                    }
                }
            }
        }
    }
}

$activeNav = $page === 'not-found' ? '' : $page;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="<?= e($description) ?>">
  <meta name="theme-color" content="#f5f4ef">
  <title><?= e($pageTitle) ?></title>
  <link rel="stylesheet" href="styles.css">
  <script src="theme.js" defer></script>
</head>
<body>
  <header class="site-header">
    <a class="brand" href="index.php?page=home">
      <img class="brand-photo" src="Alex.jpg" alt="">
      <span>Alebel Alem</span>
    </a>
    <nav aria-label="Main navigation">
      <a href="index.php?page=home" <?= $activeNav === 'home' ? 'aria-current="page"' : '' ?>>Home</a>
      <a href="index.php?page=about" <?= $activeNav === 'about' ? 'aria-current="page"' : '' ?>>About</a>
      <a href="index.php?page=projects" <?= $activeNav === 'projects' ? 'aria-current="page"' : '' ?>>Projects</a>
      <a href="index.php?page=contact" <?= $activeNav === 'contact' ? 'aria-current="page"' : '' ?>>Contact</a>
    </nav>
    <button class="theme-toggle" type="button">Dark mode</button>
  </header>

  <main id="main-content">
    <?php if ($page === 'home'): ?>
      <section class="home-hero container">
        <div class="identity">
          <img class="profile-photo" src="Coding.jpg" alt="Portrait of Alebel Alem">
          <h1>Alebel Alem</h1>
          <p class="role">Software Engineering · 3rd Year</p>
          <p class="university">Bahir Dar University</p>
        </div>
        <div class="intro">
          <p class="eyebrow">Student portfolio</p>
          <h2>Curious mind.<br><em>Thoughtful code.</em></h2>
          <p class="lead">I enjoy building responsive websites and learning through practical work with HTML, CSS, JavaScript, React and PHP.</p>
          <div class="actions">
            <a class="button" href="index.php?page=projects">Explore my projects <span aria-hidden="true">↗</span></a>
            <a class="button button-light" href="index.php?page=about">About me</a>
          </div>
        </div>
      </section>

      <section class="section section-alt">
        <div class="container">
          <p class="eyebrow">The approach</p>
          <h2 class="section-title">Learning by making.</h2>
          <div class="card-grid">
            <article class="card"><span class="number">01 / RESPONSIVE</span><h3>Fits the screen</h3><p>Layouts designed for phones, tablets and larger screens.</p></article>
            <article class="card"><span class="number">02 / INTERACTION</span><h3>Works as expected</h3><p>Clear paths and useful details help people find what they need.</p></article>
            <article class="card"><span class="number">03 / PRACTICE</span><h3>Always improving</h3><p>Projects help me keep learning and make ideas more concrete.</p></article>
          </div>
        </div>
      </section>

      <section class="section container">
        <div class="section-heading">
          <div><p class="eyebrow">Selected work</p><h2 class="section-title">Projects, taking shape.</h2></div>
          <a class="text-link" href="index.php?page=projects">See all projects <span aria-hidden="true">↗</span></a>
        </div>
        <div class="project-grid">
          <?php foreach (array_slice($projects, 0, 2) as $project): ?>
            <article class="project-card">
              <img src="<?= e($project['image']) ?>" alt="<?= e($project['alt']) ?>">
              <div class="project-copy">
                <p class="number"><?= e($project['category']) ?></p>
                <h3><?= e($project['title']) ?></h3>
                <p><?= e($project['description']) ?></p>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </section>

    <?php elseif ($page === 'about'): ?>
      <section class="page-heading container">
        <p class="eyebrow">About me</p>
        <h1>Curious about how<br>the web <em>works.</em></h1>
        <p class="lead">I’m a third-year Software Engineering student at Bahir Dar University, learning by building practical, user-friendly web experiences.</p>
      </section>
      <section class="section container about-grid">
        <div class="profile-frame"><img src="Coding.jpg" alt="Portrait of Alebel Alem"></div>
        <div class="about-copy">
          <h2 class="section-title">Hello, I’m Alebel.</h2>
          <p>I enjoy turning ideas into interactive websites with clear layouts and useful details. This portfolio is a place to document class and personal projects as I continue learning.</p>
          <p>My current toolkit includes HTML, CSS, JavaScript, React and PHP. I’m especially interested in responsive design, usability and making interfaces straightforward to use.</p>
          <h3>Tools and focus</h3>
          <div class="chips"><span>HTML</span><span>CSS</span><span>JavaScript</span><span>React</span><span>PHP</span><span>Responsive design</span></div>
        </div>
      </section>

    <?php elseif ($page === 'projects'): ?>
      <section class="page-heading container">
        <p class="eyebrow">Portfolio / Selected work</p>
        <h1>Small steps.<br><em>Real learning.</em></h1>
        <p class="lead">A growing collection of class and personal projects.</p>
      </section>
      <section class="section container">
        <div class="project-grid project-grid-three">
          <?php foreach ($projects as $project): ?>
            <article class="project-card">
              <img src="<?= e($project['image']) ?>" alt="<?= e($project['alt']) ?>">
              <div class="project-copy">
                <p class="number"><?= e($project['category']) ?></p>
                <h2><?= e($project['title']) ?></h2>
                <p><?= e($project['description']) ?></p>
                <div class="chips">
                  <?php foreach ($project['tags'] as $tag): ?><span><?= e($tag) ?></span><?php endforeach; ?>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </section>

    <?php elseif ($page === 'contact'): ?>
      <section class="page-heading container">
        <p class="eyebrow">Contact &amp; profiles</p>
        <h1>Find me<br><em>online.</em></h1>
        <p class="lead">Click the email card to copy the address, or use the email link to open a message.</p>
      </section>
      <section class="section container">
        <div class="contact-grid" aria-label="Contact links">
          <a class="contact-card" href="https://github.com/alebelalem52-create" target="_blank" rel="noopener noreferrer">
            <span class="contact-icon" aria-hidden="true">GH</span><strong>GitHub</strong><small>github.com/alebelalem52-create</small>
          </a>
          <a class="contact-card" href="https://www.instagram.com/alex1221/" target="_blank" rel="noopener noreferrer">
            <span class="contact-icon" aria-hidden="true">IG</span><strong>Instagram</strong><small>instagram.com/alex1221</small>
          </a>
          <button class="contact-card contact-copy" type="button" data-copy-email="alebelale@gmail.com" aria-label="Copy email address">
            <span class="contact-icon" aria-hidden="true">@</span><strong>Email</strong><small>Click to copy alebelale@gmail.com</small>
          </button>
        </div>
        <p id="email-copy-status" class="copy-status" role="status" aria-live="polite"></p>
        <p class="contact-email-fallback">Or <a href="mailto:alebelale@gmail.com">open an email message</a>.</p>

        <div class="contact-layout" id="contact-form">
          <div>
            <p class="eyebrow">Send a message</p>
            <h2 class="section-title">Let’s talk.</h2>
            <p class="form-note">Your message is sent by the website’s mail service and is not saved in a database.</p>
          </div>
          <form class="contact-form" method="post" action="index.php?page=contact">
            <?php if ($contactNotice !== null): ?>
              <p class="notice notice-success" role="status"><?= e($contactNotice['message'] ?? 'Thanks for reaching out.') ?></p>
            <?php endif; ?>
            <?php if (isset($errors['form'])): ?>
              <p class="notice notice-error" role="alert"><?= e($errors['form']) ?></p>
            <?php endif; ?>
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <div class="honeypot" aria-hidden="true">
              <label for="website">Leave this field empty</label>
              <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
            </div>
            <label for="name">Name</label>
            <input id="name" name="name" type="text" autocomplete="name" maxlength="80" required value="<?= e($formName) ?>" aria-describedby="<?= isset($errors['name']) ? 'name-error' : '' ?>">
            <?php if (isset($errors['name'])): ?><small class="field-error" id="name-error"><?= e($errors['name']) ?></small><?php endif; ?>
            <label for="email">Email</label>
            <input id="email" name="email" type="email" autocomplete="email" maxlength="254" required value="<?= e($formEmail) ?>" aria-describedby="<?= isset($errors['email']) ? 'email-error' : '' ?>">
            <?php if (isset($errors['email'])): ?><small class="field-error" id="email-error"><?= e($errors['email']) ?></small><?php endif; ?>
            <label for="message">Message</label>
            <textarea id="message" name="message" rows="6" minlength="10" maxlength="5000" required aria-describedby="<?= isset($errors['message']) ? 'message-error' : '' ?>"><?= e($formMessage) ?></textarea>
            <?php if (isset($errors['message'])): ?><small class="field-error" id="message-error"><?= e($errors['message']) ?></small><?php endif; ?>
            <button class="button submit-button" type="submit">Send message <span aria-hidden="true">↗</span></button>
          </form>
        </div>
      </section>

    <?php else: ?>
      <section class="page-heading container">
        <p class="eyebrow">404</p>
        <h1>Page not<br><em>found.</em></h1>
        <p class="lead">That page isn’t available. Head back to the portfolio home page.</p>
        <a class="button" href="index.php?page=home">Go home</a>
      </section>
    <?php endif; ?>
  </main>

  <footer class="site-footer">
    <a class="brand footer-brand" href="index.php?page=home"><img class="brand-photo" src="Alex.jpg" alt=""><span>Alebel Alem</span></a>
    <span>Small projects. Thoughtful interfaces.</span>
    <div class="footer-links">
      <a href="index.php?page=about">About</a>
      <a href="index.php?page=projects">Projects</a>
      <a href="index.php?page=contact">Contact</a>
    </div>
  </footer>
</body>
</html>