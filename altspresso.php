<?php
/**
 * Plugin Name: Altspresso - Media SEO Assistant
 * Description: Automatically generate image alt text, titles and descriptions, rename media files and convert new uploads to WebP. I got tired of typing alt text for every. single. image. And was I about to pay for another premium plugin just to automate it? Absolutely not. Less typing, more sipping.
 * Version: 0.8.0
 * Author: The Geekly Gal
 * Author URI: https://projects.thegeeklygal.com/
 * Plugin URI: https://promptuccino.com/altspresso/
 * Text Domain: altspresso
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 */
if (!defined('ABSPATH')) exit;
function msa_fill($id, $data = array(), $upload = false, $manual = false) {
 if (!wp_attachment_is_image($id)) return;
 $p = get_post($id); if (!$p) return;
 $raw = pathinfo(get_attached_file($id), PATHINFO_FILENAME);
 $meta = wp_get_attachment_metadata($id);
 $original = !empty($meta['original_image']) ? pathinfo($meta['original_image'], PATHINFO_FILENAME) : preg_replace('/-scaled$/i', '', $raw);
 $name = ucfirst(trim(preg_replace('/[-_]+/', ' ', $original)));
 $normalize = static function($v){return strtolower(trim(preg_replace('/[-_\s]+/', ' ', $v)));};
 $default_title = !$p->post_title || in_array($normalize($p->post_title), array($normalize($raw),$normalize($original)), true);
 $meaningful = !preg_match('/^(?:(?:img|dsc|dscn|pxl|image|photo|screenshot|screen shot|untitled|file)\s*)?[0-9\s.()]+$/i', $name) && !preg_match('/^(img|dsc|dscn|pxl|image|photo|screenshot|untitled|file)$/i', $name);
 $title = !$default_title ? $p->post_title : $name;
 $vars = array('{filename}'=>$meaningful?$name:'', '{title}'=>$meaningful || !$default_title ? $title:'', '{site_name}'=>get_bloginfo('name'));
 $defaults = array('alt'=>'{filename}', 'title'=>'{filename}', 'description'=>'');
 $update = array('ID'=>$id);
 foreach ($defaults as $field=>$default) {
  if (!get_option('msa_field_'.$field, '1')) continue;
  $template = get_option('msa_template_'.$field,$default);
  $value = isset($data[$field]) ? $data[$field] : strtr($template,$vars);
  if (!isset($data[$field]) && (!$meaningful && (strpos($template,'{filename}')!==false || (strpos($template,'{title}')!==false && !$vars['{title}'])))) continue;
  $value = sanitize_textarea_field($value); if (trim($value)==='') continue;
  if ($field==='alt' && (!metadata_exists('post',$id,'_wp_attachment_image_alt') || (($upload || $manual) && trim((string)get_post_meta($id,'_wp_attachment_image_alt',true))===''))) update_post_meta($id,'_wp_attachment_image_alt',sanitize_text_field($value));
  if ($field==='title' && $default_title) $update['post_title']=sanitize_text_field($value);
  if ($field==='description' && !$p->post_content) $update['post_content']=$value;
 }
 if (count($update)>1) wp_update_post($update);
}
// Run after WordPress has created the attachment metadata; never send images unless opted in.
add_filter('wp_generate_attachment_metadata', function($metadata, $id, $context = 'create') {
 if ($context !== 'create' || !get_option('msa_auto','1') || !wp_attachment_is_image($id) || get_post_meta($id,'_msa_auto_processed',true)) return $metadata;
 // Avoid duplicate automatic requests on thumbnail regeneration.
 if (!add_post_meta($id,'_msa_auto_processed','1',true)) return $metadata;
 $data = msa_ai_data($id);
 if (is_wp_error($data)) {
  update_post_meta($id,'_msa_ai_status',$data->get_error_message());
  $data = array();
 } else { delete_post_meta($id,'_msa_ai_status'); }
 msa_fill($id,$data,true);
 return $metadata;
}, 20, 3);
add_action('admin_menu',function(){
 add_menu_page('Altspresso - Media SEO Assistant','Altspresso','manage_options','msa','msa_home','dashicons-format-image');
 add_submenu_page('msa','Overview','Overview','manage_options','msa','msa_home');
 add_submenu_page('msa','Settings','Settings','manage_options','msa-settings','msa_settings');
 add_submenu_page('msa','How to Use','How to Use','manage_options','msa-guide','msa_guide');
});
add_filter('plugin_action_links_'.plugin_basename(__FILE__),function($links){array_unshift($links,'<a href="'.esc_url(admin_url('admin.php?page=msa-settings')).'">Settings</a>','<a href="'.esc_url(admin_url('admin.php?page=msa-guide')).'">How to Use</a>');return $links;});
add_filter('plugin_row_meta',function($links,$file){if($file===plugin_basename(__FILE__))$links[]='<a href="https://buymeacoffee.com/thegeeklygal" target="_blank" rel="noopener noreferrer">Buy me a coffee</a>';return $links;},10,2);
add_action('admin_enqueue_scripts',function($hook){$screen=get_current_screen();if($screen && ($hook==='toplevel_page_msa' || (isset($_GET['page']) && is_string($_GET['page']) && in_array(sanitize_key(wp_unslash($_GET['page'])),array('msa-settings','msa-guide','msa-bulk','msa-optimize'),true))))wp_enqueue_style('msa-admin',plugins_url('admin.css',__FILE__),array(),'0.8.0');});
function msa_header($heading,$subtitle){ ?>
<div class="wrap msa-wrap"><div class="msa-hero"><span class="msa-kicker">ALTSPRESSO / BY THE GEEKLY GAL</span><h1><?php echo esc_html($heading); ?></h1><p><?php echo esc_html($subtitle); ?></p></div><nav class="msa-nav" aria-label="Plugin navigation"><a href="<?php echo esc_url(admin_url('admin.php?page=msa')); ?>">Overview</a><a href="<?php echo esc_url(admin_url('admin.php?page=msa-bulk')); ?>">Bulk Brewing</a><a href="<?php echo esc_url(admin_url('admin.php?page=msa-optimize')); ?>">Bulk Optimization</a><a href="<?php echo esc_url(admin_url('admin.php?page=msa-settings')); ?>">Settings</a><a href="<?php echo esc_url(admin_url('admin.php?page=msa-guide')); ?>">How to Use</a></nav><?php }
function msa_support(){ ?>
<section class="msa-card msa-support"><div><span class="msa-kicker">THE VERY OPTIONAL COFFEE FUND</span><h2>Did I save you a tiny bit of sanity?</h2><p>If this little plugin made your day easier and you feel like supporting my questionable habit of turning minor inconveniences into side projects, you can buy me a coffee! It helps me keep building free WordPress tools. No pressure whatsoever. You get all the features either way. Seriously.</p></div><a class="button button-primary" href="https://buymeacoffee.com/thegeeklygal" target="_blank" rel="noopener noreferrer"><span class="dashicons dashicons-coffee" aria-hidden="true"></span> Buy me a coffee</a></section>
<?php }
function msa_home(){if(!current_user_can('manage_options'))return; msa_header('Another image? Another alt text? Not today.','A little automation for the repetitive WordPress stuff nobody warned us about. Grab a coffee and let us sort this out.'); ?>
<?php if(!get_option('msa_onboarded','0')){ ?>
<h2>Pick your brew (no pressure)</h2><p>Custom brew is already enabled by default. No setup needed! Want AI instead? Add your own API key or change your preferences in Settings.</p>
<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><input type="hidden" name="action" value="msa_setup"><?php wp_nonce_field('msa_setup'); ?>
<div class="msa-grid"><section class="msa-card"><h2>AI-Assisted Brew</h2><p>Let AI look at your images and write the alt text, titles and descriptions for you. One less thing living rent-free in your brain.</p><p>Choose a free-tier or paid provider and bring your own API key. Images are sent to your selected provider only when AI is enabled.</p><a class="button button-primary" href="<?php echo esc_url(admin_url('admin.php?page=msa-settings')); ?>">Set up AI</a></section>
<section class="msa-card"><h2>Custom brew</h2><p>Keeping it old-school? Love that. No AI, no API key, no external requests. Just your filenames and custom templates doing their thing.</p><p>The catch? Please name your files properly before uploading. A little effort now saves a whole lot of typing later:</p><code>cozy-coffee-shop-interior.jpg</code><p>becomes “Cozy coffee shop interior”. Generic names like IMG_1234 are skipped, because this mode cannot magically see your image. Sadly, I have not figured out witchcraft yet.</p><button class="button button-primary" name="mode" value="custom">I want custom mode</button></section></div></form>
<?php }else{ ?><div class="msa-grid"><section class="msa-card"><h2>What are we brewing today?</h2><p><?php echo get_option('msa_ai_enabled','0')?'AI-assisted mode':'Custom mode'; ?></p><p>Automatic generation: <?php echo get_option('msa_auto','1')?'Enabled':'Disabled'; ?></p><a class="button button-primary" href="<?php echo esc_url(admin_url('admin.php?page=msa-settings')); ?>">Manage settings</a></section><section class="msa-card"><h2>Okay, let us do the thing.</h2><p>Upload something new or give an old image a little metadata glow-up from the Media Library.</p><a class="button" href="<?php echo esc_url(admin_url('upload.php')); ?>">Open Media Library</a></section></div><?php } ?>
<section class="msa-card msa-note"><h2>So... why did I make this?</h2><p>Hi! I am a WordPress girlie who does SEO, drinks questionable amounts of coffee, and got very tired of typing alt text for every. single. image. I looked for a plugin, saw another premium subscription, and went... surely I can just make this myself? So here we are. A little side quest that turned into an actual plugin. Hopefully it saves you a few brain cells too.</p></section><?php msa_support(); ?></div><?php }
add_action('admin_post_msa_setup',function(){if(!current_user_can('manage_options'))wp_die('Not allowed');check_admin_referer('msa_setup');$mode=sanitize_key($_POST['mode']??'');if(!in_array($mode,array('ai','custom'),true))wp_die('Invalid mode');$key=sanitize_text_field(wp_unslash($_POST['key']??''));if($mode==='ai'&&!$key&&!get_option('msa_key'))wp_die('Please enter your own OpenAI API key. Use your browser back button to return to setup.');if($mode==='ai'&&$key)update_option('msa_key',$key,false);update_option('msa_ai_enabled',$mode==='ai'?'1':'0');update_option('msa_onboarded','1');update_option('msa_auto','1');wp_safe_redirect(admin_url('admin.php?page=msa-settings'));exit;});
function msa_guide(){msa_header('How to brew','For anyone who installed this first and decided to read the instructions later. Relatable.'); ?><div class="msa-card"><h2>1. Pick a mode. We can change our minds later.</h2><p>Custom mode works straight away using your filename templates. To use AI, enable it in Settings and choose a provider and save your own API key with appropriate quota and model access. You can disable AI in Settings at any time.</p><h2>2. Give those files actual names, please.</h2><p>For custom mode, name files descriptively before upload, using hyphens between words. Avoid generic camera names. For example, <code>ceramic-coffee-mug-on-desk.jpg</code>.</p><h2>3. Make your own little recipes.</h2><p>Use <code>{filename}</code>, <code>{title}</code> or <code>{site_name}</code> in Settings. Leave a template blank to skip local generation for that field. Avoid keyword stuffing.</p><h2>4. Upload stuff. Or rescue your old images.</h2><p>With automatic generation enabled, upload an image normally. Enable Image Optimization in Settings to convert eligible new JPEG and PNG uploads to WebP before thumbnail generation. Conversion is local, skips larger outputs, and keeps originals by default. For existing images, open attachment details and click Generate in the Altspresso panel without leaving the Media Library. In Media Library list view, select images and use Fill missing image metadata for local bulk generation.</p><h2>5. A quick reality check.</h2><p>Check generated descriptions for accuracy and context. Decorative images should have empty alt text; disable automatic alt generation when uploading decorative images. AI can make mistakes. Existing custom metadata is preserved where possible.</p><h2>When the brew goes sideways: privacy and troubleshooting</h2><p>AI sends supported local images up to 5 MB to your selected provider. Your key stays server-side in WordPress options (not encrypted at rest). Failed requests fall back to local templates; check attachment AI status. AI may slow uploads. No image is sent when AI is disabled.</p></div><?php msa_support(); ?></div><?php }

add_action('admin_init',function(){
 foreach (array('msa_auto','msa_ai_enabled','msa_field_alt','msa_field_title','msa_field_description') as $option) register_setting('msa',$option,array('sanitize_callback'=>function($v){return $v?'1':'0';}));
 register_setting('msa','msa_key',array('sanitize_callback'=>function($v){ if (!empty($_POST['msa_remove_key'])) return ''; $v=sanitize_text_field($v); return $v!==''?$v:get_option('msa_key',''); }));
 foreach (array('msa_template_alt','msa_template_title','msa_template_description') as $option) register_setting('msa',$option,array('sanitize_callback'=>'sanitize_text_field'));
});
function msa_settings(){ msa_header('Settings','For the fellow control freaks (affectionate). Make this work the way you want.'); if(!get_option('msa_onboarded','0')){echo '<p>Custom mode is ready to use. AI is optional; enable it and save your own API key below.</p>';} settings_errors(); ?>
<form class="msa-settings-form" method="post" action="options.php"><?php settings_fields('msa'); ?>
<section class="msa-card msa-settings-section"><div class="msa-setting-heading"><div><h2>Automation</h2><p class="msa-section-subtitle">Less clicking, please.</p></div><label class="msa-switch"><input type="hidden" name="msa_auto" value="0"><input type="checkbox" role="switch" name="msa_auto" value="1" aria-label="Automatically generate missing metadata on upload" <?php checked(get_option('msa_auto','1'),'1'); ?>><span class="msa-switch-track" aria-hidden="true"></span></label></div><p class="msa-setting-summary">Automatically generate missing metadata on upload.</p></section>
<section class="msa-card msa-settings-section"><div class="msa-setting-heading"><div><h2>AI Generation</h2><p class="msa-section-subtitle">Let AI analyze your images.</p></div><label class="msa-switch"><input type="hidden" name="msa_ai_enabled" value="0"><input type="checkbox" role="switch" id="msa-ai-toggle" name="msa_ai_enabled" value="1" aria-label="Enable AI Generation" aria-controls="msa-ai-fields" <?php checked(get_option('msa_ai_enabled','0'),'1'); ?>><span class="msa-switch-track" aria-hidden="true"></span></label></div><div id="msa-ai-fields" <?php if(!get_option('msa_ai_enabled','0')) echo 'hidden'; ?>><?php msa_provider_settings(); ?></div></section>
<?php msa_webp_settings(); ?>
<section class="msa-card msa-settings-section"><h2>Custom Metadata Templates</h2><p class="msa-section-subtitle">Your little recipes.</p><p>Available placeholders: <code>{filename}</code>, <code>{title}</code>, <code>{site_name}</code>. You can also enter custom literal text. Leave a template empty to skip local generation for that field.</p>
<table class="form-table"><tbody><?php foreach(array('alt'=>array('Alternative text','{filename}'),'title'=>array('Title','{filename}'),'description'=>array('Description','')) as $field=>$config){ ?>
<tr><th scope="row"><?php echo esc_html($config[0]); ?></th><td><input type="hidden" name="msa_field_<?php echo esc_attr($field); ?>" value="0"><label><input type="checkbox" name="msa_field_<?php echo esc_attr($field); ?>" value="1" <?php checked(get_option('msa_field_'.$field,'1'),'1'); ?>> Enable field</label><p><input class="regular-text" type="text" aria-label="<?php echo esc_attr($config[0].' template'); ?>" name="msa_template_<?php echo esc_attr($field); ?>" value="<?php echo esc_attr(get_option('msa_template_'.$field,$config[1])); ?>"></p></td></tr><?php } ?></tbody></table>
<p>Local templates do not recognize images. Review generated text for accuracy. Existing non-empty alt text and custom metadata are preserved. Clicking Generate explicitly fills empty alt text; do not use it on decorative images.</p></section>
<?php submit_button(); ?></form></div><?php }
add_filter('attachment_fields_to_edit',function($fields,$p){
 if(!wp_attachment_is_image($p->ID)||!current_user_can('edit_post',$p->ID))return $fields;
 $ai = get_option('msa_ai_enabled','0');
 $ready = msa_ai_ready();
 $mode = $ready ? 'AI-Assisted Brew ('.msa_providers()[msa_provider()][0].')' : 'Custom Brew (Templates)';
 $tip = $ready ? 'Review generated metadata.' : 'Use descriptive filenames.';
 $settings = current_user_can('manage_options') ? ' <a href="'.esc_url(admin_url('admin.php?page=msa-settings')).'">'.($ready ? 'AI settings' : 'Want AI? Set it up here.').'</a>' : ($ready ? '' : ' Ask your site admin to enable AI.');
 $html='<div class="msa-inline-box"><div class="msa-inline-row"><div class="msa-inline-heading"><strong class="msa-inline-head">Altspresso</strong><span class="msa-inline-tagline">Shall we brew some metadata?</span></div><button type="button" class="button msa-inline-generate" data-id="'.esc_attr($p->ID).'"><svg class="msa-inline-coffee" aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8h14v6a5 5 0 0 1-5 5H8a5 5 0 0 1-5-5zM17 9h2a3 3 0 0 1 0 6h-2M2 21h18M8 2v3m5-3v3"/></svg> Generate</button></div><p class="msa-inline-tip"><strong>'.esc_html($mode).'</strong> '.esc_html($tip).$settings.'</p><p class="msa-inline-status" role="status" aria-live="polite"></p></div>';
 $file = get_attached_file($p->ID);
 if ($file && is_file($file)) {
  $base = pathinfo($file, PATHINFO_FILENAME);
  $ext = pathinfo($file, PATHINFO_EXTENSION);
  $rename = '<details class="msa-inline-rename"><summary>Rename File</summary><div class="msa-rename-row"><label class="screen-reader-text" for="msa-filename-'.esc_attr($p->ID).'">New filename without extension</label><input id="msa-filename-'.esc_attr($p->ID).'" class="msa-rename-name" type="text" maxlength="150" value="'.esc_attr($base).'"><span class="msa-rename-extension">.'.esc_html($ext).'</span><button type="button" class="button msa-rename-save" data-id="'.esc_attr($p->ID).'">Save</button></div><p class="msa-rename-note">Old URLs stay available; extra storage is used.</p><p class="msa-rename-status" role="status" aria-live="polite"></p></details>';
  $html = substr($html,0,-6).$rename.'</div>';
 }
 $fields['msa_ai']=array('label'=>'','input'=>'html','html'=>$html);
 return $fields;
},10,2);
function msa_ai_data($id) {
 if (!get_option('msa_ai_enabled','0')) return array();
 $file=get_attached_file($id);$mime=get_post_mime_type($id);
 if(!$file||!is_file($file)||!is_readable($file)||filesize($file)>5*1024*1024||!in_array($mime,array('image/jpeg','image/png','image/webp','image/gif'),true))return new WP_Error('msa_file','AI needs a supported local image up to 5 MB.');
 $bytes=file_get_contents($file);
 if($bytes===false)return new WP_Error('msa_file','Could not read image.');
 return msa_provider_request($bytes,$mime);
}
add_action('admin_post_msa_generate',function(){
 $id=absint($_GET['id']??0); check_admin_referer('msa_generate_'.$id);
 if(!current_user_can('edit_post',$id)||!wp_attachment_is_image($id))wp_die('Not allowed');
 $data=msa_ai_data($id);
 if(is_wp_error($data)){update_post_meta($id,'_msa_ai_status',$data->get_error_message());$data=array();}else{delete_post_meta($id,'_msa_ai_status');}
 msa_fill($id,$data,false,true); wp_safe_redirect(get_edit_post_link($id,'raw'));exit;
});
add_filter('attachment_fields_to_edit',function($fields,$p){
 $status=get_post_meta($p->ID,'_msa_ai_status',true);
 if ($status && current_user_can('edit_post',$p->ID)) $fields['msa_status']=array('label'=>'AI status','input'=>'html','html'=>esc_html($status.' Local templates were used as a fallback where possible.'));
 return $fields;
},20,2);
add_filter('bulk_actions-upload',function($a){$a['msa_fill']='Fill missing image metadata';return $a;});
add_filter('handle_bulk_actions-upload',function($url,$action,$ids){if($action==='msa_fill'){foreach($ids as $id)if(current_user_can('edit_post',$id))msa_fill($id);}return $url;},10,3);

add_action('admin_notices',function(){if(current_user_can('manage_options')&&!get_option('msa_onboarded','0')&&($_GET['page']??'')!=='msa'){echo '<div class="notice notice-info"><p>Altspresso - Media SEO Assistant is ready to brew! <a href="'.esc_url(admin_url('admin.php?page=msa')).'">Customize your brew</a> anytime. Custom mode is already ready to use.</p></div>';}});

require_once __DIR__ . '/includes/providers.php';
require_once __DIR__ . '/includes/webp.php';
require_once __DIR__ . '/includes/rename.php';

require_once __DIR__ . '/includes/inline.php';

require_once __DIR__ . '/includes/bulk.php';
require_once __DIR__ . '/includes/optimize.php';
