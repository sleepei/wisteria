<?php
require_once __DIR__ . '/app/config.php';
require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/helpers.php';

$page_title = 'about';
include __DIR__ . '/views/header.php';
?>

<main style="padding:5rem 0 7rem">
    <div class="container" style="max-width:700px">
        <div data-animate>
            <span style="font-size:0.72rem;font-weight:600;letter-spacing:0.15em;
                         text-transform:uppercase;color:var(--accent)">our story</span>
            <h1 style="margin:1rem 0 1.5rem;font-style:italic;
                       font-size:clamp(2.2rem,5vw,3.5rem)">
                born between worlds
            </h1>

            <p class="lead" style="font-size:1.05rem;line-height:1.9;color:var(--text-secondary);
                                   margin-bottom:2rem">
                wisteria was born from a refusal to blend in. we curate pieces for those who live
                at the edge of aesthetics — the ones who feel most at home in the in-between spaces
                of goth, punk, grunge, and the strange nostalgia of y2k.
            </p>

            <p style="margin-bottom:2rem">
                every drop is chosen for its character. we work with independent creators and
                small-batch production runs, so when we say limited — we mean it. nothing here
                is mass-market. everything is deliberate.
            </p>

            <div class="divider"></div>

            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:2rem;
                        margin:2.5rem 0;text-align:center">
                <div>
                    <div style="font-size:2rem;font-family:'Cormorant Garamond',serif;
                                font-style:italic;color:var(--accent)">slow</div>
                    <div style="font-size:0.78rem;letter-spacing:0.1em;
                                text-transform:uppercase;color:var(--text-muted);margin-top:4px">
                        fashion
                    </div>
                </div>
                <div>
                    <div style="font-size:2rem;font-family:'Cormorant Garamond',serif;
                                font-style:italic;color:var(--accent)">limited</div>
                    <div style="font-size:0.78rem;letter-spacing:0.1em;
                                text-transform:uppercase;color:var(--text-muted);margin-top:4px">
                        drops
                    </div>
                </div>
                <div>
                    <div style="font-size:2rem;font-family:'Cormorant Garamond',serif;
                                font-style:italic;color:var(--accent)">dark</div>
                    <div style="font-size:0.78rem;letter-spacing:0.1em;
                                text-transform:uppercase;color:var(--text-muted);margin-top:4px">
                        by design
                    </div>
                </div>
            </div>

            <div class="divider"></div>

            <p style="margin-top:2rem">
                based in the dreamscape. shipping from the void.
            </p>

            <a href="/wisteria/shop.php" class="btn btn-primary" style="margin-top:2rem">
                explore the shop
            </a>
        </div>
    </div>
</main>

<?php include __DIR__ . '/views/footer.php'; ?>
