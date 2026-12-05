<?php
if (!defined('ABSPATH')) exit;

add_action('admin_menu',function(){
    add_submenu_page('msa','Bulk Brewing','Bulk Brewing','manage_options','msa-bulk','msa_bulk_page');
});
add_action('admin_enqueue_scripts',function($hook){
    if (!current_user_can('manage_options') || !isset($_GET['page']) || $_GET['page']!=='msa-bulk') return;
    wp_enqueue_script('msa-bulk',plugins_url('../assets/bulk.js',__FILE__),array('jquery'),'0.6.2',true);
    wp_localize_script('msa-bulk','msaBulk',array('url'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('msa_bulk_generate')));
    wp_enqueue_style('msa-bulk',plugins_url('../assets/bulk.css',__FILE__),array(),'0.6.2');
});
function msa_bulk_page(){
    if (!current_user_can('manage_options')) return;
    $page=max(1,absint($_GET['paged']??1));
    $search=isset($_GET['s'])&&is_string($_GET['s'])?sanitize_text_field(wp_unslash($_GET['s'])):'';
    $missing=isset($_GET['missing'])&&$_GET['missing']==='1';
    $args=array('post_type'=>'attachment','post_status'=>'inherit','post_mime_type'=>'image','posts_per_page'=>30,'paged'=>$page,'s'=>$search,'orderby'=>'date','order'=>'DESC');
    if ($missing) $args['meta_query']=array('relation'=>'OR',array('key'=>'_wp_attachment_image_alt','compare'=>'NOT EXISTS'),array('key'=>'_wp_attachment_image_alt','value'=>'','compare'=>'='));
    $query=new WP_Query($args);
    $ai=msa_ai_ready();
    msa_header('Bulk Brewing','A whole batch of metadata, minus the repetitive clicking.');
    ?>
    <div class="msa-card msa-bulk-card">
      <form method="get" class="msa-bulk-filters">
        <input type="hidden" name="page" value="msa-bulk">
        <label for="msa-bulk-search" class="screen-reader-text">Search images</label>
        <input type="search" id="msa-bulk-search" name="s" value="<?php echo esc_attr($search); ?>" placeholder="Search images">
        <label><input type="checkbox" name="missing" value="1" <?php checked($missing); ?>> Missing alt text</label>
        <button class="button">Filter</button>
      </form>
      <div class="msa-bulk-toolbar">
        <label><input type="checkbox" id="msa-bulk-all"> Select this page</label>
        <span id="msa-bulk-count">0 selected</span>
        <label for="msa-bulk-mode" class="screen-reader-text">Generation mode</label>
        <select id="msa-bulk-mode"><option value="custom">Custom Brew</option><?php if($ai){ ?><option value="ai">AI-Assisted Brew</option><?php } ?></select>
        <button type="button" class="button button-primary" id="msa-bulk-start" disabled>Generate Selected</button>
        <button type="button" class="button" id="msa-bulk-rename" disabled>Rename Selected</button>
        <button type="button" class="button" id="msa-bulk-stop" hidden>Stop after current image</button>
      </div>
      <p class="msa-bulk-help">Fills empty fields using your settings. Existing custom metadata stays intact. Select only images that need descriptions; decorative images may intentionally have empty alt text. AI mode sends selected images to your selected provider and may incur charges. Edit filenames below, then select the images and click Rename selected. Old URLs remain available and extra disk space is used. Keep this page open.</p>
      <div id="msa-bulk-progress" role="status" aria-live="polite"></div>
      <div class="msa-bulk-table-wrap"><table class="widefat msa-bulk-table"><thead><tr><th scope="col">Select</th><th scope="col">Image / filename</th><th scope="col">Alt text</th><th scope="col">Title</th><th scope="col">Description</th><th scope="col">Status</th></tr></thead><tbody>
      <?php foreach($query->posts as $p){ if(!current_user_can('edit_post',$p->ID)) continue; ?>
        <tr data-id="<?php echo esc_attr($p->ID); ?>">
          <td><input type="checkbox" class="msa-bulk-select" aria-label="<?php echo esc_attr('Select image '.$p->ID); ?>"></td>
          <td><div class="msa-bulk-image"><?php echo wp_get_attachment_image($p->ID,array(48,48),true,array('alt'=>'')); ?><?php $file=get_attached_file($p->ID); $base=pathinfo((string)$file,PATHINFO_FILENAME); $ext=pathinfo((string)$file,PATHINFO_EXTENSION); ?><div class="msa-bulk-filename"><input type="text" class="msa-bulk-name" aria-label="<?php echo esc_attr('Filename for image '.$p->ID); ?>" maxlength="150" value="<?php echo esc_attr($base); ?>" data-original="<?php echo esc_attr($base); ?>" <?php disabled(!$file || !is_file($file)); ?>><small><?php echo esc_html('.'.$ext); ?></small></div></div></td>
          <td class="msa-bulk-alt"><?php echo esc_html(get_post_meta($p->ID,'_wp_attachment_image_alt',true)); ?></td>
          <td class="msa-bulk-title"><?php echo esc_html($p->post_title); ?></td>
          <td class="msa-bulk-description"><?php echo esc_html($p->post_content); ?></td>
          <td class="msa-bulk-status">Ready</td>
        </tr>
      <?php } if(!$query->posts){ ?><tr><td colspan="6">No images found.</td></tr><?php } ?>
      </tbody></table></div>
      <div class="msa-bulk-pagination"><?php echo wp_kses_post(paginate_links(array('base'=>add_query_arg('paged','%#%'),'format'=>'','current'=>$page,'total'=>$query->max_num_pages))); ?></div>
    </div></div>
    <?php
}
add_action('wp_ajax_msa_bulk_generate',function(){
    check_ajax_referer('msa_bulk_generate','nonce');
    $id=absint($_POST['id']??0);
    if(!current_user_can('manage_options')||!$id||!current_user_can('edit_post',$id)||!wp_attachment_is_image($id)) wp_send_json_error(array('message'=>'Not allowed.'),403);
    $mode=isset($_POST['mode'])&&is_string($_POST['mode'])?sanitize_key(wp_unslash($_POST['mode'])):'custom';
    if(!in_array($mode,array('custom','ai'),true)) wp_send_json_error(array('message'=>'Invalid mode.'),400);
    if($mode==='ai'&&!msa_ai_ready()) wp_send_json_error(array('message'=>'Configure AI in Settings first.'),400);
    $before=get_post($id);
    $old_alt=get_post_meta($id,'_wp_attachment_image_alt',true);
    $data=$mode==='ai'?msa_ai_data($id):array();
    if(is_wp_error($data)) wp_send_json_error(array('message'=>$data->get_error_message()),400);
    msa_fill($id,$data,false,true);
    $p=get_post($id);
    $alt=get_post_meta($id,'_wp_attachment_image_alt',true);
    $changed=($old_alt!==$alt||$before->post_title!==$p->post_title||$before->post_content!==$p->post_content);
    wp_send_json_success(array('alt'=>$alt,'title'=>$p->post_title,'description'=>$p->post_content,'changed'=>$changed,'message'=>$changed?'Updated':'No changes'));
});

add_action('wp_ajax_msa_bulk_rename',function(){
    check_ajax_referer('msa_bulk_generate','nonce');
    $id=absint($_POST['id']??0);
    if(!current_user_can('manage_options')||!$id||!current_user_can('edit_post',$id)||!wp_attachment_is_image($id)) wp_send_json_error(array('message'=>'Not allowed.'),403);
    $raw=$_POST['filename']??'';
    if(!is_string($raw)) wp_send_json_error(array('message'=>'Invalid filename.'),400);
    $name=sanitize_title(wp_unslash($raw));
    if(!$name||strlen($name)>150||!preg_match('/^[a-z0-9_-]+$/D',$name)) wp_send_json_error(array('message'=>'Use letters, numbers and hyphens.'),400);
    if(!add_post_meta($id,'_msa_rename_lock',time(),true)) wp_send_json_error(array('message'=>'Rename already in progress.'),409);
    try {
        $before=pathinfo((string)get_attached_file($id),PATHINFO_FILENAME);
        $result=msa_rename_local_image($id,$name);
    } finally {
        delete_post_meta($id,'_msa_rename_lock');
    }
    if(is_wp_error($result)) wp_send_json_error(array('message'=>$result->get_error_message()),400);
    $base=pathinfo((string)get_attached_file($id),PATHINFO_FILENAME);
    wp_send_json_success(array('base'=>$base,'changed'=>$base!==$before,'message'=>$base!==$before?'Renamed':'No changes'));
});
