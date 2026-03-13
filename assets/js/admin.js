/**
 * Adjuntos CF7 - InforCom | Admin JS v1.3
 * Fixes: toggle checkbox, modal file viewer, copy buttons
 */
(function($) {
  'use strict';
  const ADM = window.acf7ic_admin || {};

  /* ── Guardar ───────────────────────────────────── */
  $(document).on('click', '.acf7ic-save-btn', function() {
    const $btn    = $(this);
    const action  = $btn.data('action') || 'acf7ic_save_global';
    const $bar    = $btn.closest('.acf7ic-save-bar, .acf7ic-tabs-save');
    const $status = $bar.find('.acf7ic-save-status');
    // save-bar está FUERA del settings-form; buscamos por el panel padre
    const $panel  = $btn.closest('.acf7ic-options-panel');
    const $form   = $panel.length ? $panel.find('.acf7ic-settings-form') : $btn.closest('.acf7ic-settings-form');

    $btn.prop('disabled', true).html('⏳ Guardando...');
    $.post(ADM.ajax_url, {
      action,
      nonce:    ADM.nonce,
      settings: collectSettings($form),
      form_id:  $form.find('[name="form_id"]').val() || 0,
    }, function(res) {
      $btn.prop('disabled', false).html('💾 Guardar cambios');
      if (res.success) {
        $status.html('✓ ' + (res.data?.message || 'Guardado')).removeClass('err').addClass('show ok');
      } else {
        $status.html('✗ ' + (res.data?.message || 'Error al guardar')).removeClass('ok').addClass('show err');
      }
      setTimeout(() => $status.removeClass('show ok err'), 3200);
    }).fail(() => {
      $btn.prop('disabled', false).html('💾 Guardar cambios');
      $status.html('✗ Error de conexión').addClass('show err');
      setTimeout(() => $status.removeClass('show err'), 3200);
    });
  });

  function collectSettings($form) {
    const data = {};
    $form.find('[name]').each(function() {
      const $el = $(this), n = $el.attr('name'), t = $el.attr('type');
      if (!n) return;
      if (t === 'checkbox') {
        if (n.endsWith('[]')) {
          if ($el.is(':checked')) { const k=n.slice(0,-2); if(!data[k])data[k]=[]; data[k].push($el.val()); }
        } else {
          // Siempre enviar 0 o 1
          data[n] = $el.is(':checked') ? '1' : '0';
        }
      } else if (t === 'radio') {
        if ($el.is(':checked')) data[n] = $el.val();
      } else {
        data[n] = $el.val();
      }
    });
    return data;
  }

  /* ── Tabs ──────────────────────────────────────── */
  $(document).on('click', '.acf7ic-tab[data-tab]', function() {
    const target  = $(this).data('tab');
    const $panel  = $(this).closest('.acf7ic-options-panel');
    $panel.find('.acf7ic-tab').removeClass('active');
    $(this).addClass('active');
    $panel.find('.acf7ic-tab-pane').hide()
          .filter('[data-pane="' + target + '"]').show();
    if (window.acf7icPreview) window.acf7icPreview.update();
  });

  /* ── TOGGLE FIX: data-toggle-show ─────────────── */
  // Usa .on('change') limpio sin doble trigger
  $(document).on('change.acf7ic', 'input[data-toggle-show]', function() {
    const target = $(this).data('toggle-show');
    if (!target) return;
    const $target = $(target);
    if ($(this).is(':checked')) {
      $target.slideDown(150);
    } else {
      $target.slideUp(150);
    }
  });

  /* ── Toggle use_global (Por Formulario) ─────────── */
  $(document).on('change', '#acf7ic-use-global-toggle', function() {
    const useG = $(this).is(':checked');
    const $body = $('#acf7ic-form-opts-body');
    const $tabs = $('#acf7ic-form-tabs');
    const $bar  = $('#acf7ic-form-save-bar');
    const $lbl  = $('#acf7ic-mode-label');

    if (useG) {
      $body.css({ opacity: '.35', 'pointer-events': 'none' });
      $tabs.css({ opacity: '.4',  'pointer-events': 'none' });
      $bar.css({  opacity: '.4',  'pointer-events': 'none' });
      $lbl.css('color', 'var(--verde)').text('🌐 Global');
      // Guardar inmediatamente como global
      $.post(ADM.ajax_url, {
        action:   'acf7ic_save_form',
        nonce:    ADM.nonce,
        form_id:  $('[name="form_id"]').val() || 0,
        settings: { use_global: '1' }
      });
    } else {
      $body.css({ opacity: '1', 'pointer-events': 'all' });
      $tabs.css({ opacity: '1', 'pointer-events': 'all' });
      $bar.css({  opacity: '1', 'pointer-events': 'all' });
      $lbl.css('color', 'var(--cel2)').text('✏️ Personalizado');
    }
  });

  /* ── Toggle icon_type: show/hide svg vs custom opts ── */
  $(document).on('change', '[name="icon_type"]', function() {
    const val = $(this).val();
    $('#icon-opts-svg').toggle(val === 'default');
    $('#icon-opts-custom').toggle(val === 'custom');
    preview();
  });

  /* ── Chips ──────────────────────────────────────── */
  $(document).on('change', '.acf7ic-type-chip input', function() {
    $(this).closest('.acf7ic-type-chip').toggleClass('checked', $(this).is(':checked'));
    preview();
  });
  $(document).on('click', '.acf7ic-select-all-btn', function() {
    const $g = $(this).closest('.acf7ic-types-group');
    const $i = $g.find('.acf7ic-type-chip input');
    const all = $i.filter(':checked').length === $i.length;
    $i.prop('checked', !all).each(function() {
      $(this).closest('.acf7ic-type-chip').toggleClass('checked', !all);
    });
    preview();
  });

  /* ── Sliders ────────────────────────────────────── */
  $(document).on('input', '.acf7ic-slider', function() {
    $(this).siblings('.acf7ic-slider-val').text($(this).val() + ($(this).data('unit') || ''));
    preview();
  });

  /* ── Color pickers ──────────────────────────────── */
  $(document).ready(function() {
    initColors();
    initToggles(); // Inicializar estados de toggle al cargar
  });

  function initColors() {
    document.querySelectorAll('.acf7ic-color-input').forEach(function(input) {
      const prev = input.nextElementSibling;
      if (!prev || !prev.classList.contains('acf7ic-color-preview')) return;
      prev.style.background = input.value || '#000';
      prev.addEventListener('click', function() { input.click(); });
      input.addEventListener('input', function() {
        prev.style.background = this.value;
        preview();
      });
    });
  }

  function initToggles() {
    // Aplicar estado inicial de todos los toggles
    document.querySelectorAll('input[data-toggle-show]').forEach(function(input) {
      const target = input.getAttribute('data-toggle-show');
      if (!target) return;
      const $t = $(target);
      if ($t.length) {
        if (input.checked) $t.show();
        else $t.hide();
      }
    });
  }

  /* ── Live preview ──────────────────────────────── */
  $(document).on('input change', '.acf7ic-settings-form [name]', function() {
    preview();
    // Si cambia algún campo de error, actualizar el simulador si hay un error seleccionado
    const n = $(this).attr('name') || '';
    if (n.startsWith('err_') && $('#acf7ic-preview-error-sel').val()) {
      $('#acf7ic-preview-error-sel').trigger('change');
    }
  });
  function preview() {
    if (window.acf7icPreview) window.acf7icPreview.update();
  }

  /* ── SIMULADOR DE ERROR ─────────────────────────── */
  $(document).on('change', '#acf7ic-preview-error-sel', function() {
    const key = $(this).val();
    if (!key) { $('.acf7ic-error-preview-box').empty(); return; }

    const $form  = $('.acf7ic-settings-form');
    const $in    = $form.find('[name="' + key + '"]');
    const tpl    = ($in.length && $in.val()) ? $in.val() : 'Mensaje de error de ejemplo';

    const msg = tpl
      .replace(/\{archivo\}/g, 'documento.exe')
      .replace(/\{tipos\}/g,   '.jpg, .png, .pdf')
      .replace(/\{peso\}/g,    '25MB')
      .replace(/\{maximo\}/g,  '10MB')
      .replace(/\{minimo\}/g,  '1');

    const bg       = $form.find('[name="err_bg"]').val()         || '#FFECE6';
    const clr      = $form.find('[name="err_color"]').val()      || '#7A1A00';
    const bd       = $form.find('[name="err_border"]').val()     || '#FF3600';
    const r        = $form.find('[name="err_radius"]').val()     || '8';
    const txtSize  = $form.find('[name="err_text_size"]').val()  || '12';
    const iconSize = $form.find('[name="err_icon_size"]').val()  || '16';
    const closeClr = $form.find('[name="err_close_color"]').val()|| clr;
    const clsSize  = $form.find('[name="err_close_size"]').val() || '14';

    $('.acf7ic-error-preview-box').html(
      `<div style="background:${bg};color:${clr};border:1px solid ${bd};border-radius:${r}px;` +
      `display:flex;align-items:center;gap:9px;padding:9px 13px">` +
      `<span style="font-size:${iconSize}px">⚠️</span><span style="flex:1;font-size:${txtSize}px">${esc(msg)}</span>` +
      `<button onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;color:${closeClr};opacity:.7;font-size:${clsSize}px">✕</button>` +
      `</div>`
    );
  });

  /* ── COPIAR ─────────────────────────────────────── */
  $(document).on('click', '.acf7ic-copy-btn', function() {
    const $btn = $(this);
    // Prefer data-copy attribute, fall back to sibling code text
    const text = $btn.data('copy') || $btn.closest('.acf7ic-copy-box').find('code').text().trim();
    const orig = $btn.text();
    const done = () => { $btn.text('✓ Copiado').addClass('copied'); setTimeout(() => $btn.text(orig).removeClass('copied'), 2000); };
    if (navigator.clipboard) {
      navigator.clipboard.writeText(text).then(done).catch(() => fallbackCopy(text, done));
    } else {
      fallbackCopy(text, done);
    }
  });
  function fallbackCopy(text, cb) {
    const $t = $('<textarea>').val(text).css({position:'fixed',opacity:0}).appendTo('body');
    $t[0].select(); document.execCommand('copy'); $t.remove(); cb();
  }

  /* ── GALERÍA DE WORDPRESS ───────────────────────── */
  $(document).on('click', '.acf7ic-gallery-btn', function(e) {
    e.preventDefault();
    const $btn       = $(this);
    const targetInput= $btn.data('target-input');  // nombre del input hidden
    const targetPrev = $btn.data('target-preview'); // selector del preview div

    var frame = wp.media({
      title:    'Seleccionar ícono',
      button:   { text: 'Usar esta imagen' },
      multiple: false,
      library:  { type: 'image' }
    });

    frame.on('select', function() {
      var attachment = frame.state().get('selection').first().toJSON();
      var url = attachment.url;
      // Actualizar input hidden en el mismo section
      $btn.closest('.acf7ic-section, .acf7ic-field').find('input[name="' + targetInput + '"]').val(url).trigger('change');
      // Actualizar preview
      var $prev = $(targetPrev);
      $prev.html('<img src="' + url + '" style="max-width:100%;max-height:100%;object-fit:contain" />');
    });

    frame.open();
  });

  /* ── MOSTRAR/OCULTAR FILAS POR TIPO DE ÍCONO ────── */
  $(document).on('change', '#g-icon-type, #f-icon-type', function() {
    var val = $(this).val();
    var prefix = this.id === 'g-icon-type' ? '#g' : '#f';
    $(prefix + '-icon-gallery-row').toggle(val === 'gallery');
    $(prefix + '-icon-url-row').toggle(val === 'custom');
  });

  /* ── MOSTRAR/OCULTAR ANCHO FIJO DEL BOTÓN ────────── */
  $(document).on('change', '#g-btn-width, #f-btn-width', function() {
    var val = $(this).val();
    var prefix = this.id === 'g-btn-width' ? '#g' : '#f';
    $(prefix + '-btn-fixed-opts').toggle(val === 'fixed');
  });

  /* ── MODAL VISOR DE ARCHIVOS ────────────────────── */
  $(document).on('click', '.acf7ic-view-file', function(e) {
    e.preventDefault();
    const url      = $(this).data('url')       || '';
    const name     = $(this).data('name')      || 'Archivo';
    const driveUrl = $(this).data('drive-url') || '';
    const id       = $(this).data('id')        || 0;
    const ext      = name.split('.').pop().toLowerCase();

    const isImg = /^(jpg|jpeg|png|gif|webp|svg)$/i.test(ext);
    const isPdf = ext === 'pdf';

    let bodyHtml = '';
    if (!url && !driveUrl) {
      bodyHtml = `<div class="modal-no-preview"><div class="modal-icon">🔒</div><p style="color:#4A6070;font-size:14px">Archivo no disponible o expirado.</p></div>`;
    } else if (url && isImg) {
      bodyHtml = `<img src="${url}" alt="${esc(name)}" onerror="this.replaceWith(document.createTextNode('No se pudo cargar la imagen'))" />`;
    } else if (url && isPdf) {
      bodyHtml = `<iframe src="${url}" title="${esc(name)}"></iframe>`;
    } else {
      const href = url || driveUrl;
      bodyHtml = `<div class="modal-no-preview">
        <div class="modal-icon">${isPdf?'📄':isImg?'🖼️':'📎'}</div>
        <p style="color:#4A6070;font-size:14px;margin-bottom:14px">${esc(name)}</p>
        <a href="${href}" download class="acf7ic-btn acf7ic-btn-primary acf7ic-btn-sm">⬇️ Descargar archivo</a>
      </div>`;
    }

    $('body').append(`
      <div class="acf7ic-modal-overlay" id="acf7ic-modal">
        <div class="acf7ic-modal">
          <div class="acf7ic-modal-header">
            <span>${isImg?'🖼️':isPdf?'📄':'📎'}</span>
            <h3>${esc(name)}</h3>
            <button class="acf7ic-btn acf7ic-btn-ghost acf7ic-btn-sm acf7ic-modal-close">✕ Cerrar</button>
          </div>
          <div class="acf7ic-modal-body">${bodyHtml}</div>
          <div class="acf7ic-modal-footer">
            ${url     ? `<a href="${url}" download class="acf7ic-btn acf7ic-btn-secondary acf7ic-btn-sm">⬇️ Descargar local</a>` : ''}
            ${driveUrl? `<a href="${driveUrl}" target="_blank" class="acf7ic-btn acf7ic-btn-secondary acf7ic-btn-sm">☁️ Ver en Drive</a>` : ''}
            ${id      ? `<button class="acf7ic-btn acf7ic-btn-danger acf7ic-btn-sm acf7ic-modal-delete" data-id="${id}">🗑️ Eliminar del historial</button>` : ''}
          </div>
        </div>
      </div>`);
  });

  $(document).on('click', '.acf7ic-modal-close', function() {
    $('#acf7ic-modal').remove();
  });
  $(document).on('click', '.acf7ic-modal-overlay', function(e) {
    if (e.target === this) $('#acf7ic-modal').remove();
  });
  $(document).on('keydown', function(e) {
    if (e.key === 'Escape') $('#acf7ic-modal').remove();
  });

  $(document).on('click', '.acf7ic-modal-delete', function() {
    const id = $(this).data('id');
    if (!confirm('¿Eliminar este registro y el archivo del servidor?')) return;
    $.post(ADM.ajax_url, {
      action: 'acf7ic_delete_log',
      nonce:  ADM.nonce,
      ids:    [id]
    }, function(res) {
      if (res.success) {
        $('#acf7ic-modal').remove();
        $('tr[data-id="'+id+'"]').fadeOut(300, function(){ $(this).remove(); });
      } else {
        alert(res.data?.message || 'Error al eliminar');
      }
    });
  });

  /* ── Exportar/Importar ──────────────────────────── */
  $(document).on('click', '#acf7ic-export-btn', function() {
    $.post(ADM.ajax_url, { action: 'acf7ic_export_config', nonce: ADM.nonce }, function(res) {
      if (!res.success) return;
      const blob = new Blob([res.data.json], { type: 'application/json' });
      const url  = URL.createObjectURL(blob);
      const a    = Object.assign(document.createElement('a'), { href: url, download: 'adjuntos-cf7-config-' + new Date().toISOString().slice(0,10) + '.json' });
      a.click(); URL.revokeObjectURL(url);
    });
  });
  $(document).on('click',  '#acf7ic-import-btn',  () => $('#acf7ic-import-file').click());
  $(document).on('change', '#acf7ic-import-file', function() {
    const file = this.files[0]; if (!file) return;
    const reader = new FileReader();
    reader.onload = e => {
      if (!confirm('¿Importar? Sobreescribirá la configuración actual.')) return;
      $.post(ADM.ajax_url, { action: 'acf7ic_import_config', nonce: ADM.nonce, json: e.target.result }, res => {
        if (res.success) { alert('✓ ' + res.data.message); location.reload(); }
        else alert('✗ ' + (res.data?.message || 'Error'));
      });
    };
    reader.readAsText(file); this.value = '';
  });

  /* ── Notificaciones ─────────────────────────────── */
  $(document).on('click', '.acf7ic-mark-read', function() {
    const $card = $(this).closest('.acf7ic-notif-card');
    $.post(ADM.ajax_url, { action: 'acf7ic_mark_read', nonce: ADM.nonce, ids: [$card.data('id')] }, res => {
      if (res.success) { $card.removeClass('unread'); updateBadge(res.data?.unread || 0); }
    });
  });
  $(document).on('click', '#acf7ic-mark-all-read', function() {
    $.post(ADM.ajax_url, { action: 'acf7ic_mark_all_read', nonce: ADM.nonce }, res => {
      if (res.success) { $('.acf7ic-notif-card').removeClass('unread'); updateBadge(0); }
    });
  });
  function updateBadge(n) {
    const $b = $('#adminmenu .acf7ic-badge');
    if (n > 0) $b.text(n); else $b.remove();
  }

  /* ── Drive ──────────────────────────────────────── */
  $(document).on('click', '#acf7ic-load-folders', function() {
    const $b = $('#acf7ic-folder-browser');
    $b.html('<div style="padding:14px;text-align:center;color:#8EA5B8;font-size:12px">⏳ Cargando...</div>');
    $.post(ADM.ajax_url, { action: 'acf7ic_get_drive_folders', nonce: ADM.nonce, parent: 'root' }, res => {
      if (!res.success || !res.data?.length) { $b.html('<div style="padding:14px;text-align:center;color:#8EA5B8">Sin carpetas disponibles</div>'); return; }
      $b.html(res.data.map(f => `<div class="acf7ic-folder-item" data-id="${f.id}" data-name="${esc(f.name)}">📁 ${esc(f.name)}</div>`).join(''));
    });
  });
  $(document).on('click', '.acf7ic-folder-item', function() {
    $('.acf7ic-folder-item').removeClass('selected'); $(this).addClass('selected');
    $('#drive_folder_id').val($(this).data('id'));
    $('#drive_folder_name').text($(this).data('name'));
  });

  /* ── Wizard: manejado por el template wizard.php directamente ── */

  /* ── Helper ─────────────────────────────────────── */
  function esc(s) { return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

})(jQuery);
