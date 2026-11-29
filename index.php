<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/ui_layout.php';

if (!empty($_SESSION['mw_visitor_authenticated']) && !empty($_SESSION['mw_visitor_id'])) {
    $visitorId = mw_parse_positive_int($_SESSION['mw_visitor_id']);
    if ($visitorId !== null) {
        header('Location: visitor/dashboard.php');
        exit;
    }
    $_SESSION = [];
}

mw_render_html_head('MemoryWall — Event Photo Sharing & Live Slideshow', '');
?>
<body class="mw-visitor-page" style="display:flex;align-items:center;justify-content:center;">
  <main class="mw-visitor-shell" style="width:100%;">
    <div class="mw-card" style="text-align:center;padding:32px 24px;">
      <div style="display:inline-flex;align-items:center;justify-content:center;width:52px;height:52px;border-radius:14px;background:var(--mw-primary);color:#FFFFFF;margin-bottom:14px;">
        <?php echo mw_svg_icon('camera', 'mw-icon-lg'); ?>
      </div>
      <h1 class="mw-page-title">MemoryWall</h1>
      <p class="mw-subtitle" style="margin-bottom:24px;">Sign in or create a visitor account to scan an event QR code, share photos with event-specific consent, and watch the live slideshow.</p>

      <div style="display:flex;flex-direction:column;gap:12px;">
        <a href="visitor/login.php" class="mw-btn mw-btn-primary mw-btn-block">Visitor Login</a>
        <a href="visitor/register.php" class="mw-btn mw-btn-secondary mw-btn-block">Create Visitor Account</a>
        <a href="admin/login.php" class="mw-btn mw-btn-navy mw-btn-block">Administrator Login</a>
      </div>
    </div>
  </main>
</body>
</html>
