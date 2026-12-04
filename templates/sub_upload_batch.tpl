<form action="uploads.php" method="post" id="myForm" class="form-horizontal" enctype="multipart/form-data">
    <div class="alert alert-success">
        <{$smarty.const._MD_TADUP_BATCH_UPLOAD_TO}>
        <span class="fw-bold text-danger-emphasis">
            <{$smarty.const._TAD_UPLOADER_BATCH_DIR}>
        </span>
    </div>

    <div class="form-group row mb-3">
        <label for="batch_cat_sn" class="col-sm-2 control-label col-form-label text-sm-right text-sm-end">
            <{$smarty.const._MD_TADUP_SELECT_FOLDER}>
        </label>
        <div class="col-sm-4">
            <select name="cat_sn" id="batch_cat_sn" size="1" class="form-control form-select">
                <{if $smarty.session.tad_upload_adm|default:false}>
                    <option value=""><{$smarty.const._MD_TADUP_ROOT}></option>
                <{/if}>
                <{$cate_select|default:''}>
            </select>
        </div>
        <label for="batch_new_cat_sn" class="col-sm-2 control-label col-form-label text-sm-right text-sm-end">
            <{$smarty.const._MD_TADUP_CREATE_NEW_FOLDER}>
        </label>
        <div class="col-sm-4">
            <input type="text" name="new_cat_sn" id="batch_new_cat_sn" class="form-control" />
        </div>
    </div>

    <div class="table-responsive" tabindex="0" aria-label="<{$smarty.const._MD_TADUP_BATCH_UPLOAD}>">
    <table class="table table-striped table-hover">
        <caption style="caption-side: top;"><{$smarty.const._MD_TADUP_BATCH_UPLOAD}></caption>
        <thead>
        <tr>
            <th scope="col">
                <{$smarty.const._MD_TADUP_FILE_NAME}>
            </th>
            <th scope="col"><{$smarty.const._MD_TADUP_FILE_DESC}></th>
        </tr>
        </thead>
        <tbody>

        <{foreach from=$all_file item=f}>
            <tr>
                <td style="word-wrap: break-word;">
                    <div class="form-check-inline checkbox-inline">
                        <label class="form-check-label">
                            <input type="checkbox" name="files[<{$f.filename|escape}>]" value="<{$f.file|escape}>"  class="form-check-input" checked>
                            <{$f.file|escape}>
                        </label>
                    </div>
                </td>
                <td>
                    <input type="text" name="cf_desc[<{$f.filename|escape}>]" value="<{$f.filename|escape}>" class="form-control" aria-label="<{$f.file|escape}> <{$smarty.const._MD_TADUP_FILE_DESC}>">
                </td>
            </tr>
        <{/foreach}>
        </tbody>
    </table>
    </div>

    <div class="text-center">
        <input type="hidden" name="op" value="import" />
        <{$token_form|default:''}>
        <button type="submit" class="btn btn-primary">
            <{$smarty.const._MD_BATCH_SAVE}>
        </button>
    </div>
</form>