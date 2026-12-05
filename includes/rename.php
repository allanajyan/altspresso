<?php
/**
 * Local media renaming. Old files remain available to preserve embedded URLs.
 */
if (!defined('ABSPATH')) exit;


add_action('admin_post_msa_rename_form', function() {
    $id = absint($_GET['id'] ?? 0);
    check_admin_referer('msa_rename_'.$id);
    if (!current_user_can('edit_post',$id) || !wp_attachment_is_image($id)) wp_die('Not allowed');
    $file = get_attached_file($id);
    if (!$file) wp_die('Local file not found.');
    $base = pathinfo($file, PATHINFO_FILENAME);
    $ext = pathinfo($file, PATHINFO_EXTENSION);
    ob_start();
    ?>
    <div style="max-width:640px;margin:25px auto;font-family:system-ui;color:#49352b">
      <h1>Let's give this file a proper name.</h1>
      <p>Current filename: <strong><?php echo esc_html(wp_basename($file)); ?></strong></p>
      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="msa_rename">
        <input type="hidden" name="id" value="<?php echo esc_attr($id); ?>">
        <?php wp_nonce_field('msa_rename_'.$id); ?>
        <label for="msa-name">New filename (without extension)</label><br>
        <input id="msa-name" name="filename" type="text" required maxlength="150" value="<?php echo esc_attr($base); ?>" style="padding:10px;width:65%;border:1px solid #b89578;border-radius:8px"> .<?php echo esc_html($ext); ?>
        <p>Old files will stay on disk so existing links continue to work. This uses extra storage. Your attachment ID and existing metadata stay the same.</p>
        <p>Local WordPress uploads only. Back up your site first. Offloaded media and third-party integrations are not supported.</p>
        <button type="submit" style="background:#674634;color:white;border:0;border-radius:8px;padding:12px 18px">Rename media file</button>
        <a href="<?php echo esc_url(get_edit_post_link($id,'raw')); ?>">Cancel</a>
      </form>
    </div>
    <?php
    wp_die(ob_get_clean(), 'Altspresso: Rename file', array('response'=>200));
});

add_action('admin_post_msa_rename', function() {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') wp_die('POST required');
    $id = absint($_POST['id'] ?? 0);
    check_admin_referer('msa_rename_'.$id);
    if (!current_user_can('edit_post',$id) || !wp_attachment_is_image($id)) wp_die('Not allowed');
    $raw = $_POST['filename'] ?? '';
    if (!is_string($raw)) wp_die('Invalid filename.');
    $name = sanitize_title(wp_unslash($raw));
    if (!$name || strlen($name)>150 || !preg_match('/^[a-z0-9_-]+$/D',$name)) wp_die('Please use a short descriptive filename with letters, numbers and hyphens.');
    $lock = '_msa_rename_lock';
    if (!add_post_meta($id,$lock,time(),true)) wp_die('A rename is already in progress. Contact your administrator if this persists.');
    try {
        $result = msa_rename_local_image($id,$name);
    } finally {
        delete_post_meta($id,$lock);
    }
    if (is_wp_error($result)) wp_die(esc_html($result->get_error_message()), 'Altspresso', array('back_link'=>true));
    wp_safe_redirect(add_query_arg('msa_renamed','1',get_edit_post_link($id,'raw')));
    exit;
});

function msa_rename_local_image($id,$name) {
    $file = get_attached_file($id,true);
    $uploads = wp_get_upload_dir();
    $root = realpath($uploads['basedir']);
    $real = $file ? realpath($file) : false;
    $meta = wp_get_attachment_metadata($id,true);
    $old_attached = get_post_meta($id,'_wp_attached_file',true);
    if (!$root || !$real || !is_file($real) || !is_readable($real) ||
        strpos(wp_normalize_path($real), trailingslashit(wp_normalize_path($root))) !== 0 ||
        get_attached_file($id) !== $file || !is_array($meta) || empty($meta['file']) ||
        $meta['file'] !== $old_attached || !is_string($old_attached)) {
        return new WP_Error('msa_local','Only standard local WordPress image uploads are supported.');
    }
    if (get_post_meta($id,'_wp_attachment_backup_sizes',true)) return new WP_Error('msa_edited','Images with WordPress edit backups are not supported yet.');
    $dir = dirname($real);
    $oldbase = wp_basename($real);
    $ext = pathinfo($oldbase,PATHINFO_EXTENSION);
    if (!$ext) return new WP_Error('msa_ext','Missing file extension.');
    $newbase = $name.'.'.$ext;
    if ($newbase === $oldbase) return true;
    $pairs = array($oldbase=>$newbase);
    $newmeta = $meta;
    $prefix = dirname($meta['file']);
    $newmeta['file'] = ($prefix==='.'?'':$prefix.'/').$newbase;
    // Assign unique derivative names while preserving sizes and metadata.
    foreach (($meta['sizes'] ?? array()) as $key=>$size) {
        if (!is_array($size) || empty($size['file']) || !is_string($size['file'])) return new WP_Error('msa_meta','Unsupported thumbnail metadata.');
        $old = $size['file'];
        if (!isset($pairs[$old])) {
            $suffix = sanitize_key((string)$key);
            $pairs[$old] = $name.'-'.$suffix.'.'.pathinfo($old,PATHINFO_EXTENSION);
        }
        $newmeta['sizes'][$key]['file'] = $pairs[$old];
    }
    if (!empty($meta['original_image'])) {
        $old = $meta['original_image'];
        if (!is_string($old)) return new WP_Error('msa_meta','Unsupported original image metadata.');
        if (!isset($pairs[$old])) $pairs[$old] = $name.'-original.'.pathinfo($old,PATHINFO_EXTENSION);
        $newmeta['original_image'] = $pairs[$old];
    }
    if (count(array_unique($pairs)) !== count($pairs)) return new WP_Error('msa_collision','Generated filenames collide. Try another name.');
    foreach ($pairs as $old=>$new) {
        if ($old !== wp_basename($old) || $new !== wp_basename($new) || strpos($old,'\\')!==false || strpos($new,'\\')!==false ||
            !is_file($dir.'/'.$old) || is_link($dir.'/'.$old) || file_exists($dir.'/'.$new) || is_link($dir.'/'.$new))
            return new WP_Error('msa_collision','A file is missing or the new filename already exists. Nothing was changed.');
    }
    $created = array();
    foreach ($pairs as $old=>$new) {
        // Exclusive creation prevents overwriting a file created concurrently.
        $in = fopen($dir.'/'.$old,'rb');
        $out = $in ? fopen($dir.'/'.$new,'xb') : false;
        if ($out) $created[] = $dir.'/'.$new;
        $copied = $out ? stream_copy_to_stream($in,$out) : false;
        if ($in) fclose($in);
        if ($out) fclose($out);
        if ($copied === false || $copied !== filesize($dir.'/'.$old)) {
            foreach ($created as $path) wp_delete_file($path);
            return new WP_Error('msa_copy','Could not copy every image file. Original files are unchanged.');
        }
        $permissions = fileperms($dir.'/'.$old);
        if ($permissions !== false) chmod($dir.'/'.$new,$permissions & 0777);
    }
    $changed = update_attached_file($id,$dir.'/'.$newbase);
    $updated = $changed ? wp_update_attachment_metadata($id,$newmeta) : false;
    if (!$changed || !$updated || get_post_meta($id,'_wp_attached_file',true)!==$newmeta['file'] ||
        get_post_meta($id,'_wp_attachment_metadata',true)!==$newmeta) {
        update_post_meta($id,'_wp_attached_file',$old_attached);
        update_post_meta($id,'_wp_attachment_metadata',$meta);
        if (get_post_meta($id,'_wp_attached_file',true)===$old_attached && get_post_meta($id,'_wp_attachment_metadata',true)===$meta) {
            foreach ($created as $path) wp_delete_file($path);
        }
        return new WP_Error('msa_save','Could not update attachment metadata. Original files remain available. Check attachment details before retrying.');
    }
    return true;
}
add_action('admin_notices',function(){
    if (isset($_GET['msa_renamed']) && $_GET['msa_renamed']==='1') echo '<div class="notice notice-success is-dismissible"><p>Fresh name, same image. Old URLs are still available.</p></div>';
});

add_action('wp_ajax_msa_inline_rename', function() {
    check_ajax_referer('msa_inline_generate','nonce');
    $id=absint($_POST['id']??0);
    if (!$id || !current_user_can('edit_post',$id) || !wp_attachment_is_image($id)) wp_send_json_error(array('message'=>'Not allowed.'),403);
    $raw=$_POST['filename']??'';
    if (!is_string($raw)) wp_send_json_error(array('message'=>'Invalid filename.'),400);
    $name=sanitize_title(wp_unslash($raw));
    if (!$name || strlen($name)>150 || !preg_match('/^[a-z0-9_-]+$/D',$name)) wp_send_json_error(array('message'=>'Use letters, numbers and hyphens.'),400);
    if (!add_post_meta($id,'_msa_rename_lock',time(),true)) wp_send_json_error(array('message'=>'A rename is already in progress.'),409);
    try {
        $result=msa_rename_local_image($id,$name);
    } finally {
        delete_post_meta($id,'_msa_rename_lock');
    }
    if (is_wp_error($result)) wp_send_json_error(array('message'=>$result->get_error_message()),400);
    $file=get_attached_file($id);
    wp_send_json_success(array('filename'=>wp_basename($file),'base'=>pathinfo($file,PATHINFO_FILENAME),'attachment'=>wp_prepare_attachment_for_js($id),'message'=>'Filename saved.'));
});
