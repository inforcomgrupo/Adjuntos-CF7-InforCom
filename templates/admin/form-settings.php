<?php if (!defined('ABSPATH')) exit;
$o = $options ?? [];
// Si use_global no está definido, por defecto ES global
$use_global = isset($o['use_global']) ? (bool)$o['use_global'] : true;
// Para mostrar opciones: si tenemos formulario Y no usa global
$show_opts = $form_id && !$use_global;

$allowed_types = $o['allowed_types'] ?? ['jpg','jpeg','png','gif','webp','pdf','doc','docx','zip'];
$type_categories = [
  ['icon'=>'🖼️','label'=>'Imágenes',    'types'=>['jpg','jpeg','png','gif','webp','svg','heic']],
  ['icon'=>'📄','label'=>'Documentos',   'types'=>['pdf','doc','docx','xls','xlsx','ppt','pptx','txt','odt']],
  ['icon'=>'🗜️','label'=>'Comprimidos', 'types'=>['zip','rar','7z']],
  ['icon'=>'🎵','label'=>'Audio',        'types'=>['mp3','wav','ogg','m4a']],
  ['icon'=>'🎬','label'=>'Video',        'types'=>['mp4','mov','avi','webm','mkv']],
  ['icon'=>'💻','label'=>'Datos',        'types'=>['json','xml','csv','sql']],
];
$err_msgs = [
  'err_type'     => ['Tipo no permitido',       'El archivo "{archivo}" no está permitido. Tipos: {tipos}'],
  'err_size'     => ['Archivo muy grande',       'El archivo "{archivo}" supera {maximo}'],
  'err_min'      => ['Mínimo no alcanzado',      'Adjunta al menos {minimo} archivo(s)'],
  'err_max'      => ['Máximo superado',           'Máximo {maximo} archivos permitidos'],
  'err_upload'   => ['Error al subir',            'Error al subir "{archivo}". Intenta nuevamente'],
  'err_required' => ['Campo obligatorio',          'Este campo es obligatorio'],
  'err_duplicate'=> ['Archivo duplicado',          '"{archivo}" ya fue agregado'],
  'err_timeout'  => ['Tiempo de espera agotado',  'Tiempo agotado para "{archivo}"'],
];
// Fallback a valores globales para mostrar en placeholders
$g = get_option(ACF7IC_PREFIX . 'global_settings', []);
function _fg($o, $g, $key, $default) {
  return isset($o[$key]) ? $o[$key] : (isset($g[$key]) ? $g[$key] : $default);
}
?>
<div class="acf7ic-page">

  <!-- ══ HEADER ══ -->
  <div class="acf7ic-header">
    <div class="acf7ic-header-logo">📝</div>
    <div class="acf7ic-header-info">
      <h1>Configuración por Formulario</h1>
      <small>Personaliza cada formulario de forma independiente</small>
    </div>
    <div class="acf7ic-header-actions">
      <span class="acf7ic-ver-badge">v<?php echo ACF7IC_VERSION; ?></span>
    </div>
  </div>

  <!-- ══ SUBNAV ══ -->
  <div class="acf7ic-subnav">
    <a class="acf7ic-subnav-item" href="<?php echo admin_url('admin.php?page=acf7ic'); ?>"><span class="nav-icon">🏠</span> Dashboard</a>
    <a class="acf7ic-subnav-item" href="<?php echo admin_url('admin.php?page=acf7ic-global'); ?>"><span class="nav-icon">⚙️</span> Config Global</a>
    <a class="acf7ic-subnav-item active" href="<?php echo admin_url('admin.php?page=acf7ic-forms'); ?>"><span class="nav-icon">📝</span> Por Formulario</a>
    <a class="acf7ic-subnav-item" href="<?php echo admin_url('admin.php?page=acf7ic-log'); ?>"><span class="nav-icon">📊</span> Historial</a>
    <a class="acf7ic-subnav-item" href="<?php echo admin_url('admin.php?page=acf7ic-notifications'); ?>"><span class="nav-icon">🔔</span> Notificaciones</a>
  </div>

  <!-- ══ SELECTOR DE FORMULARIO ══ -->
  <div style="background:var(--white);border-bottom:2px solid var(--bd);padding:12px 24px;display:flex;align-items:center;gap:14px;flex-wrap:wrap">
    <span style="color:var(--txt2);font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;white-space:nowrap">📋 Formulario:</span>
    <select onchange="window.location='<?php echo admin_url('admin.php?page=acf7ic-forms&form_id='); ?>'+this.value"
            style="background:var(--white);border:1.5px solid var(--bd);border-radius:6px;color:var(--txt);padding:6px 11px;font-size:13px;min-width:260px;font-weight:500">
      <option value="">— Elige un formulario CF7 —</option>
      <?php foreach ($forms as $f): ?>
      <option value="<?php echo $f->ID; ?>" <?php selected($form_id,$f->ID); ?>>
        <?php echo esc_html($f->post_title); ?> (ID: <?php echo $f->ID; ?>)
      </option>
      <?php endforeach; ?>
    </select>
    <?php if ($form_id): ?>
    <div style="display:flex;align-items:center;gap:8px;margin-left:auto">
      <span style="font-size:12px;color:var(--txt3)">Configuración:</span>
      <label style="display:flex;align-items:center;gap:7px;cursor:pointer;font-size:12px;font-weight:600;color:var(--txt2)">
        <span>Usar global</span>
        <label class="acf7ic-toggle">
          <input type="checkbox" id="acf7ic-use-global-toggle" value="1" <?php checked($use_global); ?>>
          <span class="acf7ic-toggle-slider"></span>
        </label>
        <span id="acf7ic-mode-label" style="color:<?php echo $use_global ? 'var(--verde)' : 'var(--cel2)'; ?>;font-weight:700">
          <?php echo $use_global ? '🌐 Global' : '✏️ Personalizado'; ?>
        </span>
      </label>
    </div>
    <?php endif; ?>
  </div>

  <?php if (!$form_id): ?>
  <!-- Sin formulario seleccionado -->
  <div style="padding:60px 24px;text-align:center">
    <div style="font-size:52px;margin-bottom:14px">📋</div>
    <h2 style="color:var(--az3);margin:0 0 8px;font-size:18px">Selecciona un formulario</h2>
    <p style="color:var(--txt2);font-size:14px;margin:0 0 20px">Elige un formulario Contact Form 7 del selector de arriba para configurarlo individualmente.</p>
    <a href="<?php echo admin_url('admin.php?page=acf7ic-global'); ?>" class="acf7ic-btn acf7ic-btn-outline">⚙️ Ver Configuración Global</a>
  </div>

  <?php else: ?>

  <!-- ══ LAYOUT 50/50 ══ -->
  <div class="acf7ic-layout">

    <!-- PANEL IZQUIERDO: OPCIONES -->
    <div class="acf7ic-options-panel acf7ic-has-top-save">

      <!-- Tabs (se muestran siempre, pero se deshabilitan si usa global) -->
      <div class="acf7ic-tabs" id="acf7ic-form-tabs" style="<?php echo $use_global ? 'opacity:.4;pointer-events:none' : ''; ?>">
        <div class="acf7ic-tab active" data-tab="storage"><span class="tab-icon">💾</span> Almacenamiento</div>
        <div class="acf7ic-tab" data-tab="files"><span class="tab-icon">📁</span> Archivos</div>
        <div class="acf7ic-tab" data-tab="texts"><span class="tab-icon">📝</span> Textos</div>
        <div class="acf7ic-tab" data-tab="styles"><span class="tab-icon">🎨</span> Estilos</div>
        <div class="acf7ic-tab" data-tab="errors"><span class="tab-icon">⚠️</span> Errores</div>
        <div class="acf7ic-tabs-save" id="acf7ic-form-save-top" style="<?php echo $use_global ? 'opacity:.4;pointer-events:none' : ''; ?>">
          <button type="button" class="acf7ic-btn acf7ic-btn-save acf7ic-save-btn" data-action="acf7ic_save_form">💾 Guardar cambios</button>
          <span class="acf7ic-save-status"></span>
        </div>
      </div>

      <!-- Banner "usando config global" -->
      <?php if ($use_global): ?>
      <div class="acf7ic-notice acf7ic-notice-info" style="margin:12px 16px;border-radius:8px">
        <span>🌐</span>
        <span>Este formulario usa la <strong><a href="<?php echo admin_url('admin.php?page=acf7ic-global'); ?>">Configuración Global</a></strong>. Desactiva el toggle "Usar global" para personalizar.</span>
      </div>
      <?php endif; ?>

      <div class="acf7ic-options-body" id="acf7ic-form-opts-body" style="<?php echo $use_global ? 'opacity:.35;pointer-events:none' : ''; ?>">
        <div class="acf7ic-settings-form">
          <input type="hidden" name="form_id" value="<?php echo $form_id; ?>" />
          <input type="hidden" name="use_global" value="0" />

          <!-- ─── TAB ALMACENAMIENTO ─── -->
          <div class="acf7ic-tab-pane" data-pane="storage">

            <div class="acf7ic-section">
              <div class="acf7ic-section-title"><span class="s-icon">📂</span> Destino de los archivos</div>
              <div class="acf7ic-toggle-wrap">
                <div class="acf7ic-toggle-info">
                  <strong>Servidor local</strong>
                  <small>Guarda en wp-content/uploads/[carpeta]</small>
                </div>
                <label class="acf7ic-toggle"><input type="checkbox" name="storage_local" value="1" <?php checked(_fg($o,$g,'storage_local',true)); ?>><span class="acf7ic-toggle-slider"></span></label>
              </div>
              <div class="acf7ic-field" style="margin-top:10px">
                <label>Nombre de la carpeta</label>
                <input type="text" name="local_folder" value="<?php echo esc_attr(_fg($o,$g,'local_folder','adjuntos-cf7')); ?>" placeholder="adjuntos-cf7" />
              </div>

              <div class="acf7ic-toggle-wrap" style="margin-top:10px">
                <div class="acf7ic-toggle-info">
                  <strong>Google Drive</strong>
                  <small><a href="<?php echo admin_url('admin.php?page=acf7ic-drive'); ?>" style="color:var(--cel2)">Configurar cuenta →</a></small>
                </div>
                <label class="acf7ic-toggle"><input type="checkbox" name="storage_drive" value="1" <?php checked(_fg($o,$g,'storage_drive',false)); ?>><span class="acf7ic-toggle-slider"></span></label>
              </div>
            </div>

            <div class="acf7ic-section">
              <div class="acf7ic-section-title"><span class="s-icon">📧</span> Envío por email</div>
              <div class="acf7ic-field">
                <label>Modo de envío al destinatario</label>
                <select name="email_mode">
                  <option value="link"       <?php selected(_fg($o,$g,'email_mode','link'),'link'); ?>>🔗 Enviar link seguro (recomendado)</option>
                  <option value="attachment" <?php selected(_fg($o,$g,'email_mode','link'),'attachment'); ?>>📎 Adjuntar archivo directo</option>
                  <option value="both"       <?php selected(_fg($o,$g,'email_mode','link'),'both'); ?>>🔗📎 Ambos (link + adjunto)</option>
                </select>
              </div>
            </div>

            <div class="acf7ic-section">
              <div class="acf7ic-section-title"><span class="s-icon">🗑️</span> Auto-eliminación de archivos locales</div>
              <div class="acf7ic-notice acf7ic-notice-info">Google Drive nunca se elimina automáticamente.</div>
              <div class="acf7ic-toggle-wrap">
                <div class="acf7ic-toggle-info">
                  <strong>Activar eliminación automática</strong>
                  <small>Se ejecuta diariamente vía WP-Cron</small>
                </div>
                <label class="acf7ic-toggle"><input type="checkbox" name="auto_delete_enabled" value="1" <?php checked(_fg($o,$g,'auto_delete_enabled',false)); ?> data-toggle-show="#form-auto-delete-opts"><span class="acf7ic-toggle-slider"></span></label>
              </div>
              <div id="form-auto-delete-opts" style="<?php echo empty(_fg($o,$g,'auto_delete_enabled',false))?'display:none':''; ?>;margin-top:10px">
                <div class="acf7ic-field-group">
                  <div class="acf7ic-field">
                    <label>Eliminar después de</label>
                    <input type="number" name="auto_delete_value" value="<?php echo intval(_fg($o,$g,'auto_delete_value',30)); ?>" min="1" max="999" />
                  </div>
                  <div class="acf7ic-field">
                    <label>Unidad</label>
                    <select name="auto_delete_unit">
                      <option value="days"   <?php selected(_fg($o,$g,'auto_delete_unit','days'),'days'); ?>>Días</option>
                      <option value="weeks"  <?php selected(_fg($o,$g,'auto_delete_unit','days'),'weeks'); ?>>Semanas</option>
                      <option value="months" <?php selected(_fg($o,$g,'auto_delete_unit','days'),'months'); ?>>Meses</option>
                    </select>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- ─── TAB ARCHIVOS ─── -->
          <div class="acf7ic-tab-pane" data-pane="files" style="display:none">

            <div class="acf7ic-section">
              <div class="acf7ic-section-title"><span class="s-icon">📊</span> Límites de carga</div>
              <div class="acf7ic-field">
                <label>Mínimo de archivos requeridos</label>
                <div class="acf7ic-slider-wrap">
                  <input type="range" class="acf7ic-slider" name="min_files" min="1" max="20" value="<?php echo intval(_fg($o,$g,'min_files',1)); ?>" data-unit=" archivos" />
                  <span class="acf7ic-slider-val"><?php echo intval(_fg($o,$g,'min_files',1)); ?> archivos</span>
                </div>
              </div>
              <div class="acf7ic-field">
                <label>Máximo de archivos permitidos</label>
                <div class="acf7ic-slider-wrap">
                  <input type="range" class="acf7ic-slider" name="max_files" min="1" max="50" value="<?php echo intval(_fg($o,$g,'max_files',5)); ?>" data-unit=" archivos" />
                  <span class="acf7ic-slider-val"><?php echo intval(_fg($o,$g,'max_files',5)); ?> archivos</span>
                </div>
              </div>
              <div class="acf7ic-field">
                <label>Tamaño máximo por archivo (MB)</label>
                <div class="acf7ic-slider-wrap">
                  <input type="range" class="acf7ic-slider" name="max_size_mb" min="1" max="100" value="<?php echo floatval(_fg($o,$g,'max_size_mb',10)); ?>" data-unit=" MB" />
                  <span class="acf7ic-slider-val"><?php echo floatval(_fg($o,$g,'max_size_mb',10)); ?> MB</span>
                </div>
                <div class="acf7ic-field-hint">Límite del servidor: <?php echo ini_get('upload_max_filesize'); ?> | PHP post_max: <?php echo ini_get('post_max_size'); ?></div>
              </div>
            </div>

            <div class="acf7ic-section">
              <div class="acf7ic-section-title"><span class="s-icon">✅</span> Tipos de archivos permitidos</div>
              <?php foreach ($type_categories as $cat): ?>
              <div class="acf7ic-types-group">
                <div class="acf7ic-types-group-label">
                  <span><?php echo $cat['icon']; ?> <?php echo $cat['label']; ?></span>
                  <button type="button" class="acf7ic-select-all-btn">Seleccionar todos</button>
                </div>
                <div class="acf7ic-types-grid">
                  <?php foreach ($cat['types'] as $ext): ?>
                  <label class="acf7ic-type-chip <?php echo in_array($ext,$allowed_types)?'checked':''; ?>">
                    <input type="checkbox" name="allowed_types[]" value="<?php echo $ext; ?>" <?php checked(in_array($ext,$allowed_types)); ?>>
                    <span class="chip-dot"></span>.<?php echo $ext; ?>
                  </label>
                  <?php endforeach; ?>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- ─── TAB TEXTOS ─── -->
          <div class="acf7ic-tab-pane" data-pane="texts" style="display:none">

            <div class="acf7ic-section">
              <div class="acf7ic-section-title"><span class="s-icon">🖼️</span> Textos del área de carga</div>
              <?php $texts = [
                'txt_title'    => ['Título principal',       'Arrastra tus archivos aquí'],
                'txt_subtitle' => ['Subtítulo / instrucción','o haz clic para seleccionar'],
                'txt_btn'      => ['Texto del botón',        'Selecciona tus archivos'],
                'txt_drag_over'=> ['Texto al arrastrar',     '¡Suelta aquí!'],
                'txt_separator'=> ['Separador de datos',     '|'],
              ];
              foreach ($texts as $name => [$label,$default]): ?>
              <div class="acf7ic-field">
                <label><?php echo $label; ?></label>
                <input type="text" name="<?php echo $name; ?>" value="<?php echo esc_attr(_fg($o,$g,$name,$default)); ?>" placeholder="<?php echo esc_attr($default); ?>" />
              </div>
              <?php endforeach; ?>
              <div class="acf7ic-toggle-wrap">
                <div class="acf7ic-toggle-info"><strong>Mostrar info de límites</strong><small>Max archivos y tamaño</small></div>
                <label class="acf7ic-toggle"><input type="checkbox" name="show_limits_info" value="1" <?php checked(_fg($o,$g,'show_limits_info',true)); ?>><span class="acf7ic-toggle-slider"></span></label>
              </div>
              <div class="acf7ic-toggle-wrap">
                <div class="acf7ic-toggle-info"><strong>Mostrar tipos permitidos</strong><small>Lista de extensiones</small></div>
                <label class="acf7ic-toggle"><input type="checkbox" name="show_types_info" value="1" <?php checked(_fg($o,$g,'show_types_info',true)); ?>><span class="acf7ic-toggle-slider"></span></label>
              </div>
            </div>

            <div class="acf7ic-section">
              <div class="acf7ic-section-title"><span class="s-icon">📋</span> Textos de la lista de archivos</div>
              <?php $list_texts = [
                'txt_waiting'      => ['Estado: en espera',    'En espera...'],
                'txt_uploading'    => ['Estado: subiendo',    'Subiendo...'],
                'txt_done'         => ['Estado: completado',  'Listo ✓'],
                'txt_error_upload' => ['Estado: error',       'Error al subir'],
                'txt_header_list'  => ['Encabezado de lista', 'Archivos adjuntos'],
              ];
              foreach ($list_texts as $name => [$label,$default]): ?>
              <div class="acf7ic-field">
                <label><?php echo $label; ?></label>
                <input type="text" name="<?php echo $name; ?>" value="<?php echo esc_attr(_fg($o,$g,$name,$default)); ?>" />
              </div>
              <?php endforeach; ?>
            </div>

            <div class="acf7ic-section">
              <div class="acf7ic-section-title"><span class="s-icon">📧</span> Textos en el email</div>
              <?php $email_texts = [
                'txt_email_header' => ['Encabezado de la sección', 'Archivos adjuntos:'],
                'txt_email_link'   => ['Texto del link de descarga', 'Ver archivo'],
              ];
              foreach ($email_texts as $name => [$label,$default]): ?>
              <div class="acf7ic-field">
                <label><?php echo $label; ?></label>
                <input type="text" name="<?php echo $name; ?>" value="<?php echo esc_attr(_fg($o,$g,$name,$default)); ?>" />
              </div>
              <?php endforeach; ?>
              <div class="acf7ic-toggle-wrap" style="margin-top:10px">
                <div class="acf7ic-toggle-info">
                  <strong>Suprimir texto automático en el email</strong>
                  <small>No añade links al final del correo. Ideal cuando usas [acf7ic_links] en la plantilla.</small>
                </div>
                <label class="acf7ic-toggle"><input type="checkbox" name="email_suppress_body" value="1" <?php checked(_fg($o,$g,'email_suppress_body',false)); ?>><span class="acf7ic-toggle-slider"></span></label>
              </div>
              <div class="acf7ic-notice acf7ic-notice-info" style="margin-top:10px">
                <span>📌</span>
                <div>
                  <strong>Tag CF7</strong> — en la plantilla de correo:<br>
                  <div class="acf7ic-copy-box" style="margin-top:4px">
                    <code>[acf7ic_links]</code>
                    <button type="button" class="acf7ic-copy-btn" data-copy="[acf7ic_links]">Copiar</button>
                  </div>
                  <strong style="margin-top:8px;display:block">Shortcode externo:</strong>
                  <div class="acf7ic-copy-box" style="margin-top:4px">
                    <code>[acf7ic_links form_id="<?php echo $form_id; ?>" format="text"]</code>
                    <button type="button" class="acf7ic-copy-btn" data-copy="[acf7ic_links form_id=&quot;<?php echo $form_id; ?>&quot; format=&quot;text&quot;]">Copiar</button>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- ─── TAB ESTILOS ─── -->
          <div class="acf7ic-tab-pane" data-pane="styles" style="display:none">

            <div class="acf7ic-section">
              <div class="acf7ic-section-title"><span class="s-icon">🖼️</span> Ícono del área</div>
              <div class="acf7ic-field">
                <label>Tipo de ícono</label>
                <select name="icon_type" id="f-icon-type">
                  <option value="default" <?php selected(_fg($o,$g,'icon_type','default'),'default'); ?>>⬆️ SVG por defecto</option>
                  <option value="gallery" <?php selected(_fg($o,$g,'icon_type','default'),'gallery'); ?>>🖼️ Galería de WordPress</option>
                  <option value="custom"  <?php selected(_fg($o,$g,'icon_type','default'),'custom'); ?>>🔗 URL personalizada</option>
                </select>
              </div>
              <?php $ic = _fg($o,$g,'icon_color','#00BCFF'); ?>
              <div class="acf7ic-color-row" style="margin-top:8px">
                <label>Color del ícono <small style="color:var(--txt3)">(solo SVG)</small></label>
                <input type="color" class="acf7ic-color-input" name="icon_color" value="<?php echo esc_attr($ic); ?>" style="display:none" />
                <div class="acf7ic-color-preview" style="background:<?php echo esc_attr($ic); ?>"></div>
              </div>
              <?php $fgurl = _fg($o,$g,'icon_custom_url',''); ?>
              <div id="f-icon-gallery-row" style="<?php echo _fg($o,$g,'icon_type','default')!=='gallery'?'display:none':''; ?>;margin-top:8px">
                <div class="acf7ic-field">
                  <label>Imagen seleccionada</label>
                  <div style="display:flex;gap:8px;align-items:center">
                    <div id="f-icon-gallery-preview" style="width:48px;height:48px;border-radius:6px;border:1.5px solid var(--bd);display:flex;align-items:center;justify-content:center;background:var(--bg);overflow:hidden">
                      <?php if($fgurl): ?><img src="<?php echo esc_url($fgurl); ?>" style="max-width:100%;max-height:100%;object-fit:contain" /><?php else: ?>🖼️<?php endif; ?>
                    </div>
                    <button type="button" class="acf7ic-btn acf7ic-btn-secondary acf7ic-btn-sm acf7ic-gallery-btn" data-target-input="icon_custom_url" data-target-preview="#f-icon-gallery-preview">Seleccionar de galería</button>
                  </div>
                  <input type="hidden" name="icon_custom_url" value="<?php echo esc_attr($fgurl); ?>" />
                </div>
              </div>
              <div id="f-icon-url-row" style="<?php echo _fg($o,$g,'icon_type','default')!=='custom'?'display:none':''; ?>;margin-top:8px">
                <div class="acf7ic-field">
                  <label>URL del ícono</label>
                  <input type="url" name="icon_custom_url" value="<?php echo esc_attr(_fg($o,$g,'icon_custom_url','')); ?>" placeholder="https://..." />
                </div>
              </div>
              <div class="acf7ic-field" style="margin-top:8px">
                <label>Tamaño del ícono</label>
                <div class="acf7ic-slider-wrap">
                  <input type="range" class="acf7ic-slider" name="icon_size" min="20" max="120" value="<?php echo intval(_fg($o,$g,'icon_size',50)); ?>" data-unit="px" />
                  <span class="acf7ic-slider-val"><?php echo intval(_fg($o,$g,'icon_size',50)); ?>px</span>
                </div>
              </div>
            </div>

            <div class="acf7ic-section">
              <div class="acf7ic-section-title"><span class="s-icon">📦</span> Área de carga — Colores</div>
              <?php $colors = [
                'area_bg'           => ['Fondo del área',          _fg($o,$g,'area_bg','#020B31')],
                'area_border_color' => ['Color del borde',         _fg($o,$g,'area_border_color','#07325A')],
                'area_hover_bg'     => ['Fondo al pasar el mouse', _fg($o,$g,'area_hover_bg','#07325A')],
                'area_hover_border' => ['Borde hover',             _fg($o,$g,'area_hover_border','#00BCFF')],
                'color_title'       => ['Color del título',        _fg($o,$g,'color_title','#FFFFFF')],
                'color_subtitle'    => ['Color del subtítulo',     _fg($o,$g,'color_subtitle','#00BCFF')],
                'color_info'        => ['Color texto info',        _fg($o,$g,'color_info','#B0BEC5')],
              ];
              foreach ($colors as $name => [$label,$val]): ?>
              <div class="acf7ic-color-row">
                <label><?php echo $label; ?></label>
                <input type="color" class="acf7ic-color-input" name="<?php echo $name; ?>" value="<?php echo esc_attr($val); ?>" style="display:none" />
                <div class="acf7ic-color-preview" style="background:<?php echo esc_attr($val); ?>"></div>
              </div>
              <?php endforeach; ?>
            </div>

            <div class="acf7ic-section">
              <div class="acf7ic-section-title"><span class="s-icon">📐</span> Área de carga — Forma</div>
              <div class="acf7ic-field">
                <label>Estilo del borde</label>
                <select name="area_border_style">
                  <option value="dashed" <?php selected(_fg($o,$g,'area_border_style','dashed'),'dashed'); ?>>- - - Discontinuo</option>
                  <option value="solid"  <?php selected(_fg($o,$g,'area_border_style','dashed'),'solid'); ?>>─── Sólido</option>
                  <option value="dotted" <?php selected(_fg($o,$g,'area_border_style','dashed'),'dotted'); ?>>··· Punteado</option>
                </select>
              </div>
              <div class="acf7ic-field">
                <label>Efecto al pasar el mouse (hover)</label>
                <select name="area_hover_effect">
                  <option value="none"        <?php selected(_fg($o,$g,'area_hover_effect','none'),'none'); ?>>Sin efecto</option>
                  <option value="lift"        <?php selected(_fg($o,$g,'area_hover_effect','none'),'lift'); ?>>⬆️ Elevar (lift)</option>
                  <option value="scale"       <?php selected(_fg($o,$g,'area_hover_effect','none'),'scale'); ?>>🔍 Escalar (scale)</option>
                  <option value="glow"        <?php selected(_fg($o,$g,'area_hover_effect','none'),'glow'); ?>>✨ Resplandor (glow)</option>
                  <option value="border-glow" <?php selected(_fg($o,$g,'area_hover_effect','none'),'border-glow'); ?>>💡 Borde luminoso</option>
                </select>
              </div>
              <div class="acf7ic-field">
                <label>Velocidad del efecto hover — Área (ms)</label>
                <div class="acf7ic-slider-wrap">
                  <input type="range" class="acf7ic-slider" name="area_hover_speed" min="0" max="2000" value="<?php echo intval(_fg($o,$g,'area_hover_speed',250)); ?>" data-unit="ms" />
                  <span class="acf7ic-slider-val"><?php echo intval(_fg($o,$g,'area_hover_speed',250)); ?>ms</span>
                </div>
              </div>
              <?php $nums = [
                'area_border_width'  => ['Grosor del borde',        _fg($o,$g,'area_border_width',2),    0, 10,  'px'],
                'area_border_radius' => ['Radio de las esquinas',   _fg($o,$g,'area_border_radius',12),  0, 50,  'px'],
                'area_padding'       => ['Espacio interior',        _fg($o,$g,'area_padding',40),        10, 100,'px'],
                'area_min_height'    => ['Altura mínima',           _fg($o,$g,'area_min_height',200),    80, 600,'px'],
                'area_margin_top'    => ['Margen superior',         _fg($o,$g,'area_margin_top',0),      0, 100, 'px'],
                'area_margin_bottom' => ['Margen inferior',         _fg($o,$g,'area_margin_bottom',0),   0, 100, 'px'],
              ];
              foreach ($nums as $name => [$label,$val,$min,$max,$unit]): ?>
              <div class="acf7ic-field">
                <label><?php echo $label; ?></label>
                <div class="acf7ic-slider-wrap">
                  <input type="range" class="acf7ic-slider" name="<?php echo $name; ?>" min="<?php echo $min; ?>" max="<?php echo $max; ?>" value="<?php echo $val; ?>" data-unit="<?php echo $unit; ?>" />
                  <span class="acf7ic-slider-val"><?php echo $val.$unit; ?></span>
                </div>
              </div>
              <?php endforeach; ?>
            </div>

            <div class="acf7ic-section">
              <div class="acf7ic-section-title"><span class="s-icon">🔘</span> Botón</div>
              <?php $btn_colors = [
                'btn_bg'          => ['Color de fondo',          _fg($o,$g,'btn_bg','#00BCFF')],
                'btn_color'       => ['Color del texto',         _fg($o,$g,'btn_color','#050018')],
                'btn_hover_bg'    => ['Fondo al pasar el mouse', _fg($o,$g,'btn_hover_bg','#FF3600')],
                'btn_hover_color' => ['Texto al pasar el mouse', _fg($o,$g,'btn_hover_color','#FFFFFF')],
              ];
              foreach ($btn_colors as $name => [$label,$val]): ?>
              <div class="acf7ic-color-row">
                <label><?php echo $label; ?></label>
                <input type="color" class="acf7ic-color-input" name="<?php echo $name; ?>" value="<?php echo esc_attr($val); ?>" style="display:none" />
                <div class="acf7ic-color-preview" style="background:<?php echo esc_attr($val); ?>"></div>
              </div>
              <?php endforeach; ?>
              <div class="acf7ic-field" style="margin-top:10px">
                <label>Efecto al pasar el mouse (hover)</label>
                <select name="btn_hover_effect">
                  <option value="none"  <?php selected(_fg($o,$g,'btn_hover_effect','none'),'none'); ?>>Sin efecto</option>
                  <option value="lift"  <?php selected(_fg($o,$g,'btn_hover_effect','none'),'lift'); ?>>⬆️ Elevar (lift)</option>
                  <option value="scale" <?php selected(_fg($o,$g,'btn_hover_effect','none'),'scale'); ?>>🔍 Escalar (scale)</option>
                  <option value="glow"  <?php selected(_fg($o,$g,'btn_hover_effect','none'),'glow'); ?>>✨ Resplandor (glow)</option>
                </select>
              </div>
              <div class="acf7ic-field" style="margin-top:8px">
                <label>Velocidad del efecto hover — Botón (ms)</label>
                <div class="acf7ic-slider-wrap">
                  <input type="range" class="acf7ic-slider" name="btn_hover_speed" min="0" max="2000" value="<?php echo intval(_fg($o,$g,'btn_hover_speed',200)); ?>" data-unit="ms" />
                  <span class="acf7ic-slider-val"><?php echo intval(_fg($o,$g,'btn_hover_speed',200)); ?>ms</span>
                </div>
              </div>
              <div class="acf7ic-field" style="margin-top:10px">
                <label>Ancho del botón</label>
                <select name="btn_width" id="f-btn-width">
                  <option value="auto"  <?php selected(_fg($o,$g,'btn_width','auto'),'auto'); ?>>Automático</option>
                  <option value="full"  <?php selected(_fg($o,$g,'btn_width','auto'),'full'); ?>>100% del ancho</option>
                  <option value="fixed" <?php selected(_fg($o,$g,'btn_width','auto'),'fixed'); ?>>Fijo (px personalizado)</option>
                </select>
              </div>
              <div id="f-btn-fixed-opts" style="<?php echo _fg($o,$g,'btn_width','auto')!=='fixed'?'display:none':''; ?>;margin-top:6px">
                <div class="acf7ic-field">
                  <label>Ancho fijo en px</label>
                  <input type="number" name="btn_fixed_width" value="<?php echo intval(_fg($o,$g,'btn_fixed_width',200)); ?>" min="50" max="800" />
                </div>
              </div>
              <?php $btn_nums = [
                'btn_radius'    => ['Radio de esquinas',           _fg($o,$g,'btn_radius',8),      0, 30,'px'],
                'btn_padding_v' => ['Espacio arriba/abajo',        _fg($o,$g,'btn_padding_v',12),  4, 30,'px'],
                'btn_padding_h' => ['Espacio izquierda/derecha',   _fg($o,$g,'btn_padding_h',24),  8, 60,'px'],
              ];
              foreach ($btn_nums as $name => [$label,$val,$min,$max,$unit]): ?>
              <div class="acf7ic-field">
                <label><?php echo $label; ?></label>
                <div class="acf7ic-slider-wrap">
                  <input type="range" class="acf7ic-slider" name="<?php echo $name; ?>" min="<?php echo $min; ?>" max="<?php echo $max; ?>" value="<?php echo $val; ?>" data-unit="<?php echo $unit; ?>" />
                  <span class="acf7ic-slider-val"><?php echo $val.$unit; ?></span>
                </div>
              </div>
              <?php endforeach; ?>
            </div>

            <div class="acf7ic-section">
              <div class="acf7ic-section-title"><span class="s-icon">📊</span> Barra de progreso</div>
              <?php $prog = [
                'progress_bg'   => ['Fondo de la barra',        _fg($o,$g,'progress_bg','#07325A')],
                'progress_fill' => ['Relleno (color progreso)', _fg($o,$g,'progress_fill','#00BCFF')],
                'success_color' => ['Color al completar (100%)',_fg($o,$g,'success_color','#00BCFF')],
              ];
              foreach ($prog as $name => [$label,$val]): ?>
              <div class="acf7ic-color-row">
                <label><?php echo $label; ?></label>
                <input type="color" class="acf7ic-color-input" name="<?php echo $name; ?>" value="<?php echo esc_attr($val); ?>" style="display:none" />
                <div class="acf7ic-color-preview" style="background:<?php echo esc_attr($val); ?>"></div>
              </div>
              <?php endforeach; ?>
              <div class="acf7ic-field" style="margin-top:10px">
                <label>Radio de las esquinas</label>
                <div class="acf7ic-slider-wrap">
                  <input type="range" class="acf7ic-slider" name="progress_radius" min="0" max="20" value="<?php echo intval(_fg($o,$g,'progress_radius',4)); ?>" data-unit="px" />
                  <span class="acf7ic-slider-val"><?php echo intval(_fg($o,$g,'progress_radius',4)); ?>px</span>
                </div>
              </div>
              <div class="acf7ic-field" style="margin-top:8px">
                <label>Alto de la barra</label>
                <div class="acf7ic-slider-wrap">
                  <input type="range" class="acf7ic-slider" name="progress_height" min="1" max="20" value="<?php echo intval(_fg($o,$g,'progress_height',3)); ?>" data-unit="px" />
                  <span class="acf7ic-slider-val"><?php echo intval(_fg($o,$g,'progress_height',3)); ?>px</span>
                </div>
              </div>
              <div class="acf7ic-toggle-wrap" style="margin-top:10px">
                <div class="acf7ic-toggle-info">
                  <strong>Animación shimmer</strong>
                  <small>Efecto de brillo mientras carga</small>
                </div>
                <label class="acf7ic-toggle"><input type="checkbox" name="progress_animation" value="1" <?php checked(_fg($o,$g,'progress_animation','1'),'1'); ?>><span class="acf7ic-toggle-slider"></span></label>
              </div>
              <div class="acf7ic-toggle-wrap" style="margin-top:4px">
                <div class="acf7ic-toggle-info">
                  <strong>Efecto rayado animado (striped)</strong>
                  <small>Rayas diagonales sobre el color de relleno</small>
                </div>
                <label class="acf7ic-toggle"><input type="checkbox" name="progress_striped" value="1" <?php checked(_fg($o,$g,'progress_striped',false)); ?> data-toggle-show="#f-stripe-color"><span class="acf7ic-toggle-slider"></span></label>
              </div>
              <div id="f-stripe-color" style="<?php echo empty(_fg($o,$g,'progress_striped',false))?'display:none':''; ?>;margin-top:6px">
                <div class="acf7ic-color-row">
                  <label>Color de las rayas</label>
                  <?php $fscv = _fg($o,$g,'progress_stripe_color','rgba(255,255,255,0.25)'); ?>
                  <input type="color" class="acf7ic-color-input" name="progress_stripe_color" value="<?php echo esc_attr($fscv); ?>" style="display:none" />
                  <div class="acf7ic-color-preview" style="background:<?php echo esc_attr($fscv); ?>"></div>
                </div>
              </div>
            </div>

            <!-- ─── LISTA DE ARCHIVOS ─── -->
            <div class="acf7ic-section">
              <div class="acf7ic-section-title"><span class="s-icon">📋</span> Lista de archivos adjuntados</div>
              <?php $list_colors = [
                'list_item_bg'     => ['Fondo de cada ítem',        _fg($o,$g,'list_item_bg','#F5F8FF')],
                'list_item_border' => ['Color del borde del ítem',  _fg($o,$g,'list_item_border','#D0DCE8')],
                'list_item_color'  => ['Color del nombre del archivo',_fg($o,$g,'list_item_color','#020B31')],
              ];
              foreach ($list_colors as $name => [$label,$val]): ?>
              <div class="acf7ic-color-row">
                <label><?php echo $label; ?></label>
                <input type="color" class="acf7ic-color-input" name="<?php echo $name; ?>" value="<?php echo esc_attr($val); ?>" style="display:none" />
                <div class="acf7ic-color-preview" style="background:<?php echo esc_attr($val); ?>"></div>
              </div>
              <?php endforeach; ?>
              <div class="acf7ic-field" style="margin-top:8px">
                <label>Radio de esquinas del ítem</label>
                <div class="acf7ic-slider-wrap">
                  <input type="range" class="acf7ic-slider" name="list_item_radius" min="0" max="20" value="<?php echo intval(_fg($o,$g,'list_item_radius',7)); ?>" data-unit="px" />
                  <span class="acf7ic-slider-val"><?php echo intval(_fg($o,$g,'list_item_radius',7)); ?>px</span>
                </div>
              </div>
            </div>

          </div>


          <!-- ─── TIPOGRAFÍA DE TEXTOS ─── -->
          <div class="acf7ic-section">
            <div class="acf7ic-section-title"><span class="s-icon">🔤</span> Tipografía de textos</div>
            <div class="acf7ic-field-hint" style="margin-bottom:10px">Escribe el nombre de la fuente de <a href="https://fonts.google.com" target="_blank">Google Fonts</a> (ej: Roboto). Deja vacío para usar la fuente del tema.</div>
            <?php
            $typo_els = [
              'title'    => 'Título principal',
              'subtitle' => 'Subtítulo / Instrucción',
              'info'     => 'Info instrucciones',
              'sep'      => 'Separador de datos',
              'drag'     => 'Texto al arrastrar',
              'btn'      => 'Texto del botón',
              'list'     => 'Textos de la lista',
              'error'    => 'Textos de error',
            ];
            foreach ($typo_els as $el => $lbl): ?>
            <div class="acf7ic-typo-group">
              <div class="acf7ic-typo-group-label"><?php echo $lbl; ?></div>
              <div class="acf7ic-typo-fields">
                <div class="acf7ic-field">
                  <label>Fuente (Google Fonts)</label>
                  <input type="text" name="font_<?php echo $el; ?>" value="<?php echo esc_attr(_fg($o,$g,'font_'.$el,'')); ?>" placeholder="Ej: Roboto" />
                </div>
                <div class="acf7ic-field">
                  <label>Tamaño (px)</label>
                  <div class="acf7ic-slider-wrap">
                    <input type="range" class="acf7ic-slider" name="size_<?php echo $el; ?>" min="4" max="500" value="<?php echo intval(_fg($o,$g,'size_'.$el,0)); ?>" data-unit="px" />
                    <span class="acf7ic-slider-val"><?php echo intval(_fg($o,$g,'size_'.$el,0)) ?: 'auto'; ?></span>
                  </div>
                </div>
                <div class="acf7ic-field">
                  <label>Grosor</label>
                  <select name="weight_<?php echo $el; ?>">
                    <?php foreach([100=>'100 · Thin',200=>'200 · ExtraLight',300=>'300 · Light',400=>'400 · Normal',500=>'500 · Medium',600=>'600 · SemiBold',700=>'700 · Bold',800=>'800 · ExtraBold',900=>'900 · Black'] as $w=>$wl): ?>
                    <option value="<?php echo $w; ?>" <?php selected(intval(_fg($o,$g,'weight_'.$el,400)),$w); ?>><?php echo $wl; ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="acf7ic-field">
                  <label>Estilo</label>
                  <select name="style_<?php echo $el; ?>">
                    <option value="normal"  <?php selected(_fg($o,$g,'style_'.$el,'normal'),'normal'); ?>>Normal</option>
                    <option value="italic"  <?php selected(_fg($o,$g,'style_'.$el,''),'italic'); ?>>Italic</option>
                    <option value="oblique" <?php selected(_fg($o,$g,'style_'.$el,''),'oblique'); ?>>Oblique</option>
                  </select>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>

          <!-- ─── TAB ERRORES ─── -->
          <div class="acf7ic-tab-pane" data-pane="errors" style="display:none">

            <div class="acf7ic-section">
              <div class="acf7ic-section-title"><span class="s-icon">⚙️</span> Comportamiento de errores</div>
              <div class="acf7ic-field">
                <label>Posición donde aparecen los errores</label>
                <select name="err_position">
                  <option value="below"  <?php selected(_fg($o,$g,'err_position','below'),'below'); ?>>↓ Debajo del campo</option>
                  <option value="above"  <?php selected(_fg($o,$g,'err_position','below'),'above'); ?>>↑ Encima del campo</option>
                  <option value="inside" <?php selected(_fg($o,$g,'err_position','below'),'inside'); ?>>⊙ Dentro del área</option>
                  <option value="float"  <?php selected(_fg($o,$g,'err_position','below'),'float'); ?>>◱ Flotante</option>
                </select>
              </div>
              <div class="acf7ic-toggle-wrap">
                <div class="acf7ic-toggle-info">
                  <strong>Auto-cerrar errores</strong>
                  <small>Los errores desaparecen automáticamente</small>
                </div>
                <label class="acf7ic-toggle"><input type="checkbox" name="err_auto_close" value="1" <?php checked(_fg($o,$g,'err_auto_close',false)); ?> data-toggle-show="#form-auto-close-opts"><span class="acf7ic-toggle-slider"></span></label>
              </div>
              <div id="form-auto-close-opts" style="<?php echo empty(_fg($o,$g,'err_auto_close',false))?'display:none':''; ?>;margin-top:10px">
                <div class="acf7ic-field">
                  <label>Segundos hasta cerrar</label>
                  <input type="number" name="err_auto_close_secs" value="<?php echo intval(_fg($o,$g,'err_auto_close_secs',5)); ?>" min="1" max="30" />
                </div>
              </div>
            </div>

            <div class="acf7ic-section">
              <div class="acf7ic-section-title"><span class="s-icon">🎨</span> Estilo del mensaje de error</div>
              <?php $err_colors = [
                'err_bg'          => ['Fondo del mensaje',    _fg($o,$g,'err_bg','#FFECE6')],
                'err_color'       => ['Color del texto',      _fg($o,$g,'err_color','#7A1A00')],
                'err_border'      => ['Color del borde',      _fg($o,$g,'err_border','#FF3600')],
                'err_close_color' => ['Color del botón X',    _fg($o,$g,'err_close_color','#7A1A00')],
              ];
              foreach ($err_colors as $name => [$label,$val]): ?>
              <div class="acf7ic-color-row">
                <label><?php echo $label; ?></label>
                <input type="color" class="acf7ic-color-input" name="<?php echo $name; ?>" value="<?php echo esc_attr($val); ?>" style="display:none" />
                <div class="acf7ic-color-preview" style="background:<?php echo esc_attr($val); ?>"></div>
              </div>
              <?php endforeach; ?>
              <?php $err_nums = [
                'err_radius'    => ['Radio de las esquinas', _fg($o,$g,'err_radius',8),     0, 20, 'px'],
                'err_text_size' => ['Tamaño del texto',       _fg($o,$g,'err_text_size',12), 9, 20, 'px'],
                'err_icon_size' => ['Tamaño del ícono ⚠️',   _fg($o,$g,'err_icon_size',16), 10, 32,'px'],
              ];
              foreach ($err_nums as $name => [$label,$val,$min,$max,$unit]): ?>
              <div class="acf7ic-field" style="margin-top:8px">
                <label><?php echo $label; ?></label>
                <div class="acf7ic-slider-wrap">
                  <input type="range" class="acf7ic-slider" name="<?php echo $name; ?>" min="<?php echo $min; ?>" max="<?php echo $max; ?>" value="<?php echo intval($val); ?>" data-unit="<?php echo $unit; ?>" />
                  <span class="acf7ic-slider-val"><?php echo intval($val).$unit; ?></span>
                </div>
              </div>
              <?php endforeach; ?>
            </div>

            <div class="acf7ic-section">
              <div class="acf7ic-section-title"><span class="s-icon">📝</span> Mensajes de error personalizables</div>
              <div class="acf7ic-notice acf7ic-notice-info">
                <span>ℹ️</span>
                <span>Variables: <code class="acf7ic-code">{archivo}</code> <code class="acf7ic-code">{tipos}</code> <code class="acf7ic-code">{peso}</code> <code class="acf7ic-code">{maximo}</code> <code class="acf7ic-code">{minimo}</code></span>
              </div>
              <?php foreach ($err_msgs as $name => [$label,$default]): ?>
              <div class="acf7ic-field">
                <label><?php echo $label; ?></label>
                <input type="text" name="<?php echo $name; ?>" value="<?php echo esc_attr(_fg($o,$g,$name,$default)); ?>" />
              </div>
              <?php endforeach; ?>
            </div>
          </div>

        </div><!-- /settings-form -->
      </div><!-- /options-body -->

      <!-- BARRA GUARDAR (fuera del scroll, siempre visible) -->
      <div class="acf7ic-save-bar" id="acf7ic-form-save-bar" style="<?php echo $use_global ? 'opacity:.4;pointer-events:none' : ''; ?>">
        <button type="button" class="acf7ic-btn acf7ic-btn-save acf7ic-save-btn" data-action="acf7ic_save_form">
          💾 Guardar cambios
        </button>
        <span class="acf7ic-save-status"></span>
        <?php if ($use_global): ?>
        <span style="font-size:11px;color:var(--txt3);margin-left:8px">Desactiva "Usar global" para editar</span>
        <?php endif; ?>
      </div>

    </div><!-- /options-panel -->

    <!-- PANEL DERECHO: VISTA PREVIA -->
    <div class="acf7ic-preview-panel">
      <div class="acf7ic-preview-header">
        <span>👁️</span>
        <h3>Vista Previa en Tiempo Real</h3>
        <span class="acf7ic-preview-badge">🔴 EN VIVO</span>
      </div>
      <div id="acf7ic-live-preview"></div>
      <div class="acf7ic-error-sim">
        <h4><span>⚠️</span> Simulador de Errores</h4>
        <p style="color:var(--txt2);font-size:12px;margin:0 0 8px">Selecciona un error para visualizar cómo se verá:</p>
        <select id="acf7ic-preview-error-sel">
          <option value="">— Seleccionar tipo de error —</option>
          <?php foreach ($err_msgs as $key => [$label,$_]): ?>
          <option value="<?php echo $key; ?>"><?php echo $label; ?></option>
          <?php endforeach; ?>
        </select>
        <div class="acf7ic-error-preview-box"></div>
      </div>
      <div class="acf7ic-notice acf7ic-notice-info" style="margin-top:12px">
        💡 Tags y shortcodes en el <a href="<?php echo admin_url('admin.php?page=acf7ic'); ?>"><strong>Dashboard</strong></a>.
      </div>
    </div>

  </div><!-- /layout -->

  <?php endif; ?>

</div><!-- /page -->


