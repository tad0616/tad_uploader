    <{if $folder_list or $files_list}>
        <div class="row">
        <{if $folder_list|default:false}>
            <ul id="dir_sort" style="display:inline;">
                <{foreach from=$folder_list item=folder}>
                    <li id="tr_<{$folder.cat_sn}>" style="display:inline; margin:2px; width:<{$icon_width|default:''}>; height:130px; float:left;">
                        <a href="index.php?of_cat_sn=<{$folder.cat_sn}>" aria-hidden="true" tabindex="-1" style="display:block;height:64px;overflow:hidden;margin:0px auto;text-align:center;">
                            <{if $folder.lock|default:false}>
                                <img src="images/folder_lock.png" alt="">
                            <{elseif $folder.file_num > 0}>
                                <img src="images/folder_full.png" alt="">
                            <{else}>
                                <img src="images/folder_empty.png" alt="">
                            <{/if}>
                        </a>
                        <div style="overflow: hidden; width:100%; height:50px; text-align:center;">
                            <a href="index.php?of_cat_sn=<{$folder.cat_sn}>" style="font-size: 75%;text-align:left;">
                            <{$folder.cat_title|escape}></a>(<{$folder.file_num}>)
                        </div>
                    </li>
                <{/foreach}>
            </ul>
        <{/if}>

        <{if $files_list|default:false}>
            <ul id="sort" style="display:inline;">
                <{foreach from=$files_list item=file}>
                    <li id="tr_<{$file.cfsn}>" style="display:inline;margin:2px;width:<{$icon_width|default:''}>;height:130px;float:left;">
                    <a href="index.php?op=dlfile&cfsn=<{$file.cfsn}>&cat_sn=<{$file.cat_sn}>&fn=<{$file.fn|default:''}>" style="display:block;height:64px;overflow:hidden;margin:0px auto;text-align:center;">
                    <img src="<{$file.pic}>" alt="<{$file.cf_desc|strip_tags}>" title="<{$file.cf_desc|strip_tags}>" class="rounded" style="<{$file.thumb_style}>;">
                    </a>

                    <div style="overflow: hidden;width:100%;height:50px;text-align:center;">
                        <{if $up_power and $xoops_isuser|default:false and ($tad_upload_adm|default:false || $file.uid == $xoops_userid)}>
                        <input type="checkbox" name="select_files[<{$file.cfsn}>]" value="<{$file.cf_name|escape}>" class="form-check-input u<{$file.cat_sn}> selected_file" aria-label="<{$smarty.const._MD_TADUP_SELECT_FILE}> <{$file.cf_name|escape}>" onChange="chk_selected_files();">
                        <{/if}>

                        <a href="index.php?op=dlfile&cfsn=<{$file.cfsn}>&cat_sn=<{$file.cat_sn}>&fn=<{$file.fn|default:''}>" style="display:inline-block;width:auto;line-height:110%;font-size: 75%;text-align:left;margin:0px auto;">

                        <{if $only_show_desc=="1"}>
                            <{$file.cf_desc}>
                        <{else}>
                            <{$file.cf_name|escape}>
                        <{/if}>
                        </a>
                        <{if $up_power and $xoops_isuser|default:false and ($tad_upload_adm|default:false || $file.uid == $xoops_userid)}>
                        <div>
                            <button type="button" onclick="delete_file_func(<{$file.cfsn}>);" class="btn btn-sm btn-danger"><i class="fa fa-trash" aria-hidden="true"></i> <{$smarty.const._TAD_DEL}></button>
                            <a href="uploads.php?cfsn=<{$file.cfsn}>" class="btn btn-sm btn-warning"><i class="fa fa-pencil" aria-hidden="true"></i> <{$smarty.const._TAD_EDIT}></a>
                        </div>
                        <{/if}>
                    </div>
                    </li>
                <{/foreach}>
            </ul>
        <{/if}>

        </div>
    <{/if}>
