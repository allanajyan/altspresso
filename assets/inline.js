(function($){
'use strict';
if (!window.msaInline) return;
function position(){
    $('.msa-inline-box').each(function(){
        var box=$(this), details=box.closest('.attachment-details,.attachment-info');
        if (!details.length) return;
        var first=details.find('.setting[data-setting="alt"],.setting[data-setting="title"]').first();
        if(first.length && box.parent()[0]!==first.parent()[0]) {
            box.insertBefore(first);
            var row=details.find('tr.compat-field-msa_ai');
            if(row.length) row.hide();
        }
    });
}
var scheduled=false;
function schedule(){if(scheduled)return;scheduled=true;window.requestAnimationFrame(function(){scheduled=false;position();});}
$(function(){
    position();
    if(window.MutationObserver) new MutationObserver(schedule).observe(document.body,{childList:true,subtree:true});
});
$(document).on('click','.msa-inline-generate',function(e){
    e.preventDefault();
    var btn=$(this), box=btn.closest('.msa-inline-box'), id=Number(btn.attr('data-id')), status=box.find('.msa-inline-status');
    if(!id || btn.prop('disabled'))return;
    var scope=box.closest('.attachment-details,.attachment-info');
    if(!scope.length)scope=box.closest('form');
    var model=window.wp&&wp.media&&wp.media.attachment?wp.media.attachment(id):null;
    var fields={alt:scope.find('[data-setting="alt"] textarea,[data-setting="alt"] input,#attachment_alt').first(),title:scope.find('[data-setting="title"] input,[data-setting="title"] textarea,#title').first(),description:scope.find('[data-setting="description"] textarea,#attachment_content').first()};
    var initial={};Object.keys(fields).forEach(function(k){initial[k]=fields[k].val();});
    btn.prop('disabled',true);status.removeClass('msa-error').text('Brewing…');
    $.post(msaInline.url,{action:'msa_inline_generate',nonce:msaInline.nonce,id:id}).done(function(r){
        if(!r||!r.success){status.addClass('msa-error').text(r&&r.data&&r.data.message?r.data.message:'Could not generate metadata.');return;}
        var data=r.data, updates={};
        Object.keys(fields).forEach(function(k){
            if(fields[k].length && fields[k].val()!==initial[k])return;
            updates[k]=data[k];
            fields[k].val(data[k]);
        });
        if(model)model.set(updates);
        status.toggleClass('msa-error',!!data.warning).text(data.message);
        // A model refresh may re-render the attachment details.
        setTimeout(function(){
            $('.msa-inline-generate[data-id="'+id+'"]').closest('.msa-inline-box').find('.msa-inline-status').toggleClass('msa-error',!!data.warning).text(data.message);
        },100);
    }).fail(function(xhr){
        var r=xhr.responseJSON;status.addClass('msa-error').text(r&&r.data&&r.data.message?r.data.message:'Well, that did not go to plan. Try again.');
    }).always(function(){btn.prop('disabled',false);$('.msa-inline-generate[data-id="'+id+'"]').prop('disabled',false);});
});
$(document).on('click','.msa-rename-save',function(e){
    e.preventDefault();
    var btn=$(this), box=btn.closest('.msa-inline-box'), id=Number(btn.attr('data-id')), input=box.find('.msa-rename-name'), status=box.find('.msa-rename-status');
    if(!id||btn.prop('disabled'))return;
    var name=input.val().trim();
    if(!name){status.addClass('msa-error').text('Enter a filename.');return;}
    if(!window.confirm('Rename this image? Old files will remain on disk.'))return;
    var controls=box.find('.msa-rename-save,.msa-inline-generate,.msa-rename-name');
    controls.prop('disabled',true);status.removeClass('msa-error').text('Renaming…');
    $.post(msaInline.url,{action:'msa_inline_rename',nonce:msaInline.nonce,id:id,filename:name}).done(function(r){
        if(!r||!r.success){status.addClass('msa-error').text(r&&r.data&&r.data.message?r.data.message:'Could not rename.');return;}
        var data=r.data;
        input.val(data.base);
        var model=window.wp&&wp.media&&wp.media.attachment?wp.media.attachment(id):null;
        if(model&&data.attachment)model.set(data.attachment);
        status.text(data.message);
        setTimeout(function(){
            var current=$('.msa-rename-save[data-id="'+id+'"]').closest('.msa-inline-box');
            current.find('.msa-rename-name').val(data.base);
            current.find('.msa-inline-rename').prop('open',true);
            current.find('.msa-rename-status').removeClass('msa-error').text(data.message);
        },100);
    }).fail(function(xhr){
        var r=xhr.responseJSON;status.addClass('msa-error').text(r&&r.data&&r.data.message?r.data.message:'Could not rename. Try again.');
    }).always(function(){controls.prop('disabled',false);});
});
})(jQuery);
