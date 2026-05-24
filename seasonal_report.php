<?php
// ================================================================
// season_report.php — Season-Based Production Report
// Sengam Feeds Admin Panel
// ================================================================

// ── DB Connection ───────────────────────────────────────────────
$host   = 'localhost';
$db     = 'feeddb';
$user   = 'root';
$pass   = '';
$conn   = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// ── Season Detection ────────────────────────────────────────────
function getCurrentSeason(): string {
    $m = (int)date('n');
    if (in_array($m, [12,1,2]))   return 'Winter';
    if (in_array($m, [3,4,5]))    return 'Summer';
    if (in_array($m, [6,7,8,9])) return 'Monsoon';
    return 'Post-Harvest';
}

$seasons       = ['Winter','Summer','Monsoon','Post-Harvest'];
$currentSeason = getCurrentSeason();
$viewSeason    = isset($_GET['season']) && in_array($_GET['season'], $seasons)
               ? $_GET['season'] : $currentSeason;

// ── Season Meta ─────────────────────────────────────────────────
$seasonMeta = [
    'Winter'      => ['months'=>'Dec · Jan · Feb','icon'=>'❄️','desc'=>'Peak dairy & layer season','color'=>'#1e40af','light'=>'#dbeafe','gradient'=>'linear-gradient(135deg,#1e3a8a 0%,#1e40af 50%,#3b82f6 100%)','text'=>'#bfdbfe'],
    'Summer'      => ['months'=>'Mar · Apr · May','icon'=>'☀️','desc'=>'Peak growth feed season','color'=>'#b45309','light'=>'#fef3c7','gradient'=>'linear-gradient(135deg,#92400e 0%,#b45309 50%,#f59e0b 100%)','text'=>'#fde68a'],
    'Monsoon'     => ['months'=>'Jun · Jul · Aug · Sep','icon'=>'🌧️','desc'=>'Broiler off-season · Roughage demand','color'=>'#065f46','light'=>'#d1fae5','gradient'=>'linear-gradient(135deg,#064e3b 0%,#065f46 50%,#059669 100%)','text'=>'#a7f3d0'],
    'Post-Harvest'=> ['months'=>'Oct · Nov','icon'=>'🌾','desc'=>'Festival & broiler peak','color'=>'#7c2d12','light'=>'#ffedd5','gradient'=>'linear-gradient(135deg,#7c2d12 0%,#c2410c 50%,#ea580c 100%)','text'=>'#fed7aa'],
];
$meta = $seasonMeta[$viewSeason];

// ── Priority Meta ───────────────────────────────────────────────
$priorityMeta = [
    'Critical'=> ['color'=>'#dc2626','bg'=>'#fef2f2','border'=>'#fca5a5','badge'=>'#991b1b'],
    'High'    => ['color'=>'#d97706','bg'=>'#fffbeb','border'=>'#fcd34d','badge'=>'#92400e'],
    'Medium'  => ['color'=>'#2563eb','bg'=>'#eff6ff','border'=>'#93c5fd','badge'=>'#1e40af'],
    'Low'     => ['color'=>'#16a34a','bg'=>'#f0fdf4','border'=>'#86efac','badge'=>'#14532d'],
];

// ── Summary Stats per season ─────────────────────────────────────
$summaryRes = $conn->query("
    SELECT
        fi.peak_season,
        COUNT(*)                                         AS total_products,
        SUM(CASE WHEN fi.peak_season = '$viewSeason' THEN 1 ELSE 0 END) AS peak_count,
        SUM(CASE WHEN fi.off_season  = '$viewSeason' THEN 1 ELSE 0 END) AS off_count,
        SUM(CASE WHEN fi.peak_season = 'All Year'    THEN 1 ELSE 0 END) AS allyear_count
    FROM feedinventory fi WHERE fi.status='Active'
");
$stats = ['peak'=>0,'off'=>0,'allyear'=>0,'shoulder'=>0,'total'=>0];
while($r = $summaryRes->fetch_assoc()){
    $stats['total'] += $r['total_products'];
}
// Simpler individual counts
$r1 = $conn->query("SELECT COUNT(*) c FROM feedinventory WHERE status='Active' AND peak_season='$viewSeason'")->fetch_assoc();
$r2 = $conn->query("SELECT COUNT(*) c FROM feedinventory WHERE status='Active' AND off_season='$viewSeason'")->fetch_assoc();
$r3 = $conn->query("SELECT COUNT(*) c FROM feedinventory WHERE status='Active' AND peak_season='All Year'")->fetch_assoc();
$r4 = $conn->query("SELECT COUNT(*) c FROM feedinventory WHERE status='Active'")->fetch_assoc();
$stats['peak']    = $r1['c'];
$stats['off']     = $r2['c'];
$stats['allyear'] = $r3['c'];
$stats['total']   = $r4['c'];
$stats['shoulder'] = $stats['total'] - $stats['peak'] - $stats['off'] - $stats['allyear'];

// ── Production Plan Data ─────────────────────────────────────────
$planData = $conn->query("
    SELECT
        fi.fid, fi.fname, fi.cat, fi.uprice, fi.stock,
        fi.peak_season, fi.off_season, fi.seasonal_demand,
        spp.expected_demand, spp.recommended_production_qty,
        GREATEST(0, spp.expected_demand - fi.stock) AS units_to_produce,
        spp.production_priority, spp.notes,
        CASE
            WHEN fi.stock >= spp.expected_demand           THEN 'Sufficient'
            WHEN fi.stock >= spp.expected_demand * 0.5     THEN 'Moderate'
            ELSE 'Low Stock'
        END AS stock_status,
        ROUND((fi.stock / NULLIF(spp.expected_demand,0))*100,1) AS coverage_pct
    FROM seasonal_production_plan spp
    JOIN feedinventory fi ON spp.fid = fi.fid
    WHERE spp.season = '$viewSeason' AND fi.status = 'Active'
    ORDER BY FIELD(spp.production_priority,'Critical','High','Medium','Low'),
             spp.expected_demand DESC
");

// Fallback if production plan not yet populated
$hasPlan = $planData && $planData->num_rows > 0;

// ── Storefront Preview (what customers see) ─────────────────────
$storefrontData = $conn->query("
    SELECT fid, fname, cat, uprice, stock, peak_season, off_season, seasonal_demand,
        CASE
            WHEN peak_season = '$viewSeason' THEN 'HOT THIS SEASON'
            WHEN peak_season = 'All Year'    THEN 'ALWAYS AVAILABLE'
            ELSE 'AVAILABLE'
        END AS badge_label,
        CASE
            WHEN peak_season = '$viewSeason' THEN 1
            WHEN peak_season = 'All Year'    THEN 2
            ELSE 3
        END AS sort_order
    FROM feedinventory
    WHERE status = 'Active' AND off_season != '$viewSeason'
    ORDER BY sort_order, seasonal_demand DESC
");

// ── Season Calendar (which products peak in which season) ───────
$calendarData = [];
foreach($seasons as $s) {
    $res = $conn->query("
        SELECT fname, cat, seasonal_demand, peak_season
        FROM feedinventory
        WHERE status='Active' AND peak_season='$s'
        ORDER BY seasonal_demand DESC LIMIT 6
    ");
    while($row = $res->fetch_assoc()) $calendarData[$s][] = $row;
}
// All Year products
$allYearRes = $conn->query("SELECT fname, cat, seasonal_demand FROM feedinventory WHERE status='Active' AND peak_season='All Year' ORDER BY seasonal_demand DESC LIMIT 5");
while($row = $allYearRes->fetch_assoc()) $calendarData['All Year'][] = $row;

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Season Report — Sengam Feeds</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
/* ── Reset & Base ─────────────────────────────────────────────── */
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --season-color: <?= $meta['color'] ?>;
  --season-light: <?= $meta['light'] ?>;
  --season-gradient: <?= $meta['gradient'] ?>;
  --season-text: <?= $meta['text'] ?>;
  --bg:#f8f7f4;
  --surface:#ffffff;
  --surface2:#f1efeb;
  --ink:#18181b;
  --ink2:#52525b;
  --ink3:#a1a1aa;
  --radius:16px;
  --shadow:0 4px 24px rgba(0,0,0,.08);
  --shadow-lg:0 12px 48px rgba(0,0,0,.14);
  /* Sengam Feeds brand accent */
  --brand:#15803d;
  --brand-dark:#14532d;
}
html{font-size:16px;scroll-behavior:smooth}
body{
  font-family:'DM Sans',sans-serif;
  background:var(--bg);
  color:var(--ink);
  min-height:100vh;
  line-height:1.6;
}

/* ── Layout ───────────────────────────────────────────────────── */
.wrap{max-width:1380px;margin:0 auto;padding:0 28px}

/* ── Header ───────────────────────────────────────────────────── */
.site-header{
  background:var(--season-gradient);
  padding:40px 0 60px;
  position:relative;
  overflow:hidden;
}
.site-header::before{
  content:'';
  position:absolute;inset:0;
  background:url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.04'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
}
/* Decorative leaf watermark */
.site-header::after{
  content:'🌿';
  position:absolute;
  right:-20px;bottom:-30px;
  font-size:180px;opacity:.06;
  transform:rotate(-20deg);
  pointer-events:none;
}
.header-inner{
  display:flex;align-items:flex-start;justify-content:space-between;
  gap:24px;flex-wrap:wrap;
}
.header-brand{display:flex;align-items:center;gap:16px}
.brand-icon{
  width:64px;height:64px;
  background:rgba(255,255,255,.15);
  border:2px solid rgba(255,255,255,.35);
  border-radius:16px;
  display:grid;place-items:center;
  font-size:30px;backdrop-filter:blur(8px);
  box-shadow:0 4px 16px rgba(0,0,0,.15);
}
.brand-wordmark{display:flex;flex-direction:column;gap:2px}
.brand-name{
  font-family:'Playfair Display',serif;
  font-size:1.45rem;font-weight:900;
  color:#ffffff;
  letter-spacing:.02em;
  line-height:1;
}
.brand-tagline{
  font-size:.72rem;
  color:rgba(255,255,255,.65);
  font-weight:500;
  letter-spacing:.12em;
  text-transform:uppercase;
}
.brand-divider{
  width:1px;height:44px;
  background:rgba(255,255,255,.25);
  margin:0 4px;
}
.brand-panel-label{
  font-size:.78rem;color:rgba(255,255,255,.55);
  font-weight:500;letter-spacing:.06em;
  text-transform:uppercase;
  align-self:center;
}
.header-title{text-align:right}
.header-title h1{
  font-family:'Playfair Display',serif;
  font-size:clamp(2rem,4vw,3.2rem);
  font-weight:900;color:#fff;
  line-height:1.1;
}
.header-title .season-badge{
  display:inline-flex;align-items:center;gap:8px;
  background:rgba(255,255,255,.15);
  border:1px solid rgba(255,255,255,.3);
  border-radius:100px;
  padding:6px 16px;
  font-size:.875rem;color:var(--season-text);
  font-weight:500;margin-top:10px;
  backdrop-filter:blur(8px);
}
.header-title .season-badge .dot{
  width:8px;height:8px;border-radius:50%;
  background:var(--season-text);
  animation:pulse 2s infinite;
}
@keyframes pulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.5;transform:scale(1.3)}}
.header-meta{
  font-size:.8rem;color:rgba(255,255,255,.5);margin-top:6px;
}

/* ── Season Nav ───────────────────────────────────────────────── */
.season-nav{
  display:flex;gap:0;
  background:var(--surface);
  border-radius:0 0 var(--radius) var(--radius);
  box-shadow:var(--shadow);
  overflow:hidden;
  position:sticky;top:0;z-index:100;
  border-bottom:3px solid var(--season-light);
}
.season-tab{
  flex:1;display:flex;align-items:center;justify-content:center;gap:8px;
  padding:14px 12px;
  text-decoration:none;
  font-size:.85rem;font-weight:600;
  color:var(--ink2);
  border-bottom:3px solid transparent;
  margin-bottom:-3px;
  transition:all .2s;
  background:transparent;
}
.season-tab:hover{background:var(--season-light);color:var(--season-color)}
.season-tab.active{
  color:var(--season-color);
  border-bottom-color:var(--season-color);
  background:var(--season-light);
}
.season-tab .tab-icon{font-size:1.1rem}
.season-tab .current-pill{
  font-size:.6rem;background:var(--season-color);color:#fff;
  padding:1px 6px;border-radius:100px;font-weight:700;
  letter-spacing:.05em;
}

/* ── Section Titles ───────────────────────────────────────────── */
.section-head{
  display:flex;align-items:center;justify-content:space-between;
  margin-bottom:24px;gap:16px;flex-wrap:wrap;
}
.section-title{
  font-family:'Playfair Display',serif;
  font-size:1.5rem;font-weight:700;
  display:flex;align-items:center;gap:10px;
}
.section-title .accent-line{
  display:inline-block;width:4px;height:28px;
  background:var(--season-color);border-radius:2px;
}
.section-desc{font-size:.875rem;color:var(--ink2);margin-top:4px}

/* ── Stats Cards ──────────────────────────────────────────────── */
.stats-grid{
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
  gap:16px;margin:32px 0;
}
.stat-card{
  background:var(--surface);
  border-radius:var(--radius);
  padding:24px;
  box-shadow:var(--shadow);
  border:1px solid #e4e4e7;
  position:relative;overflow:hidden;
  transition:transform .2s,box-shadow .2s;
}
.stat-card:hover{transform:translateY(-3px);box-shadow:var(--shadow-lg)}
.stat-card::before{
  content:'';position:absolute;
  top:0;left:0;right:0;height:4px;
  background:var(--card-accent,var(--season-color));
}
.stat-icon{font-size:2rem;margin-bottom:8px}
.stat-label{font-size:.75rem;font-weight:600;color:var(--ink3);text-transform:uppercase;letter-spacing:.08em}
.stat-value{
  font-family:'Playfair Display',serif;
  font-size:2.5rem;font-weight:900;
  line-height:1;margin:4px 0 2px;
  color:var(--card-accent,var(--season-color));
}
.stat-sub{font-size:.8rem;color:var(--ink2)}

/* ── Production Table ─────────────────────────────────────────── */
.table-wrap{
  background:var(--surface);
  border-radius:var(--radius);
  box-shadow:var(--shadow);
  border:1px solid #e4e4e7;
  overflow:hidden;margin-bottom:40px;
}
.table-toolbar{
  display:flex;align-items:center;justify-content:space-between;
  padding:20px 24px;border-bottom:1px solid #f1efeb;gap:12px;flex-wrap:wrap;
}
.toolbar-filters{display:flex;gap:8px;flex-wrap:wrap}
.filter-btn{
  padding:6px 14px;border-radius:100px;
  border:1.5px solid #e4e4e7;background:transparent;
  font-size:.8rem;font-weight:600;cursor:pointer;
  color:var(--ink2);transition:all .15s;
  font-family:'DM Sans',sans-serif;
}
.filter-btn:hover,.filter-btn.active{
  background:var(--season-color);border-color:var(--season-color);color:#fff;
}
.search-box{
  display:flex;align-items:center;gap:8px;
  background:var(--bg);border:1.5px solid #e4e4e7;
  border-radius:100px;padding:6px 16px;
}
.search-box input{
  border:none;background:transparent;outline:none;
  font-family:'DM Sans',sans-serif;font-size:.875rem;color:var(--ink);
  width:200px;
}
table{width:100%;border-collapse:collapse}
thead th{
  padding:14px 18px;text-align:left;
  font-size:.72rem;font-weight:700;
  color:var(--ink2);
  text-transform:uppercase;letter-spacing:.1em;
  background:var(--bg);border-bottom:2px solid #e4e4e7;
  white-space:nowrap;
}
tbody tr{
  border-bottom:1px solid #f4f4f5;
  transition:background .15s;
}
tbody tr:last-child{border-bottom:none}
tbody tr:hover{background:#fafafa}
td{padding:14px 18px;font-size:.875rem;vertical-align:middle}
.td-product{
  display:flex;flex-direction:column;gap:2px;
}
.td-product .pname{font-weight:600;color:var(--ink)}
.td-product .pcat{font-size:.75rem;color:var(--ink3)}

/* Priority Badge */
.priority-badge{
  display:inline-flex;align-items:center;gap:5px;
  padding:4px 10px;border-radius:100px;
  font-size:.72rem;font-weight:700;letter-spacing:.06em;
  text-transform:uppercase;
}

/* Stock Bar */
.stock-bar-wrap{min-width:140px}
.stock-bar-track{
  height:6px;background:#f1efeb;border-radius:3px;
  margin-top:4px;overflow:hidden;
}
.stock-bar-fill{
  height:100%;border-radius:3px;
  transition:width .6s cubic-bezier(.4,0,.2,1);
}
.stock-label{font-size:.72rem;color:var(--ink2);display:flex;justify-content:space-between}

/* Stock Status Chip */
.status-chip{
  padding:3px 10px;border-radius:100px;
  font-size:.72rem;font-weight:600;
}

/* Demand Meter */
.demand-dots{display:flex;gap:3px;margin-top:3px}
.demand-dot{
  width:8px;height:8px;border-radius:50%;
  background:#e4e4e7;transition:background .2s;
}
.demand-dot.filled{background:var(--season-color)}

/* ── Season Calendar ──────────────────────────────────────────── */
.calendar-grid{
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(280px,1fr));
  gap:20px;margin-bottom:40px;
}
.cal-card{
  border-radius:var(--radius);
  overflow:hidden;
  box-shadow:var(--shadow);
  border:1px solid #e4e4e7;
}
.cal-header{
  padding:20px;
  display:flex;align-items:center;gap:12px;
}
.cal-icon{font-size:1.8rem}
.cal-title{
  font-family:'Playfair Display',serif;
  font-size:1.1rem;font-weight:700;color:#fff;
}
.cal-months{font-size:.72rem;color:rgba(255,255,255,.6);margin-top:2px}
.cal-body{padding:16px;background:var(--surface)}
.cal-product-row{
  display:flex;align-items:center;justify-content:space-between;
  padding:8px 10px;border-radius:8px;margin-bottom:4px;
  background:var(--bg);
  transition:background .15s;
}
.cal-product-row:hover{background:var(--season-light)}
.cal-product-name{font-size:.8rem;font-weight:500}
.cal-product-cat{font-size:.68rem;color:var(--ink3)}
.cal-demand-pct{
  font-family:'DM Mono',monospace;
  font-size:.75rem;font-weight:500;
  color:var(--season-color);
}
.cal-empty{font-size:.8rem;color:var(--ink3);padding:8px 10px;font-style:italic}

/* ── Storefront Preview ───────────────────────────────────────── */
.storefront-grid{
  display:grid;
  grid-template-columns:repeat(auto-fill,minmax(240px,1fr));
  gap:20px;margin-bottom:40px;
}
.sf-card{
  background:var(--surface);border-radius:var(--radius);
  box-shadow:var(--shadow);border:1px solid #e4e4e7;
  overflow:hidden;position:relative;
  transition:transform .2s,box-shadow .2s;
}
.sf-card:hover{transform:translateY(-4px);box-shadow:var(--shadow-lg)}
.sf-badge{
  position:absolute;top:12px;right:12px;
  font-size:.65rem;font-weight:700;letter-spacing:.08em;
  padding:3px 10px;border-radius:100px;
  text-transform:uppercase;
}
.sf-badge.hot{background:var(--season-color);color:#fff}
.sf-badge.always{background:#16a34a;color:#fff}
.sf-badge.avail{background:#e4e4e7;color:var(--ink2)}
.sf-img{
  width:100%;height:120px;background:var(--season-light);
  display:grid;place-items:center;font-size:2.5rem;
  border-bottom:1px solid #f1efeb;
}
.sf-body{padding:14px}
.sf-name{font-weight:600;font-size:.9rem;margin-bottom:2px}
.sf-cat{font-size:.72rem;color:var(--ink3);margin-bottom:10px}
.sf-footer{
  display:flex;align-items:center;justify-content:space-between;
}
.sf-price{
  font-family:'Playfair Display',serif;
  font-size:1.1rem;font-weight:700;color:var(--season-color);
}
.sf-stock{font-size:.72rem;color:var(--ink3)}

/* ── No Data ──────────────────────────────────────────────────── */
.empty-state{
  text-align:center;padding:60px 20px;
  background:var(--surface);border-radius:var(--radius);
  border:2px dashed #e4e4e7;
}
.empty-icon{font-size:3rem;margin-bottom:12px}
.empty-title{font-family:'Playfair Display',serif;font-size:1.4rem;margin-bottom:8px}
.empty-desc{color:var(--ink2);font-size:.875rem}
.btn-primary{
  display:inline-block;margin-top:16px;
  padding:10px 24px;border-radius:100px;
  background:var(--season-color);color:#fff;
  font-family:'DM Sans',sans-serif;font-weight:600;font-size:.875rem;
  text-decoration:none;border:none;cursor:pointer;
  transition:opacity .15s;
}
.btn-primary:hover{opacity:.85}

/* ── Page Sections ────────────────────────────────────────────── */
.page-section{padding:36px 0}
.page-section + .page-section{border-top:1px solid #e4e4e7}

/* ── Responsive ───────────────────────────────────────────────── */
@media(max-width:768px){
  .header-inner{flex-direction:column}
  .header-title{text-align:left}
  .season-nav{overflow-x:auto}
  .season-tab .tab-label{display:none}
  .table-wrap{overflow-x:auto}
  table{min-width:700px}
}

/* ── Animations ───────────────────────────────────────────────── */
@keyframes fadeUp{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}
.stat-card,.cal-card,.sf-card{animation:fadeUp .4s ease both}
.stat-card:nth-child(2){animation-delay:.05s}
.stat-card:nth-child(3){animation-delay:.1s}
.stat-card:nth-child(4){animation-delay:.15s}
.stat-card:nth-child(5){animation-delay:.2s}
</style>
</head>
<body>

<!-- ══ HEADER ════════════════════════════════════════════════════ -->
<header class="site-header">
  <div class="wrap">
    <div class="header-inner">

      <!-- Brand -->
      <div class="header-brand">
        <div class="brand-icon">🌾</div>
        <div class="brand-wordmark">
          <div class="brand-name">Sengam Feeds</div>
          <div class="brand-tagline">Quality Feed · Trusted Growth</div>
        </div>
        <div class="brand-divider"></div>
        <div class="brand-panel-label">Admin Panel</div>
      </div>

      <!-- Title -->
      <div class="header-title">
        <h1>Season Report</h1>
        <div>
          <span class="season-badge">
            <span class="dot"></span>
            <?= $meta['icon'] ?> <?= $viewSeason ?> — <?= $meta['months'] ?>
          </span>
        </div>
        <div class="header-meta"><?= date('l, d F Y') ?> · Auto-detected: <?= $currentSeason ?></div>
      </div>

    </div>
  </div>
</header>

<!-- ══ SEASON NAV ═════════════════════════════════════════════════ -->
<nav class="season-nav">
  <?php
  $tabMeta = [
    'Winter'      =>['icon'=>'❄️','label'=>'Winter'],
    'Summer'      =>['icon'=>'☀️','label'=>'Summer'],
    'Monsoon'     =>['icon'=>'🌧️','label'=>'Monsoon'],
    'Post-Harvest'=>['icon'=>'🌾','label'=>'Post-Harvest'],
  ];
  foreach($seasons as $s):
    $isActive  = $s === $viewSeason;
    $isCurrent = $s === $currentSeason;
  ?>
  <a href="?season=<?= urlencode($s) ?>"
     class="season-tab <?= $isActive ? 'active' : '' ?>"
     style="<?= $isActive ? '--season-color:'.$seasonMeta[$s]['color'].';--season-light:'.$seasonMeta[$s]['light'] : '' ?>">
    <span class="tab-icon"><?= $tabMeta[$s]['icon'] ?></span>
    <span class="tab-label"><?= $tabMeta[$s]['label'] ?></span>
    <?php if($isCurrent): ?><span class="current-pill">NOW</span><?php endif ?>
  </a>
  <?php endforeach ?>
</nav>

<!-- ══ MAIN ═══════════════════════════════════════════════════════ -->
<main class="wrap">

  <!-- ── STATS STRIP ──────────────────────────────────────────── -->
  <div class="stats-grid" style="margin-top:32px">
    <div class="stat-card" style="--card-accent:<?= $meta['color'] ?>">
      <div class="stat-icon"><?= $meta['icon'] ?></div>
      <div class="stat-label">Current Season</div>
      <div class="stat-value" style="font-size:1.6rem"><?= $viewSeason ?></div>
      <div class="stat-sub"><?= $meta['desc'] ?></div>
    </div>
    <div class="stat-card" style="--card-accent:#dc2626">
      <div class="stat-icon">🔥</div>
      <div class="stat-label">Peak Products</div>
      <div class="stat-value"><?= $stats['peak'] ?></div>
      <div class="stat-sub">Critical/High priority this season</div>
    </div>
    <div class="stat-card" style="--card-accent:#16a34a">
      <div class="stat-icon">📆</div>
      <div class="stat-label">All Year Products</div>
      <div class="stat-value"><?= $stats['allyear'] ?></div>
      <div class="stat-sub">Steady production year-round</div>
    </div>
    <div class="stat-card" style="--card-accent:#2563eb">
      <div class="stat-icon">📊</div>
      <div class="stat-label">Shoulder Season</div>
      <div class="stat-value"><?= max(0,$stats['shoulder']) ?></div>
      <div class="stat-sub">Moderate production needed</div>
    </div>
    <div class="stat-card" style="--card-accent:#94a3b8">
      <div class="stat-icon">💤</div>
      <div class="stat-label">Off-Season Products</div>
      <div class="stat-value"><?= $stats['off'] ?></div>
      <div class="stat-sub">Reduce / skip production</div>
    </div>
  </div>

  <!-- ── PRODUCTION PLAN ──────────────────────────────────────── -->
  <div class="page-section">
    <div class="section-head">
      <div>
        <div class="section-title">
          <span class="accent-line"></span>
          Production Plan — <?= $viewSeason ?>
        </div>
        <div class="section-desc">
          Sengam Feeds · Recommended production quantities, priorities, and stock gap analysis
        </div>
      </div>
    </div>

    <?php if($hasPlan): ?>
    <div class="table-wrap">
      <div class="table-toolbar">
        <div class="toolbar-filters">
          <button class="filter-btn active" onclick="filterTable('all',this)">All</button>
          <button class="filter-btn" onclick="filterTable('Critical',this)">🔴 Critical</button>
          <button class="filter-btn" onclick="filterTable('High',this)">🟠 High</button>
          <button class="filter-btn" onclick="filterTable('Medium',this)">🔵 Medium</button>
          <button class="filter-btn" onclick="filterTable('Low',this)">🟢 Low</button>
        </div>
        <div class="search-box">
          <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
          <input type="text" id="searchInput" placeholder="Search products…" oninput="searchTable()">
        </div>
      </div>
      <table id="planTable">
        <thead>
          <tr>
            <th>Product</th>
            <th>Priority</th>
            <th>Season Status</th>
            <th>Demand %</th>
            <th>Expected Demand</th>
            <th>Current Stock</th>
            <th>Stock Coverage</th>
            <th>Units to Produce</th>
            <th>Unit Price</th>
          </tr>
        </thead>
        <tbody>
        <?php
        $priorityColors = [
          'Critical'=>['#dc2626','#fef2f2','#fca5a5'],
          'High'    =>['#d97706','#fffbeb','#fcd34d'],
          'Medium'  =>['#2563eb','#eff6ff','#93c5fd'],
          'Low'     =>['#16a34a','#f0fdf4','#86efac'],
        ];
        $stockColors = ['Sufficient'=>'#16a34a','Moderate'=>'#d97706','Low Stock'=>'#dc2626'];
        while($row = $planData->fetch_assoc()):
          $p  = $row['production_priority'];
          $pc = $priorityColors[$p] ?? ['#888','#f8f8f8','#ddd'];
          $coverage = min(100, $row['coverage_pct'] ?? 0);
          $barColor = $coverage >= 100 ? '#16a34a' : ($coverage >= 50 ? '#d97706' : '#dc2626');
          $ss       = $row['stock_status'];
          $sColor   = $stockColors[$ss] ?? '#888';

          // Season status label
          if($row['peak_season'] === $viewSeason)     $ssLabel = '🔥 PEAK';
          elseif($row['off_season'] === $viewSeason)  $ssLabel = '💤 OFF';
          elseif($row['peak_season'] === 'All Year')  $ssLabel = '📆 ALL YEAR';
          else                                         $ssLabel = '〜 SHOULDER';

          // Demand dots (out of 5)
          $dots = round($row['seasonal_demand'] / 20);
        ?>
        <tr data-priority="<?= $p ?>" data-product="<?= strtolower(htmlspecialchars($row['fname'])) ?>">
          <td>
            <div class="td-product">
              <span class="pname"><?= htmlspecialchars($row['fname']) ?></span>
              <span class="pcat"><?= htmlspecialchars($row['cat']) ?></span>
            </div>
          </td>
          <td>
            <span class="priority-badge"
              style="color:<?= $pc[0] ?>;background:<?= $pc[1] ?>;border:1.5px solid <?= $pc[2] ?>">
              <?= $p ?>
            </span>
          </td>
          <td>
            <span style="font-size:.8rem;font-weight:600;color:<?= $pc[0] ?>"><?= $ssLabel ?></span>
          </td>
          <td>
            <div class="demand-dots">
              <?php for($d=1;$d<=5;$d++): ?>
              <div class="demand-dot <?= $d<=$dots?'filled':'' ?>"></div>
              <?php endfor ?>
            </div>
            <div style="font-size:.72rem;color:var(--ink2);margin-top:3px"><?= $row['seasonal_demand'] ?>%</div>
          </td>
          <td>
            <span style="font-family:'DM Mono',monospace;font-weight:500">
              <?= number_format($row['expected_demand']) ?> kg
            </span>
          </td>
          <td>
            <div class="stock-bar-wrap">
              <div class="stock-label">
                <span><?= number_format($row['stock']) ?> kg</span>
                <span style="color:<?= $barColor ?>"><?= $coverage ?>%</span>
              </div>
              <div class="stock-bar-track">
                <div class="stock-bar-fill" style="width:<?= $coverage ?>%;background:<?= $barColor ?>"></div>
              </div>
            </div>
          </td>
          <td>
            <span class="status-chip"
              style="background:<?= $sColor ?>22;color:<?= $sColor ?>;border:1px solid <?= $sColor ?>44">
              <?= $ss ?>
            </span>
          </td>
          <td>
            <strong style="color:<?= $row['units_to_produce']>0 ? '#dc2626' : '#16a34a' ?>;
                           font-family:'DM Mono',monospace">
              <?= $row['units_to_produce'] > 0 ? '+'.number_format($row['units_to_produce']).' kg' : '✓ Stocked' ?>
            </strong>
          </td>
          <td>
            <span style="font-family:'Playfair Display',serif;font-weight:700;color:var(--season-color)">
              ₹<?= number_format($row['uprice'],2) ?>
            </span>
          </td>
        </tr>
        <?php endwhile ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
    <div class="empty-state">
      <div class="empty-icon">📋</div>
      <div class="empty-title">Production plan not yet generated</div>
      <div class="empty-desc">
        Run <code>CALL generate_seasonal_production_plan();</code> in your database first.
      </div>
    </div>
    <?php endif ?>
  </div>

  <!-- ── CUSTOMER STOREFRONT PREVIEW ──────────────────────────── -->
  <div class="page-section">
    <div class="section-head">
      <div>
        <div class="section-title">
          <span class="accent-line"></span>
          Sengam Feeds Storefront — <?= $viewSeason ?>
        </div>
        <div class="section-desc">
          Products visible to customers this season (off-season items are hidden from the storefront)
        </div>
      </div>
    </div>

    <?php if($storefrontData && $storefrontData->num_rows > 0): ?>
    <div class="storefront-grid">
    <?php
    $emojiMap = ['Cattle'=>'🐄','Poultry'=>'🐔','Mineral'=>'💊','Concentrate'=>'🧪','Growth'=>'📈','Starter'=>'🐣','Layer'=>'🥚','Broiler'=>'🍗','Mash'=>'🌾','Pellet'=>'⚙️','Finisher'=>'🏁','Grower'=>'🌱','Dairy'=>'🥛','Beef'=>'🥩','Calf'=>'🐮','Dry'=>'🌿','Lactating'=>'💧','Chick'=>'🐤'];
    while($sf = $storefrontData->fetch_assoc()):
      $badge      = $sf['badge_label'];
      $badgeClass = $badge==='HOT THIS SEASON' ? 'hot' : ($badge==='ALWAYS AVAILABLE' ? 'always' : 'avail');
      $emoji = '🌾';
      foreach($emojiMap as $k=>$e) if(stripos($sf['fname'],$k)!==false||stripos($sf['cat'],$k)!==false){$emoji=$e;break;}
    ?>
    <div class="sf-card">
      <span class="sf-badge <?= $badgeClass ?>"><?= $badge ?></span>
      <div class="sf-img"><?= $emoji ?></div>
      <div class="sf-body">
        <div class="sf-name"><?= htmlspecialchars($sf['fname']) ?></div>
        <div class="sf-cat"><?= htmlspecialchars($sf['cat']) ?></div>
        <div class="sf-footer">
          <div class="sf-price">₹<?= number_format($sf['uprice'],2) ?>/kg</div>
          <div class="sf-stock">Stock: <?= number_format($sf['stock']) ?> kg</div>
        </div>
      </div>
    </div>
    <?php endwhile ?>
    </div>
    <?php else: ?>
    <div class="empty-state">
      <div class="empty-icon">🛒</div>
      <div class="empty-title">No products available this season</div>
      <div class="empty-desc">All active products are in their off-season, or no active products found.</div>
    </div>
    <?php endif ?>
  </div>

  <!-- ── SEASON CALENDAR ──────────────────────────────────────── -->
  <div class="page-section">
    <div class="section-head">
      <div>
        <div class="section-title">
          <span class="accent-line"></span>
          Annual Season Calendar
        </div>
        <div class="section-desc">
          Sengam Feeds product peak seasons — full year at a glance
        </div>
      </div>
    </div>
    <div class="calendar-grid">
    <?php
    $calSeasons = ['Winter','Summer','Monsoon','Post-Harvest','All Year'];
    $calMeta = array_merge($seasonMeta, [
      'All Year'=>['months'=>'Year-round','icon'=>'📆','desc'=>'Consistent demand','gradient'=>'linear-gradient(135deg,#374151 0%,#4b5563 100%)','color'=>'#374151','text'=>'#d1d5db','light'=>'#f3f4f6']
    ]);
    foreach($calSeasons as $cs): $cm = $calMeta[$cs]; ?>
    <div class="cal-card" style="<?= $cs===$viewSeason ? 'box-shadow:0 0 0 3px '.$cm['color'].', 0 12px 48px rgba(0,0,0,.15)' : '' ?>">
      <div class="cal-header" style="background:<?= $cm['gradient'] ?>">
        <div class="cal-icon"><?= $cm['icon'] ?></div>
        <div>
          <div class="cal-title"><?= $cs ?><?= $cs===$viewSeason ? ' ← Now' : '' ?></div>
          <div class="cal-months"><?= $cm['months'] ?></div>
        </div>
      </div>
      <div class="cal-body">
        <?php if(!empty($calendarData[$cs])): ?>
        <?php foreach($calendarData[$cs] as $cp): ?>
        <div class="cal-product-row" style="--season-color:<?= $cm['color'] ?>;--season-light:<?= $cm['light']??'#f8f8f8' ?>">
          <div>
            <div class="cal-product-name"><?= htmlspecialchars($cp['fname']) ?></div>
            <div class="cal-product-cat"><?= htmlspecialchars($cp['cat']) ?></div>
          </div>
          <div class="cal-demand-pct" style="color:<?= $cm['color'] ?>">
            <?= $cp['seasonal_demand'] ?>%
          </div>
        </div>
        <?php endforeach ?>
        <?php else: ?>
        <div class="cal-empty">No products peak in this season</div>
        <?php endif ?>
      </div>
    </div>
    <?php endforeach ?>
    </div>
  </div>

</main>

<!-- ══ FOOTER ════════════════════════════════════════════════════ -->
<footer style="padding:28px 0;margin-top:20px;border-top:1px solid #e4e4e7;background:var(--surface)">
  <div class="wrap" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
    <div style="display:flex;align-items:center;gap:10px">
      <span style="font-size:1.3rem">🌾</span>
      <div>
        <div style="font-size:.85rem;font-weight:700;color:var(--brand)">Sengam Feeds</div>
        <div style="font-size:.72rem;color:var(--ink3)">Quality Feed · Trusted Growth</div>
      </div>
    </div>
    <div style="font-size:.8rem;color:var(--ink3);text-align:center">
      Season Report · <?= date('Y') ?> ·
      Current Season: <strong style="color:var(--season-color)"><?= $currentSeason ?></strong> ·
      Viewing: <strong style="color:var(--season-color)"><?= $viewSeason ?></strong>
    </div>
    <div style="font-size:.72rem;color:var(--ink3)">
      Admin Panel · <?= date('d M Y, h:i A') ?>
    </div>
  </div>
</footer>

<script>
// Filter table by priority
function filterTable(priority, btn){
  document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  document.querySelectorAll('#planTable tbody tr').forEach(row => {
    row.style.display = (priority === 'all' || row.dataset.priority === priority) ? '' : 'none';
  });
}

// Search table
function searchTable(){
  const q = document.getElementById('searchInput').value.toLowerCase();
  document.querySelectorAll('#planTable tbody tr').forEach(row => {
    row.style.display = row.dataset.product.includes(q) ? '' : 'none';
  });
}

// Animate stock bars on load
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.stock-bar-fill').forEach(bar => {
    const w = bar.style.width;
    bar.style.width = '0';
    setTimeout(() => bar.style.width = w, 200);
  });
});
</script>
</body>
</html>