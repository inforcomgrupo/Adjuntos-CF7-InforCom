<?php // drive.php
if (!defined('ABSPATH')) exit; ?>
<div class="acf7ic-page">
  <div class="acf7ic-header"><div class="acf7ic-header-logo">☁️</div><div class="acf7ic-header-info"><h1>Google Drive</h1><small>Conecta tu cuenta para guardar archivos en Drive</small></div></div>
  <div style="padding:20px 24px;max-width:760px">

    <!-- Estado de conexión -->
    <div class="acf7ic-drive-status <?php echo $connected?'connected':'disconnected'; ?>" style="margin-bottom:24px">
      <div class="acf7ic-drive-dot"></div>
      <div>
        <strong style="color:var(--txt)"><?php echo $connected?'✅ Conectado a Google Drive':'❌ No conectado'; ?></strong>
        <?php if ($connected): ?><div style="font-size:12px;color:var(--txt3);margin-top:2px">Token activo y funcionando</div><?php endif; ?>
      </div>
      <?php if ($connected): ?>
      <button id="acf7ic-drive-disconnect" class="acf7ic-btn acf7ic-btn-danger acf7ic-btn-sm" style="margin-left:auto">Desconectar</button>
      <?php endif; ?>
    </div>

    <!-- Paso 1: Credenciales -->
    <div style="background:var(--bg);border:1px solid #07325A;border-radius:10px;padding:24px;margin-bottom:16px">
      <div class="acf7ic-section-title" style="color:#FFC700;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:1px;margin-bottom:16px">Paso 1: Credenciales de Google Cloud Console</div>
      <ol class="acf7ic-steps">
        <li>Ve a <a href="https://console.cloud.google.com" target="_blank" style="color:#00BCFF">console.cloud.google.com</a> y crea un proyecto nuevo</li>
        <li>Activa la API de Google Drive desde "APIs y Servicios"</li>
        <li>Crea credenciales OAuth2 → "ID de cliente OAuth" → "Aplicación web"</li>
        <li>En "URIs de redirección autorizados" agrega: <code class="acf7ic-code"><?php echo admin_url('admin.php?page=acf7ic-drive&acf7ic_oauth=callback'); ?></code></li>
        <li>Copia el Client ID y Client Secret y pégalos abajo</li>
      </ol>
      <div style="display:grid;gap:12px;margin-top:16px">
        <div class="acf7ic-field" style="margin:0">
          <label style="color:#00BCFF;font-size:11px;font-weight:700;display:block;margin-bottom:6px">Client ID</label>
          <input type="text" id="drive_client_id" value="<?php echo esc_attr($client_id); ?>" placeholder="xxxx.apps.googleusercontent.com" style="background:var(--bg);border:1px solid #07325A;border-radius:6px;color:var(--txt);padding:8px 12px;width:100%" />
        </div>
        <div class="acf7ic-field" style="margin:0">
          <label style="color:#00BCFF;font-size:11px;font-weight:700;display:block;margin-bottom:6px">Client Secret</label>
          <input type="password" id="drive_client_secret" value="<?php echo esc_attr($client_sec); ?>" placeholder="GOCSPX-..." style="background:var(--bg);border:1px solid #07325A;border-radius:6px;color:var(--txt);padding:8px 12px;width:100%" />
        </div>
        <button id="acf7ic-save-drive-creds" class="acf7ic-btn acf7ic-btn-primary">💾 Guardar credenciales</button>
      </div>
    </div>

    <!-- Paso 2: Conectar -->
    <?php if ($client_id && $client_sec && !$connected): ?>
    <div style="background:var(--bg);border:1px solid #07325A;border-radius:10px;padding:24px;margin-bottom:16px">
      <div class="acf7ic-section-title" style="color:#FFC700;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:1px;margin-bottom:16px">Paso 2: Conectar con Google</div>
      <a href="<?php echo esc_url($auth_url); ?>" class="acf7ic-btn acf7ic-btn-primary" style="font-size:15px;padding:14px 28px">
        🔗 Conectar con Google Drive
      </a>
      <p style="color:rgba(255,255,255,0.4);font-size:12px;margin-top:10px">Se abrirá una ventana de Google para autorizar el acceso</p>
    </div>
    <?php endif; ?>

    <?php if (isset($_GET['connected'])): ?>
    <div class="acf7ic-notice acf7ic-notice-success">✅ ¡Google Drive conectado exitosamente!</div>
    <?php endif; ?>

    <!-- Paso 3: Seleccionar carpeta -->
    <?php if ($connected): ?>
    <div style="background:var(--bg);border:1px solid #07325A;border-radius:10px;padding:24px">
      <div class="acf7ic-section-title" style="color:#FFC700;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:1px;margin-bottom:16px">Paso 3: Seleccionar carpeta destino</div>
      <div style="margin-bottom:12px">
        <span style="color:#00BCFF;font-size:12px">Carpeta seleccionada: </span>
        <span id="drive_folder_name" style="color:var(--txt);font-size:13px;font-weight:600"><?php echo $folder_id ? '(configurada)' : 'Ninguna'; ?></span>
      </div>
      <input type="hidden" id="drive_folder_id" value="<?php echo esc_attr($folder_id); ?>" />
      <button id="acf7ic-load-folders" class="acf7ic-btn acf7ic-btn-secondary acf7ic-btn-sm" style="margin-bottom:12px">📁 Cargar mis carpetas</button>
      <div id="acf7ic-folder-browser" class="acf7ic-folder-browser"></div>
      <button id="acf7ic-save-folder" class="acf7ic-btn acf7ic-btn-primary" style="margin-top:16px">💾 Guardar carpeta seleccionada</button>
    </div>
    <?php endif; ?>
  </div>
</div>
<script>
jQuery(function($){
  $('#acf7ic-save-drive-creds').on('click',function(){
    $.post(acf7ic_admin.ajax_url,{
      action:'acf7ic_save_drive_config',nonce:acf7ic_admin.nonce,
      client_id:$('#drive_client_id').val(),client_secret:$('#drive_client_secret').val(),
      folder_id:$('#drive_folder_id').val()||''
    },function(r){if(r.success){alert(r.data.message);location.reload();}});
  });
  $('#acf7ic-save-folder').on('click',function(){
    $.post(acf7ic_admin.ajax_url,{
      action:'acf7ic_save_drive_config',nonce:acf7ic_admin.nonce,
      client_id:'<?php echo esc_js($client_id); ?>',client_secret:'<?php echo esc_js($client_sec); ?>',
      folder_id:$('#drive_folder_id').val()
    },function(r){if(r.success)alert('✓ Carpeta guardada');});
  });
  $('#acf7ic-drive-disconnect').on('click',function(){
    if(!confirm('¿Desconectar Google Drive?'))return;
    $.post(acf7ic_admin.ajax_url,{action:'acf7ic_drive_disconnect',nonce:acf7ic_admin.nonce},function(){location.reload();});
  });
});
</script>
