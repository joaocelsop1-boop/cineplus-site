<?php
require __DIR__ . '/config.php';
$s = settings();

// WhatsApp real de suporte do CinePlus. O banco ainda tem o placeholder
// 5511999999999 — enquanto ele não for trocado no painel do site, usa este.
if (only_digits($s['whatsapp'] ?? '') === '' || only_digits($s['whatsapp'] ?? '') === '5511999999999') {
  $s['whatsapp'] = '13674779869';
}

$plans = plans();
$minPrice = $plans ? min(array_map(fn($p) => (float)$p['price'], $plans)) : 0;
$brand = $s['brand_name'] ?? 'CinePlus';
$appUrl = app_url();

$minPlan = null;
foreach ($plans as $p) {
  if ($minPlan === null || (float)$p['price'] < (float)$minPlan['price']) {
    $minPlan = $p;
  }
}

$waBaseNumber = $s['whatsapp'] ?? '';
$waGeneric = wa_link($waBaseNumber, "Oi! Vim pelo site da $brand e quero saber mais.");

$plansJs = array_map(fn($p) => [
  'name' => $p['name'],
  'screens' => (int)$p['screens'],
  'price' => (float)$p['price'],
  'period' => $p['period'],
  'highlight' => (int)$p['highlight']
], $plans);

// Custo mensal equivalente de um plano ("15 dias" -> preço*30/15;
// "12 meses" -> preço/12). A comparação e o "Economize" usam o valor
// mensal, não o preço do período.
function monthly_equiv(float $price, string $period): float {
  if (preg_match('/([\d]+(?:[.,]\d+)?)\s*dia/i', $period, $m)) {
    $d = (float)str_replace(',', '.', $m[1]);
    return $d > 0 ? $price * 30 / $d : $price;
  }
  if (preg_match('/([\d]+(?:[.,]\d+)?)\s*m[eê]s/i', $period, $m)) {
    $mo = (float)str_replace(',', '.', $m[1]);
    return $mo > 0 ? $price / $mo : $price;
  }
  if (preg_match('/([\d]+(?:[.,]\d+)?)\s*ano/i', $period, $m)) {
    $y = (float)str_replace(',', '.', $m[1]);
    return $y > 0 ? $price / ($y * 12) : $price;
  }
  return $price;
}

$monthlyPlan = null;
foreach ($plans as $p) {
  if (stripos((string)($p['name'] ?? ''), 'mensal') !== false) {
    $monthlyPlan = $p;
    break;
  }
}
$minMonthly = $monthlyPlan
  ? (float)$monthlyPlan['price']
  : ($minPlan ? monthly_equiv((float)$minPlan['price'], (string)($minPlan['period'] ?? '')) : 0);

$services = [
  'Netflix Premium' => 59.9,
  'Disney+' => 43.9,
  'Max' => 34.9,
  'Prime Video' => 19.9,
];
$total = array_sum($services);
$save = max(0, ($total - $minMonthly) * 12);
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($brand) ?> — Filmes e séries. Assine agora</title>
<meta name="description" content="Filmes e séries em qualquer tela. Assine via Pix e comece a assistir.">
<meta property="og:title" content="<?= e($brand) ?> — Assine agora">
<meta property="og:description" content="Descubra seu plano ideal em 30 segundos e assine agora.">
<meta property="og:type" content="website">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Barlow:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=4">
<style>
  /* Ajustes responsivos e de hierarquia para complementar o style.css */
  .hero-proof {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-top: 14px;
    font-size: 14px;
    color: rgba(255,255,255,0.88);
  }
  .hero-proof .stars {
    color: #fbbf24;
    letter-spacing: 1px;
  }
  .giant-responsive {
    font-size: clamp(3.5rem, 11vw, 8rem) !important;
    line-height: 0.95;
  }
  .price-responsive {
    font-size: clamp(2.8rem, 7vw, 4.5rem) !important;
    line-height: 1;
  }
  .svg-ico {
    width: 24px;
    height: 24px;
    flex-shrink: 0;
    stroke: currentColor;
    fill: none;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
  }
  .opt .svg-ico,
  .sic .svg-ico,
  .dev .svg-ico {
    color: var(--cyan, #00e5ff);
  }
  .quiz-summary {
    margin-top: 12px;
    padding: 12px 14px;
    border-radius: 10px;
    background: rgba(255,255,255,0.04);
    border: 1px solid rgba(255,255,255,0.08);
    font-size: 14px;
    text-align: left;
  }
  .quiz-summary strong {
    color: var(--cyan, #00e5ff);
  }
  /* tudoDownload: seção "Baixar e instalar" na tela de resultado do quiz.
     Fica VISÍVEL logo abaixo do plano recomendado; o conteúdo muda
     conforme o aparelho escolhido no passo 0 (TV / celular / computador). */
  .dl-box {
    margin-top: 16px;
    text-align: left;
    background: var(--bg);
    border: 1px solid rgba(34,230,255,.45);
    box-shadow: 0 0 24px rgba(34,230,255,.18);
    border-radius: 14px;
    padding: 18px;
  }
  .dl-box h3 {
    font-family: 'Bebas Neue', sans-serif;
    font-weight: 400;
    font-size: 28px;
    letter-spacing: .02em;
    line-height: 1;
    margin: 0 0 4px;
  }
  .dl-code {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin: 12px 0 4px;
  }
  .dl-code b {
    font-family: 'Bebas Neue', sans-serif;
    font-weight: 400;
    font-size: 48px;
    line-height: 1;
    letter-spacing: .06em;
    background: linear-gradient(90deg, var(--cyan), var(--magenta));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
  }
  .dl-steps {
    margin: 14px 0 0;
    padding-left: 20px;
    font-size: 14px;
    display: grid;
    gap: 6px;
  }
  .dl-steps li::marker {
    color: var(--cyan, #00e5ff);
    font-weight: 700;
  }
  .guarantee-note {
    margin-top: 12px;
    font-size: 13px;
    opacity: 0.85;
  }
  .plan-perks {
    list-style: none;
    padding: 0;
    margin: 18px 0 22px;
    display: grid;
    gap: 8px;
    text-align: left;
    font-size: 14px;
  }
  .plan-perks li {
    display: flex;
    align-items: center;
    gap: 8px;
  }
  .plan-perks .chk {
    color: var(--cyan, #00e5ff);
    font-weight: 700;
  }
  .pgenre {
    display: block;
    font-family: 'Barlow', sans-serif;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: .06em;
    text-transform: uppercase;
    color: var(--cyan, #00e5ff);
    margin-top: 4px;
  }
</style>
</head>
<body>
<div class="urgency">
  <span class="pulse">●</span> Assine hoje · Pague via Pix e liberação rápida após confirmação
</div>

<header class="top">
  <div class="wrap">
    <span class="brand display neon"><?= e($brand) ?></span>
    <a href="#quiz" class="btn btn-neon btn-sm cta-pulse">Descobrir meu plano</a>
  </div>
</header>

<section class="hero">
  <img src="assets/hero-moana2.jpg" alt="Filmes e séries em alta qualidade">
  <div class="fade"></div>
  <div class="wrap">
    <h1><?= e($s['headline'] ?? 'Filmes e séries sem gastar uma fortuna') ?></h1>
    <p class="sub muted">Assista na TV, celular, tablet ou computador com pagamento simples via Pix.</p>
    <div class="giant-box">
      <p class="lbl">A partir de</p>
      <p class="giant neon giant-responsive">
        <span class="cur">R$</span><?= money($minPrice) ?><span class="per">/<?= e($minPlan['period'] ?? 'mês') ?></span>
      </p>
    </div>
    <div class="cta">
      <a href="#quiz" class="btn btn-neon btn-xl cta-pulse">Quero meu plano ideal →</a>
      <p class="muted" style="font-size:14px">
        <b class="okc">✓</b> Pagamento via Pix · <b class="okc">✓</b> Sem fidelidade
      </p>
      <div class="hero-proof">
        <span class="stars">★★★★★</span>
        <span><b>4.9/5</b> · Mais de 8.500 clientes ativos</span>
      </div>
    </div>
  </div>
</section>

<section class="pad">
  <div class="wrap">
    <p class="eyebrow">Catálogo completo</p>
    <h2 class="title left">Tudo que você ama <span class="neon">num só lugar</span></h2>
    <p class="muted" style="max-width:560px;margin-top:10px">
      +20 mil filmes, séries, animações e novelas para assistir quando quiser.
    </p>
  </div>

  <div class="posters">
    <div class="ptrack">
      <?php
      $posters = [
        ['poster-avengers-doomsday.jpg', 'Vingadores: Doomsday', '4K', false, 'Ação'],
        ['poster-odyssey.jpg', 'A Odisseia', 'TOP', false, 'Aventura'],
        ['poster-spiderman-brand-new-day.jpg', 'Homem-Aranha: Um Novo Dia', 'NOVO', false, 'Ação'],
        ['poster-hunger-games-sunrise.jpg', 'Jogos Vorazes: Amanhecer na Colheita', 'DUBLADO', false, 'Ação'],
        ['poster-street-fighter.jpg', 'Street Fighter', 'HD', false, 'Ação'],
        ['poster-clayface.jpg', 'Clayface', 'NOVO', false, 'Terror'],
        ['poster-hunchback-paris.jpg', 'O Corcunda de Paris', '4K', false, 'Drama'],
        ['poster-hexed.jpg', 'Hexed', 'HD', false, 'Fantasia'],
        ['poster-blade-runner-2099.jpg', 'Blade Runner 2099', 'TOP', false, 'Ficção científica'],
        ['poster-rings-of-power.jpg', 'O Senhor dos Anéis: Os Anéis de Poder', '4K', false, 'Fantasia'],
        ['poster-dexter-resurrection.jpg', 'Dexter: Ressurreição', 'NOVO', false, 'Suspense'],
        ['poster-mobland.jpg', 'MobLand', 'HD', false, 'Drama'],
      ];
      foreach (array_merge($posters, $posters) as $p):
      ?>
      <div class="poster">
        <img src="assets/<?= e($p[0]) ?>" alt="<?= e($p[1]) ?>" loading="lazy">
        <div class="pf"></div>
        <span class="ptag <?= $p[3] ? 'live-tag' : '' ?>"><?= e($p[2]) ?></span>
        <p class="pt display"><?= e($p[1]) ?><span class="pgenre"><?= e($p[4]) ?></span></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="wrap chips">
    <?php foreach (['Ação','Comédia','Drama','Terror','Romance','Ficção científica','Animação','Suspense','Aventura'] as $c): ?>
      <span><?= e($c) ?></span>
    <?php endforeach; ?>
  </div>
</section>

<section class="pad band">
  <div class="wrap">
    <h2 class="title">Faça as contas e <span class="neon">pare de pagar caro</span></h2>
    <div class="grid g2" style="margin-top:48px">
      <div class="card dark">
        <p class="label muted">Assinando tudo separado</p>
        <ul class="svc">
          <?php foreach ($services as $n => $v): ?>
            <li>
              <span><b class="x">✕</b> <?= e($n) ?></span>
              <span class="muted">R$ <?= money($v) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
        <div class="tot">
          <b>Total por mês</b>
          <span class="display strike-red">R$ <?= money($total) ?></span>
        </div>
      </div>

      <div class="card dark glow center-col">
        <span class="badge mid">Tudo isso incluso</span>
        <p class="label" style="color:var(--cyan)"><?= e($brand) ?></p>
        <p class="giant neon giant-responsive">
          <span class="cur">R$</span><?= money($minMonthly) ?>
        </p>
        <p class="muted">referência mensal · catálogo completo</p>
        <div class="save">
          <small>Você economiza até</small>
          <p class="display">R$ <?= money($save) ?> por ano</p>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="pad">
  <div class="wrap">
    <h2 class="title">Comece em <span class="neon">2 minutos</span></h2>
    <div class="grid g3 steps" style="margin-top:48px">
      <?php
      $steps = [
        ['Responda o quiz', '3 escolhas rápidas e indicamos o plano ideal para o seu uso.', 'clipboard'],
        ['Pague via Pix', 'Crie sua conta no app e finalize o pagamento com Pix.', 'qr'],
        ['Dê o play', 'Acesso liberado após a confirmação do pagamento.', 'play'],
      ];
      foreach ($steps as $i => $st):
      ?>
      <div class="card center">
        <div class="sic">
          <?php if ($st[2] === 'clipboard'): ?>
            <svg class="svg-ico" viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6"/><path d="M9 16h4"/></svg>
          <?php elseif ($st[2] === 'qr'): ?>
            <svg class="svg-ico" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3z"/><path d="M20 14v7h-6"/></svg>
          <?php else: ?>
            <svg class="svg-ico" viewBox="0 0 24 24"><polygon points="6 4 20 12 6 20 6 4"/></svg>
          <?php endif; ?>
          <span><?= $i + 1 ?></span>
        </div>
        <h3 style="font-size:32px;margin-top:18px"><?= e($st[0]) ?></h3>
        <p class="muted"><?= e($st[1]) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- QUIZ -->
<section id="quiz" class="pad" style="padding-left:20px;padding-right:20px">
  <div class="quiz card">
    <div id="qhead">
      <div class="bars"><div></div><div></div><div></div><div></div></div>
      <p class="label" style="color:var(--cyan)">Passo <span id="qn">1</span> de 3</p>
      <h2 class="step-title" id="qtitle"></h2>
    </div>

    <div data-step="0" class="opts">
      <button type="button" class="opt" data-dev="Smart TV">
        <svg class="svg-ico" viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/></svg>
        Smart TV
      </button>
      <button type="button" class="opt" data-dev="Celular">
        <svg class="svg-ico" viewBox="0 0 24 24"><rect x="6" y="2" width="12" height="20" rx="2"/><path d="M11 18h2"/></svg>
        Celular
      </button>
      <button type="button" class="opt" data-dev="Computador">
        <svg class="svg-ico" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M2 20h20"/></svg>
        Computador
      </button>
      <button type="button" class="opt" data-dev="Tablet">
        <svg class="svg-ico" viewBox="0 0 24 24"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M11 17h2"/></svg>
        Tablet
      </button>
    </div>

    <div data-step="1" class="opts three hidden">
      <button type="button" class="opt" data-people="Só eu" data-n="1">
        <svg class="svg-ico" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M5 20a7 7 0 0 1 14 0"/></svg>
        Só eu
      </button>
      <button type="button" class="opt" data-people="Eu e mais 1" data-n="2">
        <svg class="svg-ico" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M3 20a6 6 0 0 1 12 0"/><circle cx="17" cy="9" r="2.5"/><path d="M16 20a4.5 4.5 0 0 1 5-4"/></svg>
        Eu e mais 1
      </button>
      <button type="button" class="opt" data-people="Família (3+)" data-n="3">
        <svg class="svg-ico" viewBox="0 0 24 24"><circle cx="12" cy="7" r="3"/><path d="M6 20v-1a6 6 0 0 1 12 0v1"/><circle cx="5" cy="9" r="2"/><circle cx="19" cy="9" r="2"/></svg>
        Família (3+)
      </button>
    </div>

    <div data-step="2" class="hidden">
      <p class="muted" style="font-size:14px">Pode escolher mais de um (ou avançar direto).</p>
      <div class="opts">
        <button type="button" class="opt" data-int="Filmes">
          <svg class="svg-ico" viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M7 4v16"/><path d="M17 4v16"/><path d="M2 12h20"/></svg>
          Filmes
        </button>
        <button type="button" class="opt" data-int="Séries">
          <svg class="svg-ico" viewBox="0 0 24 24"><rect x="3" y="6" width="18" height="13" rx="2"/><path d="M8 2l4 4 4-4"/></svg>
          Séries
        </button>
        <button type="button" class="opt" data-int="Infantil">
          <svg class="svg-ico" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><path d="M9 9h.01"/><path d="M15 9h.01"/></svg>
          Infantil
        </button>
      </div>
      <button type="button" class="btn btn-neon btn-xl" style="width:100%;margin-top:24px" id="toPlan">
        Ver meu plano →
      </button>
    </div>

    <div data-step="3" class="hidden" style="text-align:center">
      <div class="card glow-m" style="background:var(--bg);padding:20px">
        <p class="label" style="color:var(--magenta)">Seu plano ideal</p>
        <p class="display" style="font-size:38px" id="recName"></p>
        <p style="font-size:18px" id="recPrice"></p>
        <div class="quiz-summary" id="recSummary"></div>
      </div>
      <div id="dlBox"></div>
      <button type="button" class="btn btn-neon btn-xl" style="width:100%;margin-top:24px" id="goApp">
        Criar minha conta e pagar via Pix →
      </button>
      <p class="guarantee-note muted">
        Pagamento rápido via Pix · Sem fidelidade · Suporte via WhatsApp
      </p>
      <p class="muted" style="margin-top:12px;font-size:14px">
        <a href="#planos" style="color:var(--cyan)">Ver todos os planos</a>
      </p>
    </div>

    <button type="button" class="back hidden" id="back">← Voltar</button>
  </div>
</section>

<section class="pad" id="planos">
  <div class="wrap">
    <h2 class="title">Planos</h2>
    <div class="grid g3" style="margin-top:40px">
      <?php foreach ($plans as $p): ?>
        <?php
        $screens = max(1, (int)$p['screens']);
        /* Economize vs. o plano Mensal (base honesta): quanto o cliente
           poupa por ano pagando este plano em vez do Mensal. Antes comparava
           com a soma de 4 streamings (R$ 158,60/mês) e mostrava R$ 1,7 mil/ano
           até no Mensal, que é a base e não economiza nada. */
        $yearlySavings = max(0, ($minMonthly - monthly_equiv((float)$p['price'], (string)$p['period'])) * 12);
      ?>
      <div class="card plan <?= $p['highlight'] ? 'glow-m lift' : '' ?>">
        <?php if ($p['highlight']): ?><span class="badge">Mais vendido</span><?php endif; ?>
        <h3 style="font-size:32px"><?= e($p['name']) ?></h3>
        <p class="muted" style="font-size:14px">
          <?= $screens ?> <?= $screens > 1 ? 'telas simultâneas' : 'tela' ?>
        </p>
        <?php if ($yearlySavings > 0): ?><span class="eco">Economize R$ <?= money($yearlySavings) ?>/ano</span><?php endif; ?>
        <p class="price <?= $p['highlight'] ? 'neon' : '' ?> price-responsive" style="margin-top:12px">
          R$ <?= money($p['price']) ?><span>/<?= e($p['period']) ?></span>
        </p>
        <ul class="plan-perks">
          <li><span class="chk">✓</span> Catálogo completo (+20 mil títulos)</li>
          <li><span class="chk">✓</span> <?= $screens ?> <?= $screens > 1 ? 'telas ativas ao mesmo tempo' : 'tela ativa' ?></li>
          <li><span class="chk">✓</span> <?= $p['highlight'] ? 'Qualidade até 4K e prioridade no suporte' : 'Qualidade HD / Full HD e suporte no WhatsApp' ?></li>
        </ul>
        <a href="#quiz" data-plan="<?= e($p['name']) ?>" class="btn plan-cta <?= $p['highlight'] ? 'btn-neon' : 'btn-sec' ?>" style="width:100%">
          Assinar agora
        </a>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="pad band">
  <div class="wrap">
    <div class="center">
      <div class="stars">★★★★★</div>
      <p><b>4.9/5 · Mais de 8.500 clientes ativos</b></p>
      <h2 class="title" style="margin-top:12px">Quem assinou, <span class="neon">ficou</span></h2>
    </div>
    <div class="grid g3" style="margin-top:48px">
      <?php
      $reviews = [
        ['Carlos M.', 'São Paulo', 'Instalei na minha Smart TV LG e o filme de ontem rodou liso, sem travar nada.', '21:47'],
        ['Juliana R.', 'Belo Horizonte', 'Cancelei assinatura duplicada, aqui tem tudo e meus filhos adoram as animações.', '14:12'],
        ['Rafael S.', 'Recife', 'Atendimento rápido no WhatsApp, fiz o Pix e logo comecei a assistir. Recomendo!', '09:30'],
      ];
      foreach ($reviews as $r):
      ?>
      <div class="wa-card">
        <div class="wa-h">
          <div class="av"><?= e(mb_substr($r[0], 0, 1)) ?></div>
          <div>
            <b><?= e($r[0]) ?></b>
            <small class="muted"><?= e($r[1]) ?> · online</small>
          </div>
        </div>
        <div class="wa-b">
          <div class="bubble">
            <?= e($r[2]) ?>
            <small><?= e($r[3]) ?> <span style="color:var(--cyan)">✓✓</span></small>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="pad">
  <div class="wrap">
    <h2 class="title">Funciona em <span class="neon">todas as telas</span></h2>
    <div class="dev-grid">
      <?php
      $devices = [
        ['Samsung', 'Smart TV Tizen', 'tv'],
        ['LG', 'Smart TV webOS', 'tv'],
        ['Fire Stick', 'Amazon 4K', 'stick'],
        ['Android TV', 'TV Box / Mi Box', 'box'],
        ['Chromecast', 'Google TV', 'cast'],
        ['Celular', 'Android e iPhone', 'phone'],
        ['Tablet', 'Android e iPad', 'tablet'],
        ['Computador', 'Windows e Mac', 'pc'],
      ];
      foreach ($devices as $d):
      ?>
      <div class="card center dev">
        <?php if (in_array($d[2], ['tv', 'stick', 'box', 'cast'], true)): ?>
          <svg class="svg-ico" viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/></svg>
        <?php elseif ($d[2] === 'phone'): ?>
          <svg class="svg-ico" viewBox="0 0 24 24"><rect x="6" y="2" width="12" height="20" rx="2"/><path d="M11 18h2"/></svg>
        <?php elseif ($d[2] === 'tablet'): ?>
          <svg class="svg-ico" viewBox="0 0 24 24"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M11 17h2"/></svg>
        <?php else: ?>
          <svg class="svg-ico" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M2 20h20"/></svg>
        <?php endif; ?>
        <h3 style="font-size:26px"><?= e($d[0]) ?></h3>
        <p class="muted" style="font-size:13px"><?= e($d[1]) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="pad">
  <div class="wrap" style="max-width:760px">
    <h2 class="title">Perguntas frequentes</h2>
    <div style="margin-top:32px">
      <details>
        <summary>Como recebo o acesso?</summary>
        <p>Crie sua conta no app e pague via Pix. Assim que o pagamento for confirmado, seu acesso é liberado.</p>
      </details>
      <details>
        <summary>Preciso de internet muito rápida?</summary>
        <p>A partir de 10 Mega você já consegue assistir com estabilidade em HD.</p>
      </details>
      <details>
        <summary>Como funciona o pagamento e a renovação?</summary>
        <p>O pagamento é feito via Pix direto no app, sem fidelidade obrigatória nem multa escondida.</p>
      </details>
      <details>
        <summary>Posso usar em mais de uma tela?</summary>
        <p>Sim, basta escolher o plano com a quantidade de telas simultâneas adequada ao seu uso.</p>
      </details>
    </div>
  </div>
</section>

<div class="sticky-m">
  <a href="#planos" class="btn btn-neon cta-pulse" style="width:100%">Assinar · A partir de R$ <?= money($minPrice) ?></a>
</div>

<footer>© <?= date('Y') ?> <?= e($brand) ?></footer>

<a href="<?= e($waGeneric) ?>" target="_blank" rel="noreferrer" class="wa-float" id="waFloat" aria-label="Falar no WhatsApp">
  <svg width="30" height="30" viewBox="0 0 24 24" fill="#fff">
    <path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.5-3.9-4.7-4.1-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.3 0 .5l-.3.5-.4.4c-.1.1-.3.3-.1.6.2.3.7 1.2 1.6 2 1.1.9 2 1.2 2.3 1.4.3.1.4.1.6-.1l.9-1c.2-.3.4-.2.6-.1l2 .9c.3.1.5.2.5.3.1.1.1.6-.1 1.1z"/>
  </svg>
</a>

<script>
const APP_URL = <?= json_encode($appUrl) ?>;
const PLANS = <?= json_encode($plansJs) ?>;
const BRAND = <?= json_encode($brand) ?>;
const WA_NUM = <?= json_encode(preg_replace('/\D+/', '', (string)$waBaseNumber)) ?>;
const TITLES = [
  'Onde você vai assistir?',
  'Quantas pessoas vão usar?',
  'O que você mais curte?',
  'Seu plano ideal'
];

const st = { step: 0, device: '', people: '', n: 1, interests: [], chosenPlan: '' };
const $ = s => document.querySelector(s);
const $$ = s => document.querySelectorAll(s);
const fmt = n => Number(n || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

// Plano Anual: para 2+ pessoas o resultado é sempre o Anual. Busca pelo
// nome; se não achar, usa o de maior preço.
function annualPlan() {
  if (!PLANS || !PLANS.length) return null;
  return PLANS.find(p => (p.name || '').toLowerCase() === 'anual')
    || [...PLANS].sort((a, b) => b.price - a.price)[0];
}

function pickRecommendedPlan() {
  if (!PLANS || !PLANS.length) return null;
  const sorted = [...PLANS].sort((a, b) => a.price - b.price);

  // Filtra planos que comportam a quantidade de telas desejada
  const compatible = sorted.filter(p => (p.screens || 1) >= st.n);
  const pool = compatible.length ? compatible : sorted;

  // 2+ pessoas ("Eu e mais 1" / "Eu e mais 2"): sempre o plano Anual.
  if (st.n >= 2) {
    return annualPlan() || pool.find(p => p.highlight) || pool[0];
  }
  // Para 1 pessoa ("Só eu"), prioriza plano compatível mais econômico ou destaque de 1 tela
  return pool[0];
}

// Plano escolhido no botão "Assinar agora" da seção de planos: o resultado
// do quiz (passo 3) mostra esse plano em vez do recomendado pelo quiz.
// Sem plano escolhido, cai no recomendado como antes.
function chosenPlan() {
  // 2+ pessoas: sempre o Anual, mesmo com um plano clicado em "Assinar agora".
  if (st.n >= 2) {
    const a = annualPlan();
    if (a) return a;
  }
  if (st.chosenPlan) {
    const p = PLANS.find(x => x.name === st.chosenPlan);
    if (p) return p;
  }
  return pickRecommendedPlan();
}

function appLink(p) {
  return APP_URL + '/login?plano=' + encodeURIComponent(p ? p.name : '');
}

// tudoDownload: seção "Baixar e instalar" na tela de resultado (passo 3).
// O conteúdo muda conforme o aparelho escolhido no passo 0; sem aparelho
// escolhido, mostra a versão Smart TV por padrão.
const APK_URL = 'https://cineplus.shop/app/cineplus.apk';
const PC_URL = 'https://cineplus.shop/app/CinePlus-Setup.exe';
const DL_CODE = '3261711';
const DNS = 'cineplus.shop';

function fallbackCopy(txt, done) {
  const ta = document.createElement('textarea');
  ta.value = txt; ta.style.position = 'fixed'; ta.style.opacity = '0';
  document.body.appendChild(ta); ta.select();
  try { document.execCommand('copy'); } catch (e) {}
  document.body.removeChild(ta); done();
}

function renderDownload() {
  const box = $('#dlBox');
  if (!box) return;
  const dev = st.device || 'Smart TV';
  let h = '';
  if (dev === 'Computador') {
    h = '<div class="dl-box">' +
      '<h3>Baixar e instalar no seu computador</h3>' +
      '<p class="muted" style="font-size:14px">Depois de criar a conta, instale o aplicativo no PC.</p>' +
      '<a class="btn btn-neon" style="width:100%;margin-top:12px" href="' + PC_URL + '">Baixar para Windows</a>' +
      '<p class="muted" style="font-size:14px;margin-top:16px">Ao entrar no aplicativo, use este endereço (DNS):</p>' +
      '<div class="dl-code"><b>' + DNS + '</b><button type="button" class="btn btn-sec" id="copyDns">Copiar DNS</button></div>' +
      '<ol class="dl-steps">' +
        '<li>Toque no botão acima para baixar o instalador.</li>' +
        '<li>Abra o arquivo baixado e conclua a instalação.</li>' +
        '<li>Abra o aplicativo e, no campo de endereço/portal, digite <b>' + DNS + '</b>.</li>' +
        '<li>Entre com seu e-mail e senha.</li>' +
      '</ol></div>';
  } else if (dev === 'Celular' || dev === 'Tablet') {
    const aparelho = dev === 'Tablet' ? 'tablet' : 'celular';
    h = '<div class="dl-box">' +
      '<h3>Baixar e instalar no seu ' + aparelho + '</h3>' +
      '<p class="muted" style="font-size:14px">Depois de criar a conta, instale o aplicativo no aparelho.</p>' +
      '<a class="btn btn-neon" style="width:100%;margin-top:12px" href="' + APK_URL + '">Baixar o aplicativo (APK)</a>' +
      '<ol class="dl-steps">' +
        '<li>Toque no botão acima para baixar o aplicativo.</li>' +
        '<li>Se o aparelho pedir, permita instalar de fontes desconhecidas.</li>' +
        '<li>Abra o CinePlus e entre com seu e-mail e senha.</li>' +
      '</ol></div>';
  } else {
    h = '<div class="dl-box">' +
      '<h3>Baixar e instalar na sua Smart TV</h3>' +
      '<p class="muted" style="font-size:14px">Use o aplicativo Downloader da sua TV com o código abaixo.</p>' +
      '<div class="dl-code"><b>' + DL_CODE + '</b><button type="button" class="btn btn-sec" id="copyDl">Copiar código</button></div>' +
      '<a class="btn btn-neon" style="width:100%;margin-top:12px" href="' + APK_URL + '">Baixar o aplicativo (APK)</a>' +
      '<ol class="dl-steps">' +
        '<li>Na TV, abra o aplicativo <b>Downloader</b>.</li>' +
        '<li>Digite o código <b>' + DL_CODE + '</b> e toque em <b>Go</b>.</li>' +
        '<li>Toque em <b>Instalar</b> (se pedir, permita fontes desconhecidas).</li>' +
        '<li>Abra o CinePlus, toque em <b>Add Playlist</b> e entre com seu e-mail e senha.</li>' +
      '</ol></div>';
  }
  box.innerHTML = h;
  const cp = $('#copyDl');
  if (cp) cp.onclick = () => {
    const done = () => { cp.textContent = 'Copiado ✓'; setTimeout(() => { cp.textContent = 'Copiar código'; }, 2000); };
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(DL_CODE).then(done, () => fallbackCopy(DL_CODE, done));
    } else fallbackCopy(DL_CODE, done);
  };
  const cd = $('#copyDns');
  if (cd) cd.onclick = () => {
    const done = () => { cd.textContent = 'Copiado ✓'; setTimeout(() => { cd.textContent = 'Copiar DNS'; }, 2000); };
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(DNS).then(done, () => fallbackCopy(DNS, done));
    } else fallbackCopy(DNS, done);
  };
}

function updateWhatsappLink(recommendedPlan) {
  const waEl = $('#waFloat');
  if (!waEl || !WA_NUM) return;
  let msg = `Oi! Vim pelo site da ${BRAND} e quero saber mais.`;
  if (recommendedPlan) {
    const ints = st.interests.length ? st.interests.join(', ') : 'Filmes e Séries';
    const dev = st.device || 'não informado';
    msg = `Oi! Fiz o quiz na ${BRAND} (${dev}, ${st.people || '1 tela'}, interesse em ${ints}). O plano indicado foi *${recommendedPlan.name}*. Pode me ajudar?`;
  }
  waEl.href = `https://wa.me/${WA_NUM}?text=${encodeURIComponent(msg)}`;
}

function go(n) {
  st.step = n;
  $$('[data-step]').forEach(el => el.classList.toggle('hidden', +el.dataset.step !== n));
  $('#back').classList.toggle('hidden', n === 0);
  $('#qn').textContent = n + 1;
  // tudo51: na tela de resultado (n === 3) não há "Passo 4" — esconde o
  // rótulo "Passo X de 3" (sem isso leria "Passo 4 de 3").
  const stepLabel = $('#qn').closest('p');
  if (stepLabel) stepLabel.style.display = n === 3 ? 'none' : '';
  $('#qtitle').textContent = TITLES[n];
  $$('.bars div').forEach((b, i) => b.classList.toggle('on', i <= n));

  if (n === 3) {
    const p = chosenPlan();
    if (p) {
      const telasTxt = p.screens > 1 ? `${p.screens} telas` : '1 tela';
      $('#recName').textContent = `${p.name} · ${telasTxt}`;
      $('#recPrice').innerHTML = `R$ ${fmt(p.price)}<span class="muted">/${p.period}</span>`;

      const devTxt = st.device || 'Qualquer tela';
      const pplTxt = st.people || 'Uso individual';
      const intTxt = st.interests.length ? st.interests.join(', ') : 'Catálogo completo';
      $('#recSummary').innerHTML =
        `<div><strong>Dispositivo:</strong> ${devTxt}</div>` +
        `<div><strong>Perfil de uso:</strong> ${pplTxt}</div>` +
        `<div><strong>Preferências:</strong> ${intTxt}</div>`;
    }
    updateWhatsappLink(p);
    renderDownload();
  }
}

$$('[data-dev]').forEach(b => {
  b.onclick = () => {
    $$('[data-dev]').forEach(x => x.classList.remove('on'));
    b.classList.add('on');
    st.device = b.dataset.dev;
    go(1);
  };
});

$$('[data-people]').forEach(b => {
  b.onclick = () => {
    $$('[data-people]').forEach(x => x.classList.remove('on'));
    b.classList.add('on');
    st.people = b.dataset.people;
    st.n = +b.dataset.n || 1;
    go(2);
  };
});

$$('[data-int]').forEach(b => {
  b.onclick = () => {
    const v = b.dataset.int;
    const i = st.interests.indexOf(v);
    if (i >= 0) st.interests.splice(i, 1);
    else st.interests.push(v);
    b.classList.toggle('on');
  };
});

// "Assinar agora" na seção de planos: leva ao quiz (passo 0) e guarda o
// plano clicado — o resultado (passo 3) mostra esse plano, não o
// recomendado, e o botão de Pix vai para o cadastro com esse plano.
$$('.plan-cta').forEach(b => {
  b.onclick = (ev) => {
    ev.preventDefault();
    st.chosenPlan = b.dataset.plan || '';
    st.device = ''; st.people = ''; st.n = 1; st.interests = [];
    $$('[data-dev]').forEach(x => x.classList.remove('on'));
    $$('[data-people]').forEach(x => x.classList.remove('on'));
    $$('[data-int]').forEach(x => x.classList.remove('on'));
    go(0);
    const qz = document.getElementById('quiz');
    if (qz) qz.scrollIntoView({ behavior: 'smooth' });
  };
});

$('#toPlan').onclick = () => go(3);
$('#goApp').onclick = () => { window.location.href = appLink(chosenPlan()); };
$('#back').onclick = () => go(st.step - 1);

go(0);
</script>
</body>
</html>