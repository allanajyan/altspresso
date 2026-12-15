(function($){
'use strict';
if(!window.msaOptimize)return;
$(function(){
 var busy=false,stop=false,all=$('#msa-opt-all'),start=$('#msa-opt-start'),cancel=$('#msa-opt-stop'),quality=$('#msa-opt-quality'),progress=$('#msa-opt-progress');
 function eligible(){return $('.msa-opt-select:enabled');}
 function selected(){return eligible().filter(':checked');}
 function refresh(){var count=selected().length,total=eligible().length;$('#msa-opt-count').text(count+' selected');start.prop('disabled',busy||!count||start.attr('data-supported')!=='1');all.prop('checked',total>0&&count===total).prop('indeterminate',count>0&&count<total);}
 quality.on('input change',function(){$('#msa-opt-quality-value').text(this.value);});
 all.on('change',function(){eligible().prop('checked',this.checked);refresh();});
 $(document).on('change','.msa-opt-select',refresh);
 cancel.on('click',function(){stop=true;cancel.prop('disabled',true);progress.append(document.createTextNode(' · Stopping after current image'));});
 function run(rows,mode){
  if(busy||!rows.length)return;
  if(!window.confirm(mode==='restore'?'Restore the original attachment? Both file sets will remain available.':'Optimize '+rows.length+' selected images? Original files and thumbnails will be retained.'))return;
  var done=0,success=0,failed=0,saved=0,q=quality.val();
  busy=true;stop=false;var controls=$('.msa-opt-select:enabled,.msa-opt-restore:enabled,#msa-opt-all,#msa-opt-quality,.msa-bulk-filters :input:enabled');controls.prop('disabled',true);start.prop('disabled',true);cancel.prop('hidden',false).prop('disabled',false);
  function report(){progress.text(done+' / '+rows.length+' processed · '+success+' successful · '+failed+' skipped or failed · '+(saved/1024/1024).toFixed(2)+' MB primary file size reduction (not disk savings)');}
  function finish(){busy=false;controls.prop('disabled',false);$('.msa-opt-select[data-complete="1"]').prop('disabled',true).prop('checked',false);$('.msa-opt-select[data-complete="0"]').prop('disabled',start.attr('data-supported')!=='1');$('.msa-opt-restore[data-restore="0"]').prop('disabled',true);$('.msa-opt-restore[data-restore="1"]').prop('disabled',false);cancel.prop('hidden',true);refresh();report();if(stop)progress.append(document.createTextNode(' · Stopped'));}
  function next(){
   if(stop||done>=rows.length){finish();return;}
   var row=$(rows[done]),status=row.find('.msa-opt-status');status.text(mode==='restore'?'Restoring...':'Optimizing...').removeClass('msa-bulk-error');
   $.ajax({url:msaOptimize.url,method:'POST',data:{action:'msa_optimize',nonce:msaOptimize.nonce,id:row.attr('data-id'),mode:mode,quality:q},timeout:120000}).done(function(r){
     if(!r||!r.success){failed++;status.text(r&&r.data&&r.data.message?r.data.message:'Request failed.').addClass('msa-bulk-error');return;}
     var d=r.data;success++;saved+=Number(d.bytes_saved||0);status.text(d.message);row.find('.msa-opt-name').text(d.name);row.find('.msa-opt-size').text(d.size);row.find('.msa-opt-format').text(d.format);row.find('.msa-opt-select').attr('data-complete',d.restore?'1':'0').prop('checked',false);row.find('.msa-opt-restore').attr('data-restore',d.restore?'1':'0');
   }).fail(function(xhr){failed++;var r=xhr.responseJSON;status.text(r&&r.data&&r.data.message?r.data.message:'Request interrupted. Reload and check attachment before retrying.').addClass('msa-bulk-error');if(!xhr.status)stop=true;}).always(function(){done++;report();next();});
  }
  report();next();
 }
 start.on('click',function(){run(selected().closest('tr').toArray(),'convert');});
 $(document).on('click','.msa-opt-restore',function(){run([$(this).closest('tr')[0]],'restore');});
 $(window).on('beforeunload',function(e){if(busy){e.preventDefault();e.returnValue='';return '';}});
 refresh();
});
})(jQuery);
