<?php
require_once __DIR__ . '/app/config.php';
require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/helpers.php';

$page_title = 'contact';
$sent = false;

// mock form submission (front-end only — no email sending needed for demo)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sent = true;
}

include __DIR__ . '/views/header.php';
?>

<main style="padding:5rem 0 7rem">
    <div class="container" style="max-width:620px">

        <div data-animate>
            <span style="font-size:0.72rem;font-weight:600;letter-spacing:0.15em;
                         text-transform:uppercase;color:var(--accent)">reach out</span>
            <h1 style="margin:1rem 0 0.5rem;font-style:italic;
                       font-size:clamp(2.2rem,5vw,3.5rem)">
                contact us
            </h1>
            <p style="margin-bottom:2.5rem">
                questions, collabs, or just want to say hi — we're here.
                expect a reply within 48 hours from the void.
            </p>

            <?php if ($sent): ?>
            <div class="alert alert-success">
                <span>✓</span>
                <span>message received. we'll be in touch from the dreamscape.</span>
            </div>
            <?php else: ?>
            <form method="POST" id="contact-form">
                <div class="form-group">
                    <label class="form-label" for="c-name">name</label>
                    <input class="form-input" type="text" id="c-name" name="name"
                           placeholder="your name" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="c-email">email</label>
                    <input class="form-input" type="email" id="c-email" name="email"
                           placeholder="your@email.com" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="c-subject">subject</label>
                    <select class="form-select" id="c-subject" name="subject">
                        <option value="general">general inquiry</option>
                        <option value="order">order issue</option>
                        <option value="collab">collaboration</option>
                        <option value="returns">returns & exchanges</option>
                        <option value="other">other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="c-message">message</label>
                    <textarea class="form-textarea" id="c-message" name="message"
                              placeholder="what's on your mind?" rows="5" required></textarea>
                </div>

                <button type="submit" class="btn btn-primary" id="contact-btn">
                    send message
                </button>
            </form>
            <script>
            document.getElementById('contact-form')?.addEventListener('submit', function () {
                document.getElementById('contact-btn')?.classList.add('loading');
            });
            </script>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php include __DIR__ . '/views/footer.php'; ?>
