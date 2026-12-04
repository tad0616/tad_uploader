    <{if $folder_list|default:false}>
        <table class="table table-sm table-hover align-middle tad-uploader-table" id="dir_table">
            <caption class="visually-hidden"><{$smarty.const._MD_TADUP_FOLDER_LIST}></caption>
            <thead class="table-light">
                <tr>
                    <th scope="col"><{$smarty.const._MD_TADUP_FOLDER_NAME}></th>
                    <th scope="col" class="text-center text-nowrap"><{$smarty.const._MD_TADUP_FILE}></th>
                    <th scope="col" class="text-center text-nowrap"><{$smarty.const._MD_TADUP_FILE_COUNTER}></th>
                    <{if $only_show_desc!="1"}>
                        <th scope="col"><{$smarty.const._MD_TADUP_FOLDER_DESC}></th>
                    <{/if}>
                    <{if $up_power and $xoops_isuser|default:false}>
                        <th scope="col" class="text-center text-nowrap"><{$smarty.const._TAD_FUNCTION}></th>
                    <{/if}>
                </tr>
            </thead>
            <tbody>
                <{foreach from=$folder_list item=folder}>
                    <tr id="tr_<{$folder.cat_sn}>">
                        <td>
                            <{if $folder.lock|default:false}>
                                <img src="images/folder_lock.png" alt="" width="24" height="24">
                            <{elseif $folder.file_num > 0}>
                                <img src="images/folder_full.png" alt="" width="24" height="24">
                            <{else}>
                                <img src="images/folder_empty.png" alt="" width="24" height="24">
                            <{/if}>
                            <a href="index.php?of_cat_sn=<{$folder.cat_sn}>"><{$folder.cat_title|escape}></a>
                        </td>
                        <td class="text-center"><{$folder.file_num}></td>
                        <td class="text-center"><{$folder.cat_count}></td>
                        <{if $only_show_desc!="1"}>
                            <td><{$folder.cat_desc}></td>
                        <{/if}>
                        <{if $up_power and $xoops_isuser|default:false}>
                            <td class="text-center text-nowrap">
                                <{if $folder.file_num==0}>
                                    <button type="button" onclick="delete_tad_uploader_func(<{$folder.cat_sn}>);" class="btn btn-sm btn-danger"><i class="fa fa-trash" aria-hidden="true"></i> <{$smarty.const._TAD_DEL}></button>
                                <{/if}>
                            </td>
                        <{/if}>
                    </tr>
                <{/foreach}>
            </tbody>
        </table>
    <{/if}>

    <{if $files_list|default:false}>
        <{if $xoops_isuser|default:false}>
            <{*全選放在表格外，避免窄螢幕卡片檢視時每張卡片都複製一份*}>
            <div class="form-check mb-1">
                <input type="checkbox" class="form-check-input" id="clickAll" onChange="chk_selected_files();">
                <label class="form-check-label" for="clickAll"><{$smarty.const._MD_TADUP_SELECT_ALL}></label>
            </div>
        <{/if}>
        <table class="table table-sm table-hover align-middle tad-uploader-table" id="file_table">
            <caption class="visually-hidden"><{$smarty.const._MD_TADUP_FILE_LIST}></caption>
            <thead class="table-light">
                <tr>
                    <th scope="col"><{$smarty.const._MD_TADUP_FILE_NAME}></th>
                    <th scope="col" class="text-center text-nowrap"><{$smarty.const._MD_TADUP_FILE_DATE}></th>
                    <th scope="col" class="text-center text-nowrap"><{$smarty.const._MD_TADUP_FILE_SIZE}></th>
                    <th scope="col" class="text-center text-nowrap"><{$smarty.const._MD_TADUP_FILE_COUNTER}></th>
                    <{if $only_show_desc!="1"}>
                        <th scope="col"><{$smarty.const._MD_TADUP_FILE_DESC}></th>
                    <{/if}>
                    <{if $up_power and $xoops_isuser|default:false}>
                        <th scope="col" class="text-center text-nowrap"><{$smarty.const._TAD_FUNCTION}></th>
                    <{/if}>
                </tr>
            </thead>
            <tbody>
                <{foreach from=$files_list item=file}>
                    <tr id="tr_<{$file.cfsn}>">
                        <td>
                            <{if $tad_upload_adm|default:false || $file.uid == $xoops_userid}>
                                <input type="checkbox" name="select_files[<{$file.cfsn}>]" value="<{$file.cf_name|escape}>" class="form-check-input u<{$file.cat_sn}> selected_file" aria-label="<{$smarty.const._MD_TADUP_SELECT_FILE}> <{$file.cf_name|escape}>" onChange="chk_selected_files();">
                            <{/if}>
                            <{if $file.pic|default:false}>
                                <span class="d-inline-block align-middle rounded me-1" style="width:24px;height:24px;background-image:url(<{$file.pic}>);background-size:cover;"></span>
                            <{/if}>
                            <a href="index.php?op=dlfile&cfsn=<{$file.cfsn}>&cat_sn=<{$file.cat_sn}>&fn=<{$file.fn|default:''}>">
                            <{if $only_show_desc=="1"}>
                                <{$file.cf_desc}>
                            <{else}>
                                <{$file.cf_name|escape}>
                            <{/if}>
                            </a>
                        </td>
                        <td class="text-center text-nowrap"><{$file.up_date}></td>
                        <td class="text-center text-nowrap"><{$file.size}></td>
                        <td class="text-center"><{$file.cf_count}></td>
                        <{if $only_show_desc!="1"}>
                            <td>
                                <{if $file.cf_desc!=($file.cf_name|escape)}>
                                    <{$file.cf_desc}>
                                <{/if}>
                            </td>
                        <{/if}>
                        <{if $up_power and $xoops_isuser|default:false}>
                            <td class="text-center text-nowrap">
                                <{if $tad_upload_adm|default:false || $file.uid == $xoops_userid}>
                                    <button type="button" onclick="delete_file_func(<{$file.cfsn}>);" class="btn btn-sm btn-danger"><i class="fa fa-trash" aria-hidden="true"></i> <{$smarty.const._TAD_DEL}></button>
                                    <a href="uploads.php?cfsn=<{$file.cfsn}>" class="btn btn-sm btn-warning"><i class="fa fa-pencil" aria-hidden="true"></i> <{$smarty.const._TAD_EDIT}></a>
                                <{/if}>
                            </td>
                        <{/if}>
                    </tr>
                <{/foreach}>
            </tbody>
        </table>
    <{/if}>

    <{if $folder_list|default:false or $files_list|default:false}>
        <script type="text/javascript">
            //Bootstrap Table：只用於響應式（窄螢幕改卡片檢視），排序仍由拖曳決定
            $(function() {
                //Bootstrap Table 會重建表頭，重建後補回 scope 以維持無障礙標記
                $("#dir_table, #file_table").on("post-header.bs.table", function () {
                    $(this).find("thead th").attr("scope", "col");
                }).bootstrapTable({
                    escape: false,
                    mobileResponsive: true,
                    checkOnInit: true
                });
            });
        </script>
    <{/if}>
