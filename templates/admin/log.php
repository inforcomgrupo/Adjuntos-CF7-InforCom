<?php if (!defined('ABSPATH')) exit;
$total_pages = max(1, ceil($total / 25));
$paged       = max(1, intval($_GET['paged'] ?? 1));
$upload_dir  = wp_upload_dir();
$folder      = ACF7IC_Core::get_option('local_folder', 'adjuntos-cf7');
$folder_base = trailingslashit($upload_dir['baseurl']) . $folder . '/';
?>
<div class="acf7ic-page">

  <div class="acf7ic-header">
    <div class="acf7ic-header-logo">📊</div>
    <div class="acf7ic-header-info">
      <h1>Historial de Archivos</h1>
      <small><?php echo number_format($total); ?> registros en total</small>
    </div>
    <div class="acf7ic-header-actions">
      <button id="acf7ic-clear-log" class="acf7ic-btn acf7ic-btn-danger acf7ic-btn-sm">🗑️ Limpiar todo</button>
      <span class="acf7ic-ver-badge">v<?php echo ACF7IC_VERSION; ?></span>
    </div>
  </div>

  <div class="acf7ic-subnav">
    <a class="acf7ic-subnav-item" href="<?php echo admin_url('admin.php?page=acf7ic'); ?>"><span class="nav-icon">🏠</span> Dashboard</a>
    <a class="acf7ic-subnav-item" href="<?php echo admin_url('admin.php?page=acf7ic-global'); ?>"><span class="nav-icon">⚙️</span> Config Global</a>
    <a class="acf7ic-subnav-item" href="<?php echo admin_url('admin.php?page=acf7ic-forms'); ?>"><span class="nav-icon">📝</span> Por Formulario</a>
    <a class="acf7ic-subnav-item active" href="<?php echo admin_url('admin.php?page=acf7ic-log'); ?>"><span class="nav-icon">📊</span> Historial</a>
    <a class="acf7ic-subnav-item" href="<?php echo admin_url('admin.php?page=acf7ic-notifications'); ?>"><span class="nav-icon">🔔</span> Notificaciones</a>
  </div>

  <div class="acf7ic-content">

    <!-- Filtros -->
    <form method="get" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;margin-bottom:16px;background:var(--white);border:1.5px solid var(--bd);border-radius:10px;padding:12px 16px">
      <input type="hidden" name="page" value="acf7ic-log" />
      <div>
        <div style="font-size:11px;font-weight:600;color:var(--txt2);margin-bottom:4px">📋 Formulario</div>
        <select name="form_id" style="background:var(--white);border:1.5px solid var(--bd);border-radius:6px;color:var(--txt);padding:6px 10px;font-size:12px">
          <option value="">Todos los formularios</option>
          <?php foreach ($forms as $f): ?><option value="<?php echo $f->ID; ?>" <?php selected(intval($_GET['form_id']??0),$f->ID); ?>><?php echo esc_html($f->post_title); ?></option><?php endforeach; ?>
        </select>
      </div>
      <div>
        <div style="font-size:11px;font-weight:600;color:var(--txt2);margin-bottom:4px">📂 Destino</div>
        <select name="destination" style="background:var(--white);border:1.5px solid var(--bd);border-radius:6px;color:var(--txt);padding:6px 10px;font-size:12px">
          <option value="">Todos</option>
          <option value="local"       <?php selected($_GET['destination']??'','local'); ?>>Local</option>
          <option value="drive"       <?php selected($_GET['destination']??'','drive'); ?>>Drive</option>
          <option value="local+drive" <?php selected($_GET['destination']??'','local+drive'); ?>>Ambos</option>
        </select>
      </div>
      <div>
        <div style="font-size:11px;font-weight:600;color:var(--txt2);margin-bottom:4px">📅 Desde</div>
        <input type="date" name="date_from" value="<?php echo esc_attr($_GET['date_from']??''); ?>" style="background:var(--white);border:1.5px solid var(--bd);border-radius:6px;color:var(--txt);padding:6px 10px;font-size:12px" />
      </div>
      <div>
        <div style="font-size:11px;font-weight:600;color:var(--txt2);margin-bottom:4px">📅 Hasta</div>
        <input type="date" name="date_to" value="<?php echo esc_attr($_GET['date_to']??''); ?>" style="background:var(--white);border:1.5px solid var(--bd);border-radius:6px;color:var(--txt);padding:6px 10px;font-size:12px" />
      </div>
      <div style="display:flex;gap:7px;align-items:flex-end">
        <button type="submit" class="acf7ic-btn acf7ic-btn-primary acf7ic-btn-sm">🔍 Filtrar</button>
        <a href="<?php echo admin_url('admin.php?page=acf7ic-log'); ?>" class="acf7ic-btn acf7ic-btn-ghost acf7ic-btn-sm">✕ Limpiar</a>
      </div>
    </form>

    <!-- Tabla -->
    <div class="acf7ic-table-wrap">
      <table class="acf7ic-table">
        <thead>
          <tr>
            <th>Formulario</th>
            <th>Campo</th>
            <th>Nombre del archivo</th>
            <th>Tamaño</th>
            <th>Destino</th>
            <th>Fecha</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($logs)): ?>
          <tr><td colspan="7" style="text-align:center;padding:40px;color:var(--txt3);font-size:14px">No hay registros con los filtros aplicados</td></tr>
          <?php else: ?>
          <?php foreach ($logs as $log):
            $ext       = strtolower(pathinfo($log->file_saved, PATHINFO_EXTENSION));
            $is_img    = in_array($ext, ['jpg','jpeg','png','gif','webp','svg']);
            $is_pdf    = $ext === 'pdf';
            // Build file URL: use stored URL, or reconstruct from file_saved
            $file_url  = '';
            if (!empty($log->file_url) && filter_var($log->file_url, FILTER_VALIDATE_URL)) {
              $file_url = $log->file_url; // URL directa almacenada
            } elseif (!empty($log->file_saved)) {
              $file_url = $folder_base . $log->file_saved; // Reconstruir URL
            }
            $drive_url = !empty($log->drive_url) ? $log->drive_url : '';
            $file_icon = $is_img ? '🖼️' : ($is_pdf ? '📄' : '📎');
          ?>
          <tr data-id="<?php echo intval($log->id); ?>">
            <td>
              <div style="font-weight:600;color:var(--az3);font-size:12px"><?php echo esc_html($log->form_title); ?></div>
              <div style="color:var(--txt3);font-size:10px">#<?php echo $log->form_id; ?></div>
            </td>
            <td><code class="acf7ic-code" style="font-size:10px"><?php echo esc_html($log->field_name); ?></code></td>
            <td>
              <!-- CLIC EN NOMBRE = ABRIR VISOR -->
              <a href="#"
                 class="file-link acf7ic-view-file"
                 data-id="<?php echo intval($log->id); ?>"
                 data-name="<?php echo esc_attr($log->file_name); ?>"
                 data-url="<?php echo esc_attr($file_url); ?>"
                 data-drive-url="<?php echo esc_attr($drive_url); ?>"
                 title="Clic para ver o descargar">
                <?php echo $file_icon; ?> <?php echo esc_html($log->file_name); ?>
              </a>
              <div style="color:var(--txt3);font-size:10px;margin-top:2px"><?php echo esc_html($log->file_saved); ?></div>
            </td>
            <td style="white-space:nowrap;font-size:12px"><?php echo size_format($log->file_size); ?></td>
            <td>
              <?php if ($log->destination === 'local'): ?>
              <span class="acf7ic-badge acf7ic-badge-local">💾 Local</span>
              <?php elseif ($log->destination === 'drive'): ?>
              <span class="acf7ic-badge acf7ic-badge-drive">☁️ Drive</span>
              <?php else: ?>
              <span class="acf7ic-badge acf7ic-badge-both">✅ Ambos</span>
              <?php endif; ?>
            </td>
            <td style="font-size:11px;white-space:nowrap;color:var(--txt2)"><?php echo date_i18n('d/m/Y H:i', strtotime($log->created_at)); ?></td>
            <td>
              <div style="display:flex;gap:4px;align-items:center">
                <?php if ($file_url): ?>
                <a href="<?php echo esc_url($file_url); ?>" target="_blank" title="Ver archivo" class="acf7ic-btn acf7ic-btn-secondary acf7ic-btn-xs">👁️</a>
                <a href="<?php echo esc_url($file_url); ?>" download title="Descargar" class="acf7ic-btn acf7ic-btn-secondary acf7ic-btn-xs">⬇️</a>
                <?php endif; ?>
                <?php if ($drive_url): ?>
                <a href="<?php echo esc_url($drive_url); ?>" target="_blank" title="Ver en Drive" class="acf7ic-btn acf7ic-btn-secondary acf7ic-btn-xs">☁️</a>
                <?php endif; ?>
                <button class="acf7ic-btn acf7ic-btn-danger acf7ic-btn-xs acf7ic-delete-log" data-id="<?php echo intval($log->id); ?>" title="Eliminar registro y archivo">🗑️</button>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Paginación -->
    <?php if ($total_pages > 1): ?>
    <div style="display:flex;gap:5px;margin-top:14px;justify-content:center;flex-wrap:wrap">
      <?php if ($paged > 1): ?>
      <a href="<?php echo add_query_arg('paged', $paged-1); ?>" class="acf7ic-btn acf7ic-btn-secondary acf7ic-btn-sm">← Anterior</a>
      <?php endif; ?>
      <?php for ($i=max(1,$paged-2); $i<=min($total_pages,$paged+2); $i++): ?>
      <a href="<?php echo add_query_arg('paged',$i); ?>"
         style="padding:5px 11px;border-radius:5px;background:<?php echo $i===$paged?'var(--az3)':'var(--white)'; ?>;color:<?php echo $i===$paged?'#fff':'var(--txt2)'; ?>;border:1.5px solid <?php echo $i===$paged?'var(--az3)':'var(--bd)'; ?>;font-size:12px;font-weight:600;text-decoration:none">
        <?php echo $i; ?>
      </a>
      <?php endfor; ?>
      <?php if ($paged < $total_pages): ?>
      <a href="<?php echo add_query_arg('paged', $paged+1); ?>" class="acf7ic-btn acf7ic-btn-secondary acf7ic-btn-sm">Siguiente →</a>
      <?php endif; ?>
    </div>
    <?php endif; ?>

  </div><!-- /content -->
</div><!-- /page -->

<script>
jQuery(function($){
  // Eliminar registro individual
  $(document).on('click', '.acf7ic-delete-log', function(){
    if (!confirm('¿Eliminar este registro? El archivo físico también se eliminará del servidor.')) return;
    var id = $(this).data('id');
    $.post(acf7ic_admin.ajax_url, {
      action: 'acf7ic_delete_log',
      nonce:  acf7ic_admin.nonce,
      ids:    [id]
    }, function(r){
      if (r.success) {
        $('tr[data-id="'+id+'"]').fadeOut(300, function(){ $(this).remove(); });
      } else {
        alert('Error al eliminar');
      }
    });
  });

  // Limpiar todo el log
  $('#acf7ic-clear-log').on('click', function(){
    if (!confirm('¿Eliminar TODOS los registros del historial?')) return;
    $.post(acf7ic_admin.ajax_url, {
      action: 'acf7ic_clear_log',
      nonce:  acf7ic_admin.nonce
    }, function(r){
      if (r.success) location.reload();
    });
  });
});
</script>
