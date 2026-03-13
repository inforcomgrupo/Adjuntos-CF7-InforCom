<?php if ( ! defined( 'ABSPATH' ) ) exit;
$stats_log    = ACF7IC_Log::count();
$unread_notif = ACF7IC_Notifications::count_unread();
$folder_stats = ACF7IC_Storage_Local::get_stats();
$forms        = get_posts( [ 'post_type' => 'wpcf7_contact_form', 'numberposts' => -1 ] );
$drive_ok     = ACF7IC_Storage_Drive::is_connected();
?>
<div class="acf7ic-page">

  <div class="acf7ic-header">
    <div class="acf7ic-header-logo">📎</div>
    <div class="acf7ic-header-info">
      <h1>Adjuntos CF7 — InforCom</h1>
      <small>InforCom Soluciones Web &bull; <a href="https://www.inforcom.pe/plugins" target="_blank" style="color:rgba(255,255,255,0.6)">inforcom.pe/plugins</a></small>
    </div>
    <div class="acf7ic-header-actions">
      <span class="acf7ic-ver-badge">v<?php echo ACF7IC_VERSION; ?></span>
    </div>
  </div>

  <div class="acf7ic-subnav">
    <a class="acf7ic-subnav-item active" href="<?php echo admin_url('admin.php?page=acf7ic'); ?>"><span class="nav-icon">🏠</span> Dashboard</a>
    <a class="acf7ic-subnav-item" href="<?php echo admin_url('admin.php?page=acf7ic-global'); ?>"><span class="nav-icon">⚙️</span> Config Global</a>
    <a class="acf7ic-subnav-item" href="<?php echo admin_url('admin.php?page=acf7ic-forms'); ?>"><span class="nav-icon">📝</span> Por Formulario</a>
    <a class="acf7ic-subnav-item" href="<?php echo admin_url('admin.php?page=acf7ic-log'); ?>"><span class="nav-icon">📊</span> Historial</a>
    <a class="acf7ic-subnav-item" href="<?php echo admin_url('admin.php?page=acf7ic-notifications'); ?>"><span class="nav-icon">🔔</span> Notificaciones <?php if($unread_notif): ?><span class="acf7ic-badge"><?php echo $unread_notif; ?></span><?php endif; ?></a>
    <a class="acf7ic-subnav-item" href="<?php echo admin_url('admin.php?page=acf7ic-drive'); ?>"><span class="nav-icon">☁️</span> Google Drive</a>
  </div>

  <div class="acf7ic-content">

    <!-- ── Estadísticas ── -->
    <div class="acf7ic-dash-grid">
      <div class="acf7ic-stat-card">
        <div class="acf7ic-stat-icon">📁</div>
        <div class="acf7ic-stat-info">
          <h3><?php echo number_format($stats_log); ?></h3>
          <p>Archivos subidos en total</p>
        </div>
      </div>
      <div class="acf7ic-stat-card">
        <div class="acf7ic-stat-icon">🔔</div>
        <div class="acf7ic-stat-info">
          <h3><?php echo $unread_notif; ?></h3>
          <p>Notificaciones sin leer</p>
        </div>
      </div>
      <div class="acf7ic-stat-card">
        <div class="acf7ic-stat-icon">💾</div>
        <div class="acf7ic-stat-info">
          <h3><?php echo $folder_stats['size_human']; ?></h3>
          <p>Espacio en servidor</p>
        </div>
      </div>
      <div class="acf7ic-stat-card">
        <div class="acf7ic-stat-icon">📋</div>
        <div class="acf7ic-stat-info">
          <h3><?php echo count($forms); ?></h3>
          <p>Formularios CF7</p>
        </div>
      </div>
      <div class="acf7ic-stat-card">
        <div class="acf7ic-stat-icon">☁️</div>
        <div class="acf7ic-stat-info">
          <h3 style="font-size:16px!important"><?php echo $drive_ok ? '✅ Conectado' : '❌ No conectado'; ?></h3>
          <p>Google Drive</p>
        </div>
      </div>
    </div>

    <!-- Grid de dos columnas -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;align-items:start">

      <!-- ── Acceso rápido ── -->
      <div style="background:#fff;border:1px solid var(--bd);border-radius:5px;overflow:hidden">
        <div style="background:var(--bg);padding:10px 16px;border-bottom:1px solid var(--bd)">
          <div class="acf7ic-section-title" style="margin:0!important">⚡ Acceso Rápido</div>
        </div>
        <div style="padding:14px 16px;display:flex;flex-wrap:wrap;gap:8px">
          <a href="<?php echo admin_url('admin.php?page=acf7ic-global'); ?>" class="acf7ic-btn acf7ic-btn-primary acf7ic-btn-sm">⚙️ Config Global</a>
          <a href="<?php echo admin_url('admin.php?page=acf7ic-forms'); ?>" class="acf7ic-btn acf7ic-btn-secondary acf7ic-btn-sm">📝 Por Formulario</a>
          <a href="<?php echo admin_url('admin.php?page=acf7ic-log'); ?>" class="acf7ic-btn acf7ic-btn-secondary acf7ic-btn-sm">📊 Historial</a>
          <a href="<?php echo admin_url('admin.php?page=acf7ic-notifications'); ?>" class="acf7ic-btn acf7ic-btn-secondary acf7ic-btn-sm">🔔 Notificaciones</a>
          <a href="<?php echo admin_url('admin.php?page=acf7ic-drive'); ?>" class="acf7ic-btn acf7ic-btn-secondary acf7ic-btn-sm">☁️ Google Drive</a>
        </div>
      </div>

      <!-- ── Carpeta Local ── -->
      <div style="background:#fff;border:1px solid var(--bd);border-radius:5px;overflow:hidden">
        <div style="background:var(--bg);padding:10px 16px;border-bottom:1px solid var(--bd)">
          <div class="acf7ic-section-title" style="margin:0!important">📂 Carpeta Local</div>
        </div>
        <div style="padding:12px 16px;display:grid;gap:7px">
          <div class="acf7ic-path-box">
            <span class="path-label">Ruta:</span>
            <span><?php echo esc_html($folder_stats['path']??'—'); ?></span>
          </div>
          <div class="acf7ic-path-box">
            <span class="path-label">URL:</span>
            <span><?php echo esc_html($folder_stats['url']??'—'); ?></span>
          </div>
          <div class="acf7ic-path-box">
            <span class="path-label">Archivos:</span>
            <span><?php echo number_format($folder_stats['count']??0); ?> archivos · <?php echo $folder_stats['size_human']??'0 B'; ?></span>
          </div>
        </div>
      </div>

      <!-- ── Tags y Shortcodes ── -->
      <div style="background:#fff;border:1px solid var(--bd);border-radius:5px;overflow:hidden">
        <div style="background:var(--bg);padding:10px 16px;border-bottom:1px solid var(--bd)">
          <div class="acf7ic-section-title" style="margin:0!important">🏷️ Tags CF7 y Shortcodes</div>
        </div>
        <div style="padding:14px 16px">
          <div style="font-size:11px;font-weight:700;color:var(--az3);margin-bottom:8px;text-transform:uppercase;letter-spacing:.6px">Tags para Contact Form 7</div>
          <div style="font-size:11px;color:var(--txt2);margin-bottom:5px">Campo opcional:</div>
          <div class="acf7ic-copy-box"><code>[adjunto_cf7 nombre-campo]</code><button type="button" class="acf7ic-copy-btn">📋 Copiar</button></div>
          <div style="font-size:11px;color:var(--txt2);margin:6px 0 5px">Campo requerido (*):</div>
          <div class="acf7ic-copy-box"><code>[adjunto_cf7* nombre-campo]</code><button type="button" class="acf7ic-copy-btn">📋 Copiar</button></div>
          <div style="font-size:11px;font-weight:700;color:var(--az3);margin:12px 0 8px;text-transform:uppercase;letter-spacing:.6px">Shortcodes independientes</div>
          <?php foreach ($forms as $f): ?>
          <div style="font-size:11px;color:var(--txt2);margin-bottom:4px"><?php echo esc_html($f->post_title); ?>:</div>
          <div class="acf7ic-copy-box" style="margin-bottom:6px">
            <code>[acf7ic_uploader form="<?php echo $f->ID; ?>"]</code>
            <button type="button" class="acf7ic-copy-btn">📋 Copiar</button>
          </div>
          <?php endforeach; ?>
          <?php if (empty($forms)): ?>
          <div class="acf7ic-copy-box"><code>[acf7ic_uploader form="ID"]</code><button type="button" class="acf7ic-copy-btn">📋 Copiar</button></div>
          <?php endif; ?>
        </div>
      </div>

      <!-- ── Configuración JSON ── -->
      <div style="background:#fff;border:1px solid var(--bd);border-radius:5px;overflow:hidden">
        <div style="background:var(--bg);padding:10px 16px;border-bottom:1px solid var(--bd)">
          <div class="acf7ic-section-title" style="margin:0!important">📦 Configuración</div>
        </div>
        <div style="padding:14px 16px">
          <p style="color:var(--txt2);font-size:12px;margin:0 0 12px">Exporta o importa toda la configuración en formato JSON para backup o migración.</p>
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <button id="acf7ic-export-btn" class="acf7ic-btn acf7ic-btn-secondary acf7ic-btn-sm">⬇️ Exportar JSON</button>
            <button id="acf7ic-import-btn" class="acf7ic-btn acf7ic-btn-secondary acf7ic-btn-sm">⬆️ Importar JSON</button>
            <input type="file" id="acf7ic-import-file" accept=".json" style="display:none" />
          </div>
        </div>
      </div>

    </div><!-- /grid 2col -->

    <!-- ── Formularios CF7 Detectados (ancho completo) ── -->
    <?php if ( !empty($forms) ): ?>
    <div style="background:#fff;border:1px solid var(--bd);border-radius:5px;overflow:hidden;margin-top:16px">
      <div style="background:var(--bg);padding:10px 16px;border-bottom:1px solid var(--bd)">
        <div class="acf7ic-section-title" style="margin:0!important">📋 Formularios CF7 Detectados</div>
      </div>
      <div style="overflow-x:auto">
        <table class="acf7ic-table" style="min-width:400px">
          <thead><tr><th>Formulario</th><th>ID</th><th>Acción</th></tr></thead>
          <tbody>
          <?php foreach ($forms as $f): ?>
          <tr>
            <td><?php echo esc_html($f->post_title); ?></td>
            <td><code class="acf7ic-code"><?php echo $f->ID; ?></code></td>
            <td><a href="<?php echo admin_url('admin.php?page=acf7ic-forms&form_id='.$f->ID); ?>" class="acf7ic-btn acf7ic-btn-outline acf7ic-btn-xs">⚙️ Configurar</a></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>

  </div><!-- /content -->
</div><!-- /page -->
