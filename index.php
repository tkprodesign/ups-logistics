<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0b1d2b">
  <meta name="description" content="Northcrest Bank — a considered approach to everyday banking. Homepage concept preview.">
  <title>Northcrest Bank — Banking with a clearer view</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root{--ink:#102432;--muted:#657783;--navy:#0b1d2b;--green:#a7d7b5;--lime:#d5ed9d;--paper:#f6f8f5;--white:#fff;--line:#e4eae5;--serif:Georgia,serif}
    *{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;background:var(--paper);color:var(--ink);font-family:"DM Sans",sans-serif;-webkit-font-smoothing:antialiased}
    a{color:inherit;text-decoration:none}.preview{background:#e8f2e9;color:#355a43;text-align:center;padding:9px 16px;font-size:12px;letter-spacing:.025em}
    .wrap{width:min(1160px,calc(100% - 48px));margin:auto}.nav{height:86px;display:flex;align-items:center;justify-content:space-between;gap:30px}
    .brand{display:flex;align-items:center;gap:12px;font:800 20px Manrope,sans-serif;letter-spacing:-.8px}.mark{width:38px;height:38px;border-radius:12px;background:var(--navy);display:grid;place-items:center;color:var(--lime);font:800 18px Manrope,sans-serif}
    .links{display:flex;align-items:center;gap:34px;color:#52636d;font-size:13px}.nav-actions{display:flex;align-items:center;gap:22px;font-size:13px;font-weight:700}.login{color:var(--ink)}.btn{display:inline-flex;align-items:center;justify-content:center;gap:12px;padding:14px 20px;border-radius:5px;background:var(--navy);color:#fff;font-size:13px;font-weight:700;transition:transform .2s,background .2s}.btn:hover{background:#18384a;transform:translateY(-2px)}.btn.light{background:var(--lime);color:var(--navy)}.btn.light:hover{background:#e4f4bd}
    .hero{background:var(--navy);color:#fff;overflow:hidden;position:relative}.hero:after{content:"";position:absolute;width:680px;height:680px;border:1px solid rgba(213,237,157,.13);border-radius:50%;right:-180px;top:-310px;box-shadow:0 0 0 70px rgba(213,237,157,.025),0 0 0 140px rgba(213,237,157,.02)}
    .hero-inner{min-height:570px;display:grid;grid-template-columns:1.02fr .98fr;align-items:center;gap:60px;padding-top:54px;padding-bottom:68px;position:relative;z-index:1}
    .eyebrow{font-size:11px;text-transform:uppercase;letter-spacing:2.2px;color:var(--green);font-weight:700}.hero h1{font:600 clamp(44px,5.3vw,70px)/1.07 Manrope,sans-serif;letter-spacing:-3.8px;margin:22px 0 22px;max-width:610px}.hero h1 em{font-family:var(--serif);font-weight:400;color:var(--lime)}.hero-copy{font-size:16px;line-height:1.8;color:#bdcbd0;max-width:470px;margin:0 0 32px}.hero-ctas{display:flex;gap:13px;align-items:center;flex-wrap:wrap}.text-link{font-size:13px;color:#dce6e5;padding:13px 8px}.text-link span{font-size:18px;margin-left:8px}
    .visual{min-height:360px;position:relative;display:grid;place-items:center}.orb{position:absolute;width:350px;height:350px;border-radius:50%;background:linear-gradient(145deg,#d7edaa,#86c5a2 58%,#427e76);opacity:.95;right:30px;top:0}.orb:before{content:"";position:absolute;inset:23px;border:1px solid rgba(11,29,43,.22);border-radius:50%}.bank-card{position:relative;width:min(390px,100%);height:238px;border-radius:17px;background:linear-gradient(135deg,#f6f4df,#b8d8b8 75%,#8cb9a1);color:#102432;padding:26px;box-shadow:0 30px 65px rgba(0,0,0,.22);transform:rotate(-7deg);margin-top:35px}.card-top{display:flex;justify-content:space-between;align-items:center;font:800 15px Manrope}.chip{width:40px;height:30px;border:1px solid #81998d;border-radius:6px;margin-top:32px;background:linear-gradient(90deg,transparent 48%,#81998d 49%,transparent 52%),linear-gradient(0deg,transparent 48%,#81998d 49%,transparent 52%)}.card-bottom{position:absolute;left:26px;right:26px;bottom:23px;display:flex;justify-content:space-between;align-items:end}.card-number{font:500 13px Manrope;letter-spacing:2px}.card-label{font-size:9px;text-transform:uppercase;letter-spacing:1px;opacity:.65}.card-name{font:700 12px Manrope;margin-top:5px}.card-mark{font:800 18px Manrope;letter-spacing:-1px}.float-note{position:absolute;right:-5px;bottom:14px;background:#fff;color:var(--ink);padding:16px 19px;border-radius:9px;box-shadow:0 16px 35px #06131e55;font-size:11px}.float-note strong{display:block;font:700 16px Manrope;margin-bottom:4px}
    .trust{padding:35px 0;border-bottom:1px solid var(--line)}.trust-inner{display:flex;justify-content:space-between;align-items:center;gap:22px;flex-wrap:wrap}.trust-label{font-size:11px;color:#89969b;text-transform:uppercase;letter-spacing:1.4px}.trust-item{font:700 13px Manrope;color:#64747a}
    .section{padding:100px 0}.section-head{max-width:620px;margin-bottom:45px}.section-head .eyebrow{color:#55866a}.section h2{font:600 clamp(32px,4vw,46px)/1.15 Manrope,sans-serif;letter-spacing:-1.8px;margin:15px 0}.section-head p{color:var(--muted);line-height:1.8;font-size:15px}
    .features{display:grid;grid-template-columns:repeat(3,1fr);gap:18px}.feature{background:#fff;border:1px solid var(--line);padding:30px 27px;min-height:220px}.feature-icon{width:42px;height:42px;border-radius:50%;display:grid;place-items:center;background:#edf5ed;color:#426e55;font-size:19px}.feature h3{font:700 17px Manrope;margin:23px 0 10px}.feature p{font-size:13px;line-height:1.75;color:var(--muted);margin:0}
    .band{background:#eaf0e9;padding:76px 0}.band-inner{display:flex;justify-content:space-between;align-items:center;gap:35px}.band h2{font:600 clamp(28px,3.5vw,40px)/1.18 Manrope;letter-spacing:-1.5px;max-width:560px;margin:0}.band p{color:#63766b;font-size:14px;line-height:1.8;max-width:400px}
    footer{background:var(--navy);color:#fff;padding:42px 0}.footer-inner{display:flex;justify-content:space-between;align-items:center;gap:20px;flex-wrap:wrap}.footer-note{font-size:11px;color:#a9b8bc;line-height:1.7;max-width:560px}.footer-brand{font:800 17px Manrope}
    @media(max-width:800px){.links{display:none}.nav{height:72px}.hero-inner{grid-template-columns:1fr;gap:12px;padding-top:65px}.hero h1{letter-spacing:-2.5px}.visual{min-height:340px}.orb{right:50%;transform:translateX(50%);width:300px;height:300px}.bank-card{width:min(360px,90%);height:220px}.float-note{right:0;bottom:5px}.features{grid-template-columns:1fr}.section{padding:75px 0}.band-inner{display:block}.band p{margin:18px 0 25px}.nav-actions{gap:15px}.trust-inner{justify-content:center}.trust-label{width:100%;text-align:center}}
    @media(max-width:430px){.wrap{width:min(100% - 34px,1160px)}.brand{font-size:17px}.nav-actions{font-size:12px}.nav-actions .btn{padding:12px 13px}.hero h1{font-size:45px}.hero-copy{font-size:14px}.visual{min-height:300px}.orb{width:260px;height:260px}.bank-card{height:190px;padding:20px}.chip{margin-top:20px}.card-bottom{left:20px;right:20px;bottom:18px}.float-note{font-size:10px;padding:12px}.float-note strong{font-size:14px}}
  </style>
</head>
<body>
  <div class="preview">CONCEPT PREVIEW · This is a design mockup, not a live or operating bank.</div>
  <header class="wrap">
    <nav class="nav" aria-label="Main navigation">
      <a class="brand" href="#" aria-label="Northcrest Bank home"><span class="mark">N</span><span>northcrest<span style="font-weight:500"> bank</span></span></a>
      <div class="links"><a href="#personal">Personal</a><a href="#business">Business</a><a href="#approach">Our approach</a><a href="#support">Support</a></div>
      <div class="nav-actions"><a class="login" href="#support">Sign in</a><a class="btn" href="#personal">Explore banking <span>↗</span></a></div>
    </nav>
  </header>
  <main>
    <section class="hero">
      <div class="wrap hero-inner">
        <div>
          <div class="eyebrow">A clearer way forward</div>
          <h1>Make room for what <em>matters.</em></h1>
          <p class="hero-copy">A thoughtful approach to everyday money. Tools and guidance designed to help you move forward with greater clarity and confidence.</p>
          <div class="hero-ctas"><a class="btn light" href="#personal">Discover personal banking <span>↗</span></a><a class="text-link" href="#business">For businesses <span>→</span></a></div>
        </div>
        <div class="visual" aria-hidden="true">
          <div class="orb"></div>
          <div class="bank-card">
            <div class="card-top"><span>northcrest</span><span class="card-mark">N.</span></div>
            <div class="chip"></div>
            <div class="card-bottom"><div><div class="card-number">•••• &nbsp; •••• &nbsp; •••• &nbsp; 2048</div><div class="card-label" style="margin-top:10px">Card member</div><div class="card-name">YOUR NAME HERE</div></div><div class="card-mark">NC</div></div>
          </div>
          <div class="float-note"><strong>Clarity, by design.</strong>Banking built around you.</div>
        </div>
      </div>
    </section>
    <section class="trust"><div class="wrap trust-inner"><span class="trust-label">A considered banking experience</span><span class="trust-item">Everyday banking</span><span class="trust-item">Business solutions</span><span class="trust-item">Digital-first access</span><span class="trust-item">Human support</span></div></section>
    <section class="section wrap" id="personal">
      <div class="section-head"><div class="eyebrow">Banking that fits real life</div><h2>Simple by nature. Thoughtful by design.</h2><p>From everyday spending to longer-term plans, the right financial tools should feel clear, useful and easy to navigate.</p></div>
      <div class="features">
        <article class="feature"><div class="feature-icon">↗</div><h3>Everyday accounts</h3><p>A straightforward place to organise your day-to-day finances and keep your plans moving.</p></article>
        <article class="feature" id="business"><div class="feature-icon">⌘</div><h3>Business banking</h3><p>Practical financial tools shaped around the needs of founders, teams and growing businesses.</p></article>
        <article class="feature" id="approach"><div class="feature-icon">◎</div><h3>Digital convenience</h3><p>A clean, considered digital experience that puts useful information within easier reach.</p></article>
      </div>
    </section>
    <section class="band" id="support"><div class="wrap band-inner"><div><div class="eyebrow" style="color:#55866a;margin-bottom:16px">Your next chapter</div><h2>Good decisions start with a clearer picture.</h2></div><div><p>Explore a banking experience built to make the important things feel a little more straightforward.</p><a class="btn" href="#personal">Explore the concept <span>↗</span></a></div></div></section>
  </main>
  <footer><div class="wrap footer-inner"><div class="footer-brand">northcrest bank</div><div class="footer-note">Concept preview only. Northcrest Bank is presented here as a website design concept. No banking, account, payment, deposit, lending or financial services are offered through this page.</div><div class="footer-note">© <span id="year"></span> Northcrest Bank · Preview</div></div></footer>
  <script>document.getElementById("year").textContent=new Date().getFullYear();</script>
</body>
</html>
