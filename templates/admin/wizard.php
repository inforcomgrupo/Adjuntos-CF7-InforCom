<?php if (!defined('ABSPATH')) exit; ?>
<div class="acf7ic-page">
  <div class="acf7ic-header">
    <div class="acf7ic-header-logo">🚀</div>
    <div class="acf7ic-header-info">
      <h1>Asistente de Configuración Inicial</h1>
      <small>Adjuntos CF7 - InforCom v<?php echo ACF7IC_VERSION; ?></small>
    </div>
    <div class="acf7ic-header-actions">
      <a href="<?php echo admin_url('admin.php?page=acf7ic'); ?>"
         class="acf7ic-btn acf7ic-btn-ghost acf7ic-btn-sm"
         onclick="<?php echo esc_attr('jQuery.post("'.admin_url('admin-ajax.php').'",{action:"acf7ic_wizard_save",nonce:"'.wp_create_nonce('acf7ic_admin').'"},function(){});'); ?>">
        Saltar asistente →
      </a>
    </div>
  </div>

  <div style="max-width:640px;margin:30px auto;padding:0 20px">

    <!-- Pasos -->
    <div style="display:flex;gap:0;margin-bottom:28px;background:var(--white);border:1.5px solid var(--bd);border-radius:10px;overflow:hidden">
      <?php foreach ([1=>'💾 Almacenamiento',2=>'📁 Archivos',3=>'✅ Listo'] as $n=>$label): ?>
      <div class="acf7ic-wiz-nav" data-step="<?php echo $n; ?>"
           style="flex:1;padding:10px 8px;text-align:center;font-size:11px;font-weight:700;color:var(--txt3);border-right:1px solid var(--bd);cursor:pointer;transition:all .15s;<?php echo $n===1?'color:var(--az3);background:var(--bg);border-bottom:2px solid var(--cel)':''; ?><?php echo $n===3?'border-right:none':''; ?>">
        <?php echo $label; ?>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Formulario -->
    <div style="background:var(--white);border:1.5px solid var(--bd);border-radius:var(--r2);overflow:hidden;box-shadow:var(--sh)">

      <!-- PASO 1: Almacenamiento -->
      <div class="acf7ic-wiz-pane" data-pane="1">
        <div style="padding:20px 24px;border-bottom:1px solid var(--bd);background:var(--bg)">
          <h2 style="margin:0 0 4px;color:var(--az3);font-size:16px">¿Dónde guardar los archivos?</h2>
          <p style="margin:0;color:var(--txt2);font-size:13px">Puedes cambiar esto en cualquier momento desde Configuración Global.</p>
        </div>
        <div style="padding:20px 24px">
          <div class="acf7ic-toggle-wrap">
            <div class="acf7ic-toggle-info">
              <strong>Servidor local</strong>
              <small>Guarda en wp-content/uploads/[carpeta]</small>
            </div>
            <label class="acf7ic-toggle"><input type="checkbox" id="wiz-local" checked><span class="acf7ic-toggle-slider"></span></label>
          </div>
          <div class="acf7ic-field" style="margin-top:12px">
            <label>Nombre de carpeta</label>
            <input type="text" id="wiz-folder" value="adjuntos-cf7" placeholder="adjuntos-cf7" />
          </div>
          <div class="acf7ic-toggle-wrap" style="margin-top:12px">
            <div class="acf7ic-toggle-info">
              <strong>Google Drive</strong>
              <small>Requiere configuración OAuth2 adicional</small>
            </div>
            <label class="acf7ic-toggle"><input type="checkbox" id="wiz-drive"><span class="acf7ic-toggle-slider"></span></label>
          </div>
          <div class="acf7ic-field" style="margin-top:12px">
            <label>Modo de envío por email</label>
            <select id="wiz-email-mode">
              <option value="link">🔗 Enviar link seguro al destinatario (recomendado)</option>
              <option value="attachment">📎 Adjuntar archivo directo al correo</option>
              <option value="both">🔗📎 Ambos (link + adjunto)</option>
            </select>
          </div>
        </div>
      </div>

      <!-- PASO 2: Archivos -->
      <div class="acf7ic-wiz-pane" data-pane="2" style="display:none">
        <div style="padding:20px 24px;border-bottom:1px solid var(--bd);background:var(--bg)">
          <h2 style="margin:0 0 4px;color:var(--az3);font-size:16px">Límites de archivos</h2>
          <p style="margin:0;color:var(--txt2);font-size:13px">Configura cuántos archivos y de qué tamaño se pueden subir.</p>
        </div>
        <div style="padding:20px 24px">
          <div class="acf7ic-field">
            <label>Máximo de archivos por envío</label>
            <div class="acf7ic-slider-wrap">
              <input type="range" class="acf7ic-slider" id="wiz-max-files" min="1" max="20" value="5" data-unit=" archivos" />
              <span class="acf7ic-slider-val">5 archivos</span>
            </div>
          </div>
          <div class="acf7ic-field" style="margin-top:12px">
            <label>Tamaño máximo por archivo</label>
            <div class="acf7ic-slider-wrap">
              <input type="range" class="acf7ic-slider" id="wiz-max-size" min="1" max="50" value="10" data-unit=" MB" />
              <span class="acf7ic-slider-val">10 MB</span>
            </div>
          </div>
          <div class="acf7ic-field" style="margin-top:12px">
            <label>Tipos de archivo permitidos</label>
            <div style="display:flex;flex-wrap:wrap;gap:5px;margin-top:6px" id="wiz-types">
              <?php foreach (['jpg','jpeg','png','gif','webp','pdf','doc','docx','xls','xlsx','zip','rar'] as $t): ?>
              <label style="display:flex;align-items:center;gap:4px;background:var(--bg);border:1.5px solid var(--bd);border-radius:20px;padding:3px 9px;font-size:11px;cursor:pointer" class="wiz-type-chip">
                <input type="checkbox" value="<?php echo $t; ?>" <?php echo in_array($t,['jpg','jpeg','png','gif','webp','pdf','doc','docx','zip'])?'checked':''; ?> style="display:none" />
                <span class="wiz-dot" style="width:5px;height:5px;border-radius:50%;background:var(--bd2)"></span>
                .<?php echo $t; ?>
              </label>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- PASO 3: Listo -->
      <div class="acf7ic-wiz-pane" data-pane="3" style="display:none">
        <div style="padding:40px 24px;text-align:center">
          <div style="font-size:56px;margin-bottom:14px">🎉</div>
          <h2 style="color:var(--az3);margin:0 0 10px;font-size:20px">¡Todo listo!</h2>
          <p style="color:var(--txt2);font-size:14px;margin:0 0 20px">El plugin está configurado y listo para usar.</p>
          <div class="acf7ic-notice acf7ic-notice-success" style="text-align:left;margin-bottom:16px">
            <span>✅</span>
            <span>Agrega el tag <code class="acf7ic-code">[adjunto_cf7 archivos]</code> en cualquier formulario CF7 para habilitar la carga de archivos.</span>
          </div>
          <div class="acf7ic-notice acf7ic-notice-info" style="text-align:left">
            <span>💡</span>
            <span>Desde <strong>Configuración Global</strong> puedes ajustar textos, colores, errores y mucho más.</span>
          </div>
        </div>
      </div>

      <!-- Footer con botones -->
      <div style="padding:14px 24px;border-top:2px solid var(--bd);background:var(--bg);display:flex;align-items:center;justify-content:space-between">
        <button type="button" id="wiz-prev" class="acf7ic-btn acf7ic-btn-secondary" style="display:none">← Anterior</button>
        <span></span>
        <div style="display:flex;gap:9px;align-items:center">
          <span id="wiz-step-lbl" style="font-size:11px;color:var(--txt3)">Paso 1 de 3</span>
          <button type="button" id="wiz-next" class="acf7ic-btn acf7ic-btn-primary">Siguiente →</button>
          <button type="button" id="wiz-finish" class="acf7ic-btn acf7ic-btn-save" style="display:none">✅ Ir al panel</button>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
jQuery(function($){
  var step = 1, total = 3;

  function gotoStep(n) {
    step = n;
    $('.acf7ic-wiz-pane').hide().filter('[data-pane="'+n+'"]').show();
    $('.acf7ic-wiz-nav').css({color:'var(--txt3)',background:'',borderBottom:'none'});
    $('.acf7ic-wiz-nav[data-step="'+n+'"]').css({color:'var(--az3)',background:'var(--bg)',borderBottom:'2px solid var(--cel)'});
    $('#wiz-prev').toggle(n > 1);
    $('#wiz-next').toggle(n < total);
    $('#wiz-finish').toggle(n === total);
    $('#wiz-step-lbl').text('Paso '+n+' de '+total);
  }

  // Chips de tipos
  $(document).on('click', '.wiz-type-chip', function(){
    var $cb = $(this).find('input');
    var checked = !$cb.prop('checked');
    $cb.prop('checked', checked);
    $(this).css({
      borderColor: checked ? 'var(--cel)' : 'var(--bd)',
      color: checked ? 'var(--cel2)' : ''
    });
    $(this).find('.wiz-dot').css('background', checked ? 'var(--cel)' : 'var(--bd2)');
  });
  // Aplicar estado inicial
  $('.wiz-type-chip').each(function(){
    if ($(this).find('input').prop('checked')) {
      $(this).css({borderColor:'var(--cel)',color:'var(--cel2)'});
      $(this).find('.wiz-dot').css('background','var(--cel)');
    }
  });

  $('#wiz-next').on('click', function(){ if(step < total) gotoStep(step+1); });
  $('#wiz-prev').on('click', function(){ if(step > 1) gotoStep(step-1); });

  $('#wiz-finish').on('click', function(){
    var $btn = $(this);
    $btn.prop('disabled', true).text('⏳ Guardando...');

    var types = [];
    $('#wiz-types input:checked').each(function(){ types.push($(this).val()); });

    $.post(acf7ic_admin.ajax_url, {
      action: 'acf7ic_wizard_save',
      nonce:  acf7ic_admin.nonce,
      data: {
        storage_local:   $('#wiz-local').is(':checked') ? '1' : '0',
        storage_drive:   $('#wiz-drive').is(':checked') ? '1' : '0',
        local_folder:    $('#wiz-folder').val() || 'adjuntos-cf7',
        email_mode:      $('#wiz-email-mode').val(),
        max_files:       $('#wiz-max-files').val(),
        max_size_mb:     $('#wiz-max-size').val(),
        allowed_types:   types
      }
    }, function(res){
      if (res.success) {
        window.location = res.data.redirect;
      } else {
        $btn.prop('disabled', false).text('✅ Ir al panel');
        alert('Error al guardar. Intenta de nuevo.');
      }
    }).fail(function(){
      $btn.prop('disabled', false).text('✅ Ir al panel');
      window.location = '<?php echo admin_url('admin.php?page=acf7ic'); ?>';
    });
  });

  gotoStep(1);
});
</script>
