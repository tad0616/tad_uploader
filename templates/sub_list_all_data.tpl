    <{if $folder_list or $files_list}>
        <table class="footable" id="filetbl">
            <caption class="visually-hidden"><{$smarty.const._MD_TADUP_FILE_LIST}></caption>
            <thead>
                <tr class="success">
                    <th id="h1" scope="col" data-class="expand" colspan=2>
                        <label class="sr-only visually-hidden" for="clickAll"><{$smarty.const._MD_TADUP_SELECT_ALL}></label>
                        <div class="checkbox-inline">
                            <input type="checkbox" id="clickAll" onChange="chk_selected_files();"> <{$smarty.const._MD_TADUP_FILE_NAME}>
                        </div>
                    </th>
                    <th id="h2" scope="col" data-hide="phone" style="text-align:center;" nowrap>
                        <{$smarty.const._MD_TADUP_FILE_DATE}>
                    </th>
                    <th id="h3" scope="col" data-hide="phone" style="text-align:center;" nowrap>
                        <{$smarty.const._MD_TADUP_FILE_SIZE}>
                    </th>
                    <th id="h4" scope="col" data-hide="phone" style="text-align:center;" nowrap>
                        <{$smarty.const._MD_TADUP_FILE_COUNTER}>
                    </th>

                    <{if $only_show_desc!="1"}>
                        <th id="h5" scope="col" data-hide="phone"><{$smarty.const._MD_TADUP_FILE_DESC}></th>
                    <{/if}>

                    <{if $up_power and $xoops_isuser|default:false}>
                        <th id="h6" scope="col" data-hide="phone" style="text-align:center;">
                            <{$smarty.const._TAD_FUNCTION}>
                        </th>
                    <{/if}>
                </tr>
            </thead>


        <{if $folder_list|default:false}>
            <tbody id="dir_sort">
                <{foreach from=$folder_list item=folder}>
                    <tr id="tr_<{$folder.cat_sn}>">
                        <td headers="h1" colspan=3>
                            <{if $folder.lock|default:false}>
                                <img src="images/folder_lock.png" alt="" width="24" height="24">
                            <{elseif $folder.file_num > 0}>
                                <img src="images/folder_full.png" alt="" width="24" height="24">
                            <{else}>
                                <img src="images/folder_empty.png" alt="" width="24" height="24">
                            <{/if}>
                            <a href="index.php?of_cat_sn=<{$folder.cat_sn}>"><{$folder.cat_title|escape}></a>
                        </td>
                        <td headers="h3" style="text-align:center;"><{$folder.file_num}><{$smarty.const._MD_TADUP_FILE}></td>
                        <td headers="h4" style="text-align:center;"><{$folder.cat_count}></td>
                        <{if $only_show_desc!="1"}>
                        <td headers="h5"><{$folder.cat_desc}></td>
                        <{/if}>
                        <{if $up_power and $xoops_isuser|default:false}>
                        <td headers="h6" style="text-align:center;" nowrap>
                            <{if $folder.file_num==0}>
                            <button type="button" onclick="delete_tad_uploader_func(<{$folder.cat_sn}>);" class="btn btn-sm btn-xs btn-danger"><i class="fa fa-trash" aria-hidden="true"></i> <{$smarty.const._TAD_DEL}></button>
                            <{/if}>
                        </td>
                        <{/if}>
                    </tr>
                <{/foreach}>
            </tbody>
        <{/if}>

        <{if $files_list|default:false}>
            <tbody id="sort">
                <{foreach from=$files_list item=file}>
                    <tr id="tr_<{$file.cfsn}>">
                        <td headers="h1" colspan=2>
                            <{if $smarty.session.tad_upload_adm || $file.uid == $xoops_userid}>
                            <input type="checkbox" name="select_files[<{$file.cfsn}>]" value="<{$file.cf_name|escape}>" class="u<{$file.cat_sn}> selected_file" aria-label="<{$smarty.const._MD_TADUP_SELECT_FILE}> <{$file.cf_name|escape}>" onChange="chk_selected_files();">
                            <{/if}>
                            <{if $file.pic|default:false}>
                                <div style="width:24px;height:24px;background-image: url(<{$file.pic}>);float:left;background-size:cover;-webkit-border-radius: 3px;-moz-border-radius: 3px;border-radius: 3px;margin-right:2px;"></div>
                            <{/if}>
                            <a href="index.php?op=dlfile&cfsn=<{$file.cfsn}>&cat_sn=<{$file.cat_sn}>&fn=<{$file.cf_name|escape}>">
                            <{if $only_show_desc=="1"}>
                                <{$file.cf_desc}>
                            <{else}>
                                <{$file.cf_name|escape}>
                            <{/if}>
                            </a>
                        </td>
                        <td headers="h2" style="text-align:center;"><{$file.up_date}></td>
                        <td headers="h3" style="text-align:center;"><{$file.size}></td>
                        <td headers="h4" style="text-align:center;"><{$file.cf_count}></td>

                        <{if $only_show_desc!="1"}>
                            <td headers="h5">
                            <{if $file.cf_desc!=($file.cf_name|escape)}>
                                <{$file.cf_desc}>
                            <{/if}></td>
                        <{/if}>

                        <td headers="h6" style="text-align:center;" nowrap>
                            <{if $smarty.session.tad_upload_adm || $file.uid == $xoops_userid}>
                                <button type="button" onclick="delete_file_func(<{$file.cfsn}>);" class="btn btn-sm btn-xs btn-danger"><i class="fa fa-trash" aria-hidden="true"></i> <{$smarty.const._TAD_DEL}></button>
                                <a href="uploads.php?cfsn=<{$file.cfsn}>" class="btn btn-sm btn-xs btn-warning"><i class="fa fa-pencil" aria-hidden="true"></i>  <{$smarty.const._TAD_EDIT}></a>
                            <{/if}>
                        </td>
                    </tr>
                <{/foreach}>
            </tbody>
        <{/if}>

        </table>
    <{/if}>
