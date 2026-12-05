<?php
if (!defined('ABSPATH')) exit;

add_action('admin_enqueue_scripts', function() {
    if (!current_user_can('upload_files')) return;
    wp_enqueue_script('msa-inline', plugins_url('../assets/inline.js', __FILE__), array('jquery'), '0.5.6', true);
    wp_localize_script('msa-inline', 'msaInline', array('url'=>admin_url('admin-ajax.php'), 'nonce'=>wp_create_nonce('msa_inline_generate')));
    wp_enqueue_style('msa-inline', plugins_url('../assets/inline.css', __FILE__), array(), '0.5.6');
});

add_action('wp_ajax_msa_inline_generate', function() {
    check_ajax_referer('msa_inline_generate','nonce');
    $id=absint($_POST['id']??0);
    if (!$id || !current_user_can('edit_post',$id) || !wp_attachment_is_image($id)) wp_send_json_error(array('message'=>'Not allowed.'),403);
    $data=msa_ai_data($id);
    $warning='';
    if (is_wp_error($data)) {
        $warning=$data->get_error_message();
        update_post_meta($id,'_msa_ai_status',$warning);
        $data=array();
    } else {
        delete_post_meta($id,'_msa_ai_status');
    }
    $before=get_post($id);
    $old_alt=get_post_meta($id,'_wp_attachment_image_alt',true);
    msa_fill($id,$data,false,true);
    $p=get_post($id);
    $alt=get_post_meta($id,'_wp_attachment_image_alt',true);
    $changed=($old_alt!==$alt || $before->post_title!==$p->post_title || $before->post_content!==$p->post_content);
    wp_send_json_success(array('alt'=>$alt,'title'=>$p->post_title,'description'=>$p->post_content,
        'message'=>$warning ? $warning.' Local templates were tried.' : ($changed ? 'Freshly brewed!' : 'Nothing to update. Check your templates and fields.'),
        'warning'=>(bool)$warning));
});
