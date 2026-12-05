(function($){
'use strict';
if(!window.msaBulk)return;
$(function(){
 var busy=false,stop=false,all=$('#msa-bulk-all'),start=$('#msa-bulk-start'),cancel=$('#msa-bulk-stop'),mode=$('#msa-bulk-mode'),progress=$('#msa-bulk-progress'),rename=$('#msa-bulk-rename');
 function selected(){return $('.msa-bulk-select:checked');}
 function refresh(){var count=selected().length,total=$('.msa-bulk-select').length;$('#msa-bulk-count').text(count+' selected');start.prop('disabled',busy||!count);rename.prop('disabled',busy||!count);all.prop('checked',total>0&&count===total).prop('indeterminate',count>0&&count<total);}
 all.on('change',function(){$('.msa-bulk-select').prop('checked',this.checked);refresh();});
 $(document).on('change','.msa-bulk-select',refresh);
 cancel.on('click',function(){stop=true;cancel.prop('disabled',true);});
 start.add(rename).on('click',function(){
  if(busy)return;
  var renaming=this.id==='msa-bulk-rename',rows=selected().closest('tr').toArray(),chosen=mode.val(),done=0,updated=0,skipped=0,failed=0;
  if(renaming) rows=rows.filter(function(r){var n=$(r).find('.msa-bulk-name');return n.length&&!n.prop('disabled')&&n.val().trim()!==n.attr('data-original');});
  if(!rows.length){progress.text(renaming?'Edit a filename and select its image first.':'Select images first.');return;}
  if(!window.confirm(renaming?'Rename '+rows.length+' images? Old files will remain on disk.':'Generate metadata for '+rows.length+' selected images?'+(chosen==='ai'?' AI requests may incur charges.':'')))return;
  busy=true;stop=false;var editable=$('.msa-bulk-name:enabled');editable.prop('disabled',true);all.add('.msa-bulk-select').add(mode).prop('disabled',true);cancel.prop('hidden',false).prop('disabled',false);refresh();
  function report(){progress.text(done+' / '+rows.length+' processed · '+updated+' updated · '+skipped+' unchanged · '+failed+' failed');}
  function finish(){busy=false;editable.prop('disabled',false);all.add('.msa-bulk-select').add(mode).prop('disabled',false);cancel.prop('hidden',true);refresh();report();if(stop)progress.append(document.createTextNode(' · Stopped'));}
  function next(){
   if(stop||done>=rows.length){finish();return;}
   var row=$(rows[done]),status=row.find('.msa-bulk-status');
   status.text(renaming?'Renaming…':'Brewing…').removeClass('msa-bulk-error');
   $.ajax({url:msaBulk.url,method:'POST',data:{action:renaming?'msa_bulk_rename':'msa_bulk_generate',nonce:msaBulk.nonce,id:row.attr('data-id'),mode:chosen,filename:row.find('.msa-bulk-name').val()},timeout:60000}).done(function(r){
    if(!r||!r.success){failed++;status.addClass('msa-bulk-error').text(r&&r.data&&r.data.message?r.data.message:'Failed');return;}
    var d=r.data;if(renaming){row.find('.msa-bulk-name').val(d.base).attr('data-original',d.base);}else{row.find('.msa-bulk-alt').text(d.alt);row.find('.msa-bulk-title').text(d.title);row.find('.msa-bulk-description').text(d.description);}status.text(d.message);if(d.changed)updated++;else skipped++;
   }).fail(function(xhr){failed++;var r=xhr.responseJSON;status.addClass('msa-bulk-error').text(r&&r.data&&r.data.message?r.data.message:'Request failed; review before retrying.');}).always(function(){done++;report();next();});
  }
  report();next();
 });
 refresh();
});
})(jQuery);
