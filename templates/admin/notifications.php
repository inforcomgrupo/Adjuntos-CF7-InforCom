<?php if (!defined('ABSPATH')) exit; ?>
<div class="acf7ic-page">
  <div class="acf7ic-header">
    <div class="acf7ic-header-logo">🔔</div>
    <div class="acf7ic-header-info">
      <h1>Notificaciones</h1>
      <small><?php echo $unread; ?> sin leer</small>
    </div>
    <div class="acf7ic-header-actions">
      <button id="acf7ic-mark-all-read" class="acf7ic-btn acf7ic-btn-secondary acf7ic-btn-sm">✓ Marcar todas leídas</button>
      <button id="acf7ic-clear-notifs" class="acf7ic-btn acf7ic-btn-danger acf7ic-btn-sm">🗑️ Limpiar todo</button>
      <span class="acf7ic-ver-badge">v<?php echo ACF7IC_VERSION; ?></span>
    </div>
  </div>
  <div class="acf7ic-subnav">
    <a class="acf7ic-subnav-item" href="<?php echo admin_url('admin.php?page=acf7ic'); ?>"><span class="nav-icon">🏠</span> Dashboard</a>
    <a class="acf7ic-subnav-item" href="<?php echo admin_url('admin.php?page=acf7ic-log'); ?>"><span class="nav-icon">📊</span> Historial</a>
    <a class="acf7ic-subnav-item active" href="<?php echo admin_url('admin.php?page=acf7ic-notifications'); ?>"><span class="nav-icon">🔔</span> Notificaciones</a>
  </div>
  <div class="acf7ic-content">
    <div style="display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap">
      <?php $filters=['all'=>'📋 Todas','unread'=>'🔵 Sin leer','read'=>'✅ Leídas'];
      foreach ($filters as $k=>$v): ?>
      <a href="<?php echo add_query_arg('filter',$k); ?>" class="acf7ic-btn acf7ic-btn-sm <?php echo ($filter===$k)?'acf7ic-btn-primary':'acf7ic-btn-secondary'; ?>"><?php echo $v; ?></a>
      <?php endforeach; ?>
    </div>
    <?php if (empty($notifications)): ?>
    <div style="text-align:center;padding:60px;background:var(--white);border:1.5px solid var(--bd);border-radius:12px">
      <div style="font-size:48px;margin-bottom:12px">🔕</div>
      <p style="color:var(--txt2);font-size:14px">No hay notificaciones para mostrar</p>
    </div>
    <?php else: ?>
    <?php foreach ($notifications as $n):
      // files ya fue decodificado en ACF7IC_Notifications::get()
      $files = is_array($n->files) ? $n->files : (json_decode($n->files, true) ?? []);
      $total_sz = array_sum(array_column($files, 'size'));
    ?>
    <div class="acf7ic-notif-card <?php echo $n->is_read ? '' : 'unread'; ?>" data-id="<?php echo $n->id; ?>">
      <div class="acf7ic-notif-icon">📎</div>
      <div class="acf7ic-notif-body">
        <div class="acf7ic-notif-title"><?php echo esc_html($n->form_title); ?></div>
        <div class="acf7ic-notif-meta">
          <?php echo count($files); ?> archivo(s) · <?php echo size_format($total_sz); ?> · IP: <?php echo esc_html($n->ip_address); ?> · <?php echo date_i18n('d/m/Y H:i', strtotime($n->created_at)); ?>
        </div>
        <?php if (!empty($files)): ?>
        <div class="acf7ic-notif-files">
          <?php foreach ($files as $f): ?>
          <span class="acf7ic-file-chip">📎 <?php echo esc_html($f['original_name'] ?? $f['saved_name'] ?? '—'); ?></span>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
      <div style="display:flex;flex-direction:column;gap:5px;flex-shrink:0">
        <?php if (!$n->is_read): ?>
        <button class="acf7ic-mark-read acf7ic-btn acf7ic-btn-secondary acf7ic-btn-xs">✓ Leído</button>
        <?php endif; ?>
        <button class="acf7ic-delete-notif acf7ic-btn acf7ic-btn-ghost acf7ic-btn-xs" data-id="<?php echo $n->id; ?>">🗑️</button>
      </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
<script>
jQuery(function($){
  $(document).on('click','.acf7ic-delete-notif',function(){
    var id=$(this).data('id');
    $.post(acf7ic_admin.ajax_url,{action:'acf7ic_delete_notif',nonce:acf7ic_admin.nonce,ids:[id]},function(r){
      if(r.success) $('[data-id="'+id+'"].acf7ic-notif-card').fadeOut(300,function(){$(this).remove();});
    });
  });
  $('#acf7ic-clear-notifs').on('click',function(){
    if(!confirm('¿Limpiar todas las notificaciones?'))return;
    $.post(acf7ic_admin.ajax_url,{action:'acf7ic_clear_notifs',nonce:acf7ic_admin.nonce},function(r){
      if(r.success) location.reload();
    });
  });
});
</script>
