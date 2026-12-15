<?php
if (!defined('ABSPATH')) exit;

add_action('admin_menu',function(){
    add_submenu_page('msa','Bulk Optimization','Bulk Optimization','manage_options','msa-optimize','msa_optimize_page');
});
add_action('admin_enqueue_scripts',function($hook){
    if($hook!=='altspresso_page_msa-optimize' && (!isset($_GET['page'])||$_GET['page']!=='msa-optimize'))return;
    if(!current_user_can('manage_options'))return;
    wp_enqueue_style('msa-bulk',plugins_url('../assets/bulk.css',__FILE__),array(),'0.8.0');
    wp_enqueue_script('msa-optimize',plugins_url('../assets/optimize.js',__FILE__),array('jquery'),'0.8.0',true);
    wp_localize_script('msa-optimize','msaOptimize',array('url'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('msa_optimize')));
});
function msa_optimize_local($file){
    $root=realpath(wp_get_upload_dir()['basedir']);
    $real=is_string($file)?realpath($file):false;
    return $root&&$real&&!is_link($file)&&is_file($real)&&is_readable($real)&&strpos(wp_normalize_path($real),trailingslashit(wp_normalize_path($root)))===0?$real:false;
}
function msa_optimize_page(){
    if(!current_user_can('manage_options'))return;
    $page=max(1,absint($_GET['paged']??1));
    $search=isset($_GET['s'])&&is_string($_GET['s'])?sanitize_text_field(wp_unslash($_GET['s'])):'';
    $filter=isset($_GET['format'])&&is_string($_GET['format'])?sanitize_key(wp_unslash($_GET['format'])):'eligible';
    if(!in_array($filter,array('all','eligible','webp'),true))$filter='eligible';
    $mime=$filter==='eligible'?array('image/jpeg','image/png'):($filter==='webp'?'image/webp':'image');
    $q=new WP_Query(array('post_type'=>'attachment','post_status'=>'inherit','post_mime_type'=>$mime,'posts_per_page'=>30,'paged'=>$page,'s'=>$search,'orderby'=>'date','order'=>'DESC'));
    $supported=msa_webp_supported()&&in_array('image/webp',get_allowed_mime_types(),true);
    msa_header('Bulk Optimization','A lighter brew for your Media Library.');
    ?>
    <details class="msa-card" open><summary><strong>How to Use Bulk Optimization</strong></summary>
    <ol><li><strong>Choose Your Images:</strong> Search or filter your library and select JPEG or PNG images on this page.</li>
    <li><strong>Set Your Image Quality:</strong> Start at 85% for a balance of quality and size.</li>
    <li><strong>Keep Your Originals:</strong> Existing original files and thumbnails are always retained to protect published URLs.</li>
    <li><strong>Start Optimization:</strong> Click Optimize Selected. Keep this page open; images are processed one at a time. Stop finishes the current request.</li>
    <li><strong>Review Your Results:</strong> Check the new format, primary file size and visual quality. Failed or larger conversions are skipped.</li></ol>
    <p><strong>A Little Heads-Up:</strong> Back up your site first. Old URLs will still serve old files. Retaining originals increases disk usage. Offloaded files, edited images, animated PNG and unsupported formats are skipped. Conversion is local and does not use AI. A Restore Original action is available for unchanged attachments converted here.</p></details>
    <section class="msa-card"><h2>Optimization Settings</h2>
    <p><?php echo $supported?'WebP Encoding Available':'WebP Encoding Unavailable or Not Allowed'; ?></p>
    <label for="msa-opt-quality">WebP Quality: <output id="msa-opt-quality-value"><?php echo esc_html(get_option('msa_webp_quality',85)); ?></output>%</label>
    <input type="range" id="msa-opt-quality" min="50" max="100" value="<?php echo esc_attr(get_option('msa_webp_quality',85)); ?>">
    <p>Original Images: Always Retained for Existing Media</p></section>
    <div class="msa-card msa-bulk-card">
    <form method="get" class="msa-bulk-filters"><input type="hidden" name="page" value="msa-optimize"><label for="msa-opt-search" class="screen-reader-text">Search Images</label><input type="search" id="msa-opt-search" name="s" value="<?php echo esc_attr($search); ?>" placeholder="Search Images">
    <label>Format <select name="format"><option value="eligible" <?php selected($filter,'eligible'); ?>>JPEG / PNG</option><option value="all" <?php selected($filter,'all'); ?>>All Images</option><option value="webp" <?php selected($filter,'webp'); ?>>WebP</option></select></label><button class="button">Filter</button></form>
    <p><?php echo esc_html(number_format_i18n($q->found_posts)); ?> Matching Images</p>
    <div class="msa-bulk-toolbar"><label><input type="checkbox" id="msa-opt-all"> Select This Page</label><span id="msa-opt-count">0 selected</span>
    <button type="button" class="button button-primary" id="msa-opt-start" data-supported="<?php echo $supported?'1':'0'; ?>" disabled>Optimize Selected</button><button type="button" class="button" id="msa-opt-stop" hidden>Stop After Current Image</button></div>
    <div id="msa-opt-progress" role="status" aria-live="polite"></div>
    <div class="msa-bulk-table-wrap"><table class="widefat msa-bulk-table"><thead><tr><th>Select</th><th>Image / Filename</th><th>Format</th><th>Primary File Size</th><th>Result</th><th>Restore</th></tr></thead><tbody>
    <?php foreach($q->posts as $p){if(!current_user_can('edit_post',$p->ID))continue;
    $file=get_attached_file($p->ID,true);$local=msa_optimize_local($file);
    $eligible=$local&&in_array($p->post_mime_type,array('image/jpeg','image/png'),true)&&!get_post_meta($p->ID,'_msa_opt_backup',true);
    $backup=get_post_meta($p->ID,'_msa_opt_backup',true);
    $record=get_post_meta($p->ID,'_msa_webp_conversion',true); ?>
    <tr data-id="<?php echo esc_attr($p->ID); ?>"><td><input type="checkbox" class="msa-opt-select" aria-label="<?php echo esc_attr('Select Image '.$p->ID); ?>" <?php disabled(!$eligible||!$supported); ?>></td>
    <td><div class="msa-bulk-image"><?php echo wp_get_attachment_image($p->ID,array(48,48),true,array('alt'=>'')); ?><span class="msa-opt-name"><?php echo esc_html(wp_basename((string)$file)); ?></span></div></td>
    <td class="msa-opt-format"><?php echo esc_html($p->post_mime_type); ?></td><td class="msa-opt-size"><?php echo esc_html($local?size_format(filesize($local),1):'Unavailable'); ?></td>
    <td class="msa-opt-status"><?php echo esc_html(is_array($record)&&isset($record['status'])?$record['status']:($eligible?'Ready to Check':($p->post_mime_type==='image/webp'?'Already WebP':'Not Eligible'))); ?></td>
    <td><button type="button" class="button msa-opt-restore" <?php disabled(!is_array($backup)); ?>>Restore Original</button></td></tr>
    <?php } if(!$q->posts){ ?><tr><td colspan="6">No Images Found.</td></tr><?php } ?>
    </tbody></table></div><div class="msa-bulk-pagination"><?php echo wp_kses_post(paginate_links(array('base'=>add_query_arg('paged','%#%'),'format'=>'','current'=>$page,'total'=>$q->max_num_pages))); ?></div></div></div>
    <?php
}
function msa_optimize_existing($id,$quality){
    $post=get_post($id);$file=get_attached_file($id,true);$real=msa_optimize_local($file);
    $meta=wp_get_attachment_metadata($id,true);$attached=get_post_meta($id,'_wp_attached_file',true);
    if(!$post||!$real||!is_array($meta)||empty($meta['file'])||$meta['file']!==$attached||!in_array($post->post_mime_type,array('image/jpeg','image/png'),true)||get_post_meta($id,'_msa_opt_backup',true))return new WP_Error('msa_eligible','Not an eligible local JPEG or PNG.');
    if(get_attached_file($id)!==$file||get_post_meta($id,'_wp_attachment_backup_sizes',true)||!empty($meta['original_image']))return new WP_Error('msa_edited','Skipped: offloaded, scaled or edited image.');
    if(!msa_webp_supported()||!in_array('image/webp',get_allowed_mime_types(),true))return new WP_Error('msa_support','WebP is unavailable.');
    $bytes=filesize($real);$dims=wp_getimagesize($real);
    if(!$bytes||$bytes>25*1024*1024||!$dims||$dims[0]*$dims[1]>24000000||wp_get_image_mime($real)!==$post->post_mime_type)return new WP_Error('msa_limit','Skipped: image format or size exceeds limits.');
    if($post->post_mime_type==='image/png'&&!msa_webp_static_png($real))return new WP_Error('msa_animation','Skipped: animated or unreadable PNG.');
    // Convert every registered existing size at its exact dimensions; never overwrite old files.
    $sources=array('full'=>array('file'=>wp_basename($real),'width'=>$dims[0],'height'=>$dims[1]));
    foreach(($meta['sizes']??array()) as $key=>$size){
        if(!is_array($size)||empty($size['file'])||wp_basename($size['file'])!==$size['file']||empty($size['width'])||empty($size['height']))return new WP_Error('msa_metadata','Skipped: unsupported thumbnail metadata.');
        $sources[$key]=$size;
    }
    $dir=dirname($real);$created=array();$mapped=array();$newmeta=$meta;$committed=false;$db_started=false;
    $backup=array('attached'=>$attached,'meta'=>$meta,'mime'=>$post->post_mime_type,'record'=>get_post_meta($id,'_msa_webp_conversion',true));
    try{
        foreach($sources as $key=>$source){
            $src=msa_optimize_local($dir.'/'.$source['file']);
            if(!$src||dirname($src)!==$dir||!in_array(wp_get_image_mime($src),array('image/jpeg','image/png'),true)|| (wp_get_image_mime($src)==='image/png'&&!msa_webp_static_png($src)))throw new RuntimeException('A registered image size is missing or unsupported.');
            if(isset($mapped[$src])){$saved=$mapped[$src];}
            else{
                $editor=wp_get_image_editor($src);if(is_wp_error($editor))throw new RuntimeException('Image editor could not open a file.');
                $actual=$editor->get_size();if((int)$actual['width']!==(int)$source['width']||(int)$actual['height']!==(int)$source['height'])throw new RuntimeException('Image dimensions do not match attachment metadata.');
                if(is_wp_error($editor->set_quality($quality)))throw new RuntimeException('Image quality setting failed.');
                $name=wp_unique_filename($dir,pathinfo($src,PATHINFO_FILENAME).'.webp');$dest=$dir.'/'.$name;
                $handle=fopen($dest,'x');if(!$handle)throw new RuntimeException('Could not reserve output file.');fclose($handle);$created[]=$dest;
                $result=$editor->save($dest,'image/webp');unset($editor);clearstatcache(true,$dest);$out=wp_getimagesize($dest);
                if(is_wp_error($result)||!$out||wp_get_image_mime($dest)!=='image/webp'||$out[0]!==$actual['width']||$out[1]!==$actual['height']||!filesize($dest))throw new RuntimeException('WebP output verification failed.');
                if(filesize($dest)>=filesize($src))throw new RuntimeException('Skipped: a converted file was not smaller than its original.');
                $saved=array('file'=>$name,'filesize'=>filesize($dest));$mapped[$src]=$saved;
            }
            if($key==='full'){
                $newfile=$dir.'/'.$saved['file'];$newmeta['file']=_wp_relative_upload_path($newfile);$newmeta['filesize']=$saved['filesize'];
            }else{
                $newmeta['sizes'][$key]=array_merge($source,$saved,array('mime-type'=>'image/webp'));
            }
        }
        $backup['converted_attached']=$newmeta['file'];$backup['converted_meta']=$newmeta;
        if(get_post_meta($id,'_wp_attached_file',true)!==$attached||wp_get_attachment_metadata($id,true)!==$meta)throw new RuntimeException('Attachment changed during optimization.');
        if(!add_post_meta($id,'_msa_opt_backup',$backup,true))throw new RuntimeException('Could not save restoration data.');
        $db_started=true;
        update_attached_file($id,$newfile);wp_update_attachment_metadata($id,$newmeta);
        $updated=wp_update_post(array('ID'=>$id,'post_mime_type'=>'image/webp'),true);
        if(is_wp_error($updated)||get_post_meta($id,'_wp_attached_file',true)!==$newmeta['file']||wp_get_attachment_metadata($id,true)!==$newmeta||get_post_mime_type($id)!=='image/webp')throw new RuntimeException('Attachment update could not be verified.');
        $committed=true;
        update_post_meta($id,'_msa_webp_conversion',array('status'=>'Converted to WebP','original_bytes'=>$bytes,'webp_bytes'=>$newmeta['filesize'],'original_retained'=>true));
        return array('changed'=>true,'message'=>'Converted: '.size_format($bytes,1).' to '.size_format($newmeta['filesize'],1),'name'=>wp_basename($newfile),'size'=>size_format($newmeta['filesize'],1),'format'=>'image/webp','bytes_saved'=>$bytes-$newmeta['filesize'],'restore'=>true);
    }catch(Throwable $e){
        if($db_started&&!$committed){
            update_post_meta($id,'_wp_attached_file',$attached);update_post_meta($id,'_wp_attachment_metadata',$meta);wp_update_post(array('ID'=>$id,'post_mime_type'=>$post->post_mime_type));
            if(get_post_meta($id,'_wp_attached_file',true)===$attached&&wp_get_attachment_metadata($id,true)===$meta&&get_post_mime_type($id)===$post->post_mime_type)delete_post_meta($id,'_msa_opt_backup');
            else return new WP_Error('msa_rollback','Attachment rollback could not be verified. Both sets of files retained; contact your administrator.');
        }
        if(!$committed)foreach($created as $path)wp_delete_file($path);
        return new WP_Error('msa_convert',$e->getMessage());
    }
}
function msa_optimize_restore($id){
    $b=get_post_meta($id,'_msa_opt_backup',true);
    if(!is_array($b)||empty($b['attached'])||empty($b['meta'])||empty($b['converted_meta']))return new WP_Error('msa_restore','No restoration data.');
    if(get_post_meta($id,'_wp_attached_file',true)!==$b['converted_attached']||wp_get_attachment_metadata($id,true)!==$b['converted_meta']||get_post_mime_type($id)!=='image/webp')return new WP_Error('msa_changed','Attachment changed since conversion; automatic restoration is unsafe.');
    $file=trailingslashit(wp_get_upload_dir()['basedir']).$b['attached'];$real=msa_optimize_local($file);
    if(!$real||wp_get_image_mime($real)!==$b['mime'])return new WP_Error('msa_missing','Original image is missing.');
    foreach(($b['meta']['sizes']??array()) as $size)if(empty($size['file'])||!msa_optimize_local(dirname($real).'/'.$size['file']))return new WP_Error('msa_missing','An original thumbnail is missing.');
    update_attached_file($id,$file);wp_update_attachment_metadata($id,$b['meta']);wp_update_post(array('ID'=>$id,'post_mime_type'=>$b['mime']));
    if(get_post_meta($id,'_wp_attached_file',true)!==$b['attached']||wp_get_attachment_metadata($id,true)!==$b['meta']||get_post_mime_type($id)!==$b['mime']){
        update_post_meta($id,'_wp_attached_file',$b['converted_attached']);update_post_meta($id,'_wp_attachment_metadata',$b['converted_meta']);wp_update_post(array('ID'=>$id,'post_mime_type'=>'image/webp'));
        return new WP_Error('msa_restore_failed','Restore could not be verified. Both file sets retained; review attachment before retrying.');
    }
    if(is_array($b['record']))update_post_meta($id,'_msa_webp_conversion',$b['record']);else delete_post_meta($id,'_msa_webp_conversion');
    delete_post_meta($id,'_msa_opt_backup');
    return array('changed'=>true,'message'=>'Original Restored; WebP Copies Retained','name'=>wp_basename($file),'size'=>size_format(filesize($real),1),'format'=>$b['mime'],'restore'=>false);
}
add_action('wp_ajax_msa_optimize',function(){
    check_ajax_referer('msa_optimize','nonce');
    $id=absint($_POST['id']??0);
    if(!current_user_can('manage_options')||!current_user_can('edit_post',$id)||!wp_attachment_is_image($id))wp_send_json_error(array('message'=>'Not allowed.'),403);
    $mode=isset($_POST['mode'])&&is_string($_POST['mode'])?sanitize_key(wp_unslash($_POST['mode'])):'';
    if(!in_array($mode,array('convert','restore'),true))wp_send_json_error(array('message'=>'Invalid action.'),400);
    if(!add_post_meta($id,'_msa_rename_lock',time(),true))wp_send_json_error(array('message'=>'Image operation already in progress.'),409);
    try{$result=$mode==='restore'?msa_optimize_restore($id):msa_optimize_existing($id,max(50,min(100,absint($_POST['quality']??85))));}
    finally{delete_post_meta($id,'_msa_rename_lock');}
    if(is_wp_error($result))wp_send_json_error(array('message'=>$result->get_error_message()),400);
    wp_send_json_success($result);
});
