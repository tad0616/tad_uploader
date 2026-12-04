<h3><{if $cat_title|default:false}><{$smarty.const._MD_TADUP_ADD_FORM|sprintf:$cat_title|escape}><{else}><{$smarty.const._MA_TADUP_ADD_FORM}><{/if}></h3>

<form action="<{$smarty.server.PHP_SELF|escape}>" method="POST" enctype="multipart/form-data" class="form-horizontal" role="form">
    <div class="alert alert-info">
        <div class="row">
            <div class="col-sm-6">
                <div class="form-group row mb-3">
                    <label for="of_cat_sn" class="col-sm-4 control-label col-form-label text-sm-right text-sm-end">
                        <{$smarty.const._MD_TADUP_FATHER_FOLDER}>
                    </label>
                    <div class="col-sm-8">
                        <select name="of_cat_sn" class="form-control form-select" id= "of_cat_sn">
                        <option value=""></option>
                        <{$cata_select|default:''}>
                        </select>
                    </div>
                </div>

                <div class="form-group row mb-3">
                    <label for="cat_title" class="col-sm-4 control-label col-form-label text-sm-right text-sm-end">
                        <{$smarty.const._MD_TADUP_FOLDER_NAME}>
                    </label>
                    <div class="col-sm-8">
                        <input type="text" name="cat_title" id="cat_title" value="<{$cat_title|default:''|escape}>" class="form-control" placeholder="<{$smarty.const._MD_TADUP_FOLDER_NAME}>">
                    </div>
                </div>

                <div class="form-group row mb-3">
                    <label for="cat_desc" class="col-sm-4 control-label col-form-label text-sm-right text-sm-end">
                        <{$smarty.const._MD_TADUP_FOLDER_DESC}>
                    </label>
                    <div class="col-sm-8">
                        <textarea name="cat_desc" id="cat_desc" class="form-control" style="height: 3rem;"><{$cat_desc|default:''|escape}></textarea>
                    </div>
                </div>


                <fieldset class="form-group row mb-3">
                    <legend class="col-sm-4 control-label col-form-label pt-0 text-sm-right text-sm-end fs-6">
                        <{$smarty.const._MD_TADUP_ENABLE}>
                    </legend>
                    <div class="col-sm-8">
                        <div class="form-check-inline radio-inline">
                            <label class="form-check-label">
                                <input class="form-check-input" type="radio" name="cat_enable" id="cat_enable1" value="1" <{if $cat_enable=='1'}>checked<{/if}>>
                                <{$smarty.const._YES}>
                            </label>
                        </div>
                        <div class="form-check-inline radio-inline">
                            <label class="form-check-label">
                                <input class="form-check-input" type="radio" name="cat_enable" id="cat_enable0" value="0" <{if $cat_enable=='0'}>checked<{/if}>>
                                <{$smarty.const._NO}>
                            </label>
                        </div>
                    </div>
                </fieldset>


                <fieldset class="form-group row mb-3">
                    <legend class="col-sm-4 control-label col-form-label pt-0 text-sm-right text-sm-end fs-6">
                        <{$smarty.const._MD_TADUP_SHARE}>
                    </legend>
                    <div class="col-sm-8">
                        <div class="form-check-inline radio-inline">
                            <label class="form-check-label">
                                <input class="form-check-input" type="radio" name="cat_share" id="cat_share1" value="1" <{if $cat_share=='1'}>checked<{/if}>>
                                <{$smarty.const._YES}>
                            </label>
                        </div>
                        <div class="form-check-inline radio-inline">
                            <label class="form-check-label">
                                <input class="form-check-input" type="radio" name="cat_share" id="cat_share0" value="0" <{if $cat_share=='0'}>checked<{/if}>>
                                <{$smarty.const._NO}>
                            </label>
                        </div>
                    </div>
                </fieldset>
            </div>

            <div class="col-sm-3">
                <label><{$smarty.const._MD_TADUP_CAN_ACCESS_GROUPS2}></label>
                <{$enable_group|default:''}>
            </div>

            <div class="col-sm-3">
                <label><{$smarty.const._MD_TADUP_CAN_UPLOADS_GROUPS}></label>
                <{$enable_upload_group|default:''}>
            </div>
        </div>
    </div>

    <div class="text-center">
        <input type="hidden" name="cat_sn" value="<{$cat_sn|default:''}>">
        <input type="hidden" name="cat_sort" value="<{$cat_sort|default:''}>">
        <input type="hidden" name="cat_count" value="<{$cat_count|default:''}>">
        <input type="hidden" name="op" value="add_tad_uploader">
        <{$token_form|default:''}>
        <button type="submit" class="btn btn-primary"><{$smarty.const._MD_TADUP_SAVE}></button>
    </div>
</form>