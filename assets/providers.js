(function($){'use strict';$(function(){
 var p=$('#msa-provider'),b=$('#msa-test-ai'),s=$('#msa-test-result'),toggle=$('#msa-ai-toggle'),fields=$('#msa-ai-fields'),dirty=false;
 function show(text,state){s.removeClass('msa-test-success msa-test-error').addClass(state?'msa-test-'+state:'').text(text);}
 function sync(){fields.prop('hidden',!toggle.prop('checked'));$('.msa-provider-fields').each(function(){this.hidden=$(this).attr('data-provider')!==p.val();});}
 function changed(){dirty=true;show('Save changes before testing.','');}
 toggle.on('change',function(){sync();changed();});p.on('change',function(){sync();changed();});
 fields.on('input change','input:not([type=hidden]),textarea,select',changed);
 $('.msa-key-trash').on('click',function(){var row=$(this).closest('.msa-provider-fields');if(!window.confirm('Remove this saved API key when you save changes?'))return;row.find('.msa-remove-key').val('1');row.find('input[type=password]').val('').attr('placeholder','Enter API key');row.find('.msa-key-feedback').text('Key marked for removal.');$(this).prop('disabled',true);changed();});
 $('.msa-provider-fields input[type=password]').on('input',function(){if(this.value){var row=$(this).closest('.msa-provider-fields');row.find('.msa-remove-key').val('0');row.find('.msa-key-feedback').text('New key will be saved.');}});
 b.on('click',function(){if(dirty){show('Save changes before testing.','');return;}b.prop('disabled',true);show('Testing connection...','');$.post(msaProviders.url,{action:'msa_test_ai',nonce:msaProviders.nonce}).done(function(r){if(!dirty)show(r&&r.data&&r.data.message?r.data.message:'Unexpected response.',r&&r.success?'success':'error');}).fail(function(x){var r=x.responseJSON;if(!dirty)show(r&&r.data&&r.data.message?r.data.message:'Connection test failed.','error');}).always(function(){b.prop('disabled',false);});});
 sync();
});})(jQuery);

(function($){$(function(){var toggle=$('#msa-webp-toggle'),fields=$('#msa-webp-fields'),quality=$('#msa-webp-quality');function sync(){fields.prop('hidden',!toggle.prop('checked'));$('#msa-webp-quality-value').text(quality.val());}toggle.on('change',sync);quality.on('input change',sync);sync();});})(jQuery);
