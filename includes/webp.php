<?php
/**
 * Optional local WebP conversion for new uploads.
 */
if (!defined('ABSPATH')) exit;

add_action('admin_init', function(){
    foreach(array('msa_webp_enabled','msa_webp_jpeg','msa_webp_png','msa_webp_keep_original') as $option){
        register_setting('msa',$option,array('sanitize_callback'=>static function($value){return $value?'1':'0';}));
    }
    register_setting('msa','msa_webp_quality',array('sanitize_callback'=>static function($value){return max(50,min(100,absint($value)));}));
});

function msa_webp_supported(){
    return wp_image_editor_supports(array('mime_type'=>'image/webp','methods'=>array('save')));
}

function msa_webp_settings(){ ?>
<section class="msa-card msa-settings-section">
 <div class="msa-setting-heading"><div><h2>Image Optimization</h2><p class="msa-section-subtitle">Lighter images. Faster websites.</p></div>
 <label class="msa-switch"><input type="hidden" name="msa_webp_enabled" value="0"><input type="checkbox" role="switch" id="msa-webp-toggle" name="msa_webp_enabled" value="1" aria-label="Enable WebP conversion" aria-controls="msa-webp-fields" <?php checked(get_option('msa_webp_enabled','0'),'1'); ?>><span class="msa-switch-track" aria-hidden="true"></span></label></div>
 <p class="<?php echo msa_webp_supported()?'msa-test-success':'msa-test-error'; ?>"><?php echo msa_webp_supported()?'WebP encoding is supported on this server.':'WebP encoding is unavailable on this server. Uploads will remain unchanged.'; ?></p>
 <div id="msa-webp-fields" <?php if(!get_option('msa_webp_enabled','0')) echo 'hidden'; ?>>
 <p>Convert eligible new uploads locally before WordPress creates thumbnails. No AI or API key needed.</p>
 <?php foreach(array('msa_webp_jpeg'=>'JPEG / JPG','msa_webp_png'=>'PNG') as $option=>$label){ ?>
 <p><input type="hidden" name="<?php echo esc_attr($option); ?>" value="0"><label><input type="checkbox" name="<?php echo esc_attr($option); ?>" value="1" <?php checked(get_option($option,'1'),'1'); ?>> <?php echo esc_html($label); ?></label></p>
 <?php } ?>
 <label for="msa-webp-quality" class="msa-field-label">Image Quality: <output id="msa-webp-quality-value" for="msa-webp-quality"><?php echo esc_html(get_option('msa_webp_quality',85)); ?></output>%</label>
 <input id="msa-webp-quality" type="range" min="50" max="100" step="1" name="msa_webp_quality" value="<?php echo esc_attr(get_option('msa_webp_quality',85)); ?>">
 <p><input type="hidden" name="msa_webp_keep_original" value="0"><label><input type="checkbox" name="msa_webp_keep_original" value="1" <?php checked(get_option('msa_webp_keep_original','1'),'1'); ?>> Keep Original Images</label></p>
 <p class="msa-ai-help">Originals kept as backups consume extra disk space and are not automatically deleted with the attachment. If disabled, the new source upload is removed only after a smaller WebP is verified. Back up important images. Animation and unsupported formats are skipped. Conversion can discard embedded metadata or alter color profiles. Existing images are not changed.</p>
 </div>
</section>
<?php }

// APNG has an acTL chunk before the first IDAT chunk. Fail closed if the header
// cannot be parsed, to avoid flattening an animated or malformed PNG.
function msa_webp_static_png($file){
    $handle=fopen($file,'rb');
    if(!$handle)return false;
    try {
        if(fread($handle,8)!=="\x89PNG\r\n\x1a\n")return false;
        $size=filesize($file);
        for($i=0;$i<4096;$i++){
            $header=fread($handle,8);
            if(strlen($header)!==8)return false;
            $length=unpack('N',substr($header,0,4))[1];
            $type=substr($header,4,4);
            if($type==='acTL')return false;
            if($type==='IDAT')return true;
            if($type==='IEND'||$length>$size-ftell($handle)-4||fseek($handle,$length+4,SEEK_CUR)!==0)return false;
        }
        return false;
    } finally {fclose($handle);}
}

// A request-local record is attached to the new Media Library item if WordPress
// creates one. Never modify existing attachment paths or existing URLs.
function msa_webp_record($file,$record=null){
    static $records=array();
    $key=wp_normalize_path($file);
    if($record!==null){$records[$key]=$record;return;}
    if(!isset($records[$key]))return null;
    $result=$records[$key];unset($records[$key]);return $result;
}
add_action('add_attachment',function($id){
    $file=get_attached_file($id,true);
    if(!$file)return;
    $record=msa_webp_record($file);
    if(is_array($record))update_post_meta($id,'_msa_webp_conversion',$record);
});

add_filter('wp_handle_upload',function($upload,$context){
    if(!get_option('msa_webp_enabled','0')||!is_array($upload)||!empty($upload['error'])||empty($upload['file'])||empty($upload['url']))return $upload;
    $type=$upload['type']??'';
    if(!in_array($type,array('image/jpeg','image/png'),true))return $upload;
    if(!get_option($type==='image/jpeg'?'msa_webp_jpeg':'msa_webp_png','1'))return $upload;
    $file=$upload['file'];
    $root=realpath(wp_get_upload_dir()['basedir']);$real=realpath($file);
    if(!$root||!$real||is_link($file)||!is_file($real)||!is_readable($real)||strpos(wp_normalize_path($real),trailingslashit(wp_normalize_path($root)))!==0)return $upload;
    $original_size=filesize($real);
    $skip=static function($message)use($upload,$file,$original_size){
        msa_webp_record($file,array('status'=>$message,'original_bytes'=>(int)$original_size,'webp_bytes'=>0,'original_retained'=>true));return $upload;
    };
    if(!$original_size||$original_size>25*1024*1024)return $skip('Skipped: upload exceeds the 25 MB conversion limit.');
    if(wp_get_image_mime($real)!==$type)return $skip('Skipped: image format could not be verified.');
    if(!in_array('image/webp',get_allowed_mime_types(),true)||!msa_webp_supported())return $skip('Skipped: WebP is not supported or allowed.');
    if($type==='image/png'&&!msa_webp_static_png($real))return $skip('Skipped: animated or unreadable PNG.');
    $dimensions=wp_getimagesize($real);
    if(!$dimensions||empty($dimensions[0])||empty($dimensions[1])||$dimensions[0]*$dimensions[1]>24000000)return $skip('Skipped: image exceeds the 24 megapixel conversion limit.');
    $url_path=wp_parse_url($upload['url'],PHP_URL_PATH);
    if(!is_string($url_path)||rawurldecode(wp_basename($url_path))!==wp_basename($file))return $skip('Skipped: nonstandard upload URL.');
    $dest=null;
    try {
        $editor=wp_get_image_editor($real);
        if(is_wp_error($editor))return $skip('Skipped: image editor could not open the upload.');
        if($type==='image/jpeg'){
            $rotation=$editor->maybe_exif_rotate();
            if(is_wp_error($rotation))return $skip('Skipped: image orientation could not be preserved.');
        }
        $expected=$editor->get_size();
        $quality=max(50,min(100,(int)get_option('msa_webp_quality',85)));
        if(is_wp_error($editor->set_quality($quality)))return $skip('Skipped: image quality setting failed.');
        $dir=dirname($real);
        $name=wp_unique_filename($dir,pathinfo($real,PATHINFO_FILENAME).'.webp');
        $dest=trailingslashit($dir).$name;
        // Reserve a new filename without overwriting any existing media.
        $reservation=fopen($dest,'x');
        if(!$reservation){$dest=null;return $skip('Skipped: output filename unavailable.');}
        fclose($reservation);
        $saved=$editor->save($dest,'image/webp');
        clearstatcache(true,$dest);
        $output=is_file($dest)?wp_getimagesize($dest):false;
        $bytes=is_file($dest)?filesize($dest):0;
        if(is_wp_error($saved)||!$output||wp_get_image_mime($dest)!=='image/webp'||$output[0]!==$expected['width']||$output[1]!==$expected['height']||!$bytes){
            wp_delete_file($dest);$dest=null;return $skip('Skipped: WebP output could not be verified.');
        }
        if($bytes>=$original_size){wp_delete_file($dest);$dest=null;return $skip('Skipped: WebP was not smaller than the original.');}
        $url=substr($upload['url'],0,strrpos($upload['url'],'/')+1).rawurlencode($name);
        $keep=(bool)get_option('msa_webp_keep_original','1');
        if(!$keep){wp_delete_file($real);$keep=is_file($real);}
        $result=array('file'=>$dest,'url'=>$url,'type'=>'image/webp');
        msa_webp_record($dest,array('status'=>'Converted to WebP','original_bytes'=>(int)$original_size,'webp_bytes'=>(int)$bytes,'original_retained'=>$keep));
        return array_merge($upload,$result);
    } catch(Throwable $e){
        if($dest&&is_file($dest)&&is_file($real))wp_delete_file($dest);
        return $skip('Skipped: conversion failed.');
    }
},20,2);

add_filter('attachment_fields_to_edit',function($fields,$post){
    if(!current_user_can('edit_post',$post->ID))return $fields;
    $record=get_post_meta($post->ID,'_msa_webp_conversion',true);
    if(!is_array($record)||empty($record['status']))return $fields;
    $message=$record['status'];
    if(!empty($record['webp_bytes'])){
        $message.=': '.size_format($record['original_bytes'],1).' to '.size_format($record['webp_bytes'],1).'.';
        $message.=$record['original_retained']?' Original retained; additional disk space is used.':' Original removed.';
    }
    $fields['msa_webp_status']=array('label'=>'Image Optimization','input'=>'html','html'=>esc_html($message));
    return $fields;
},30,2);
