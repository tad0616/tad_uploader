<script type="text/javascript">
    $(document).ready(function() {
        <{if $file_url|default:false}>
            $('#file_up').hide();
        <{else}>
            $('#file_link').hide();
        <{/if}>
        $("#file_where").on('change', function() {
            if ($("#file_where").val()=="up") {
                $("#file_up").show();
                $("#file_link").hide();
            } else{
                $("#file_link").show();
                $("#file_up").hide();
            }
        });

    });
</script>

<form action="uploads.php" method="post" id="myForm" enctype="multipart/form-data" class="form-horizontal" role="form">
    <{if $cate_select|default:false}>
        <div class="form-group row mb-3">
            <label for="up_add_to_cat" class="col-sm-2 control-label col-form-label text-sm-right text-sm-end">
                <{$smarty.const._MD_TADUP_SELECT_FOLDER}><{$smarty.const._TAD_FOR}>
            </label>
            <div class="col-sm-4">
                <select name="add_to_cat" id="up_add_to_cat" size=1 class="form-control form-select">
                    <option value="0"><{$smarty.const._MD_TADUP_ROOT}></option>
                    <{$cate_select|default:''}>
                </select>
            </div>
            <div class="col-sm-6">
                <input type="text" name="creat_new_cat" class="form-control" aria-label="<{$smarty.const._MD_TADUP_CREAT_NEW_CATE}>" placeholder="<{$smarty.const._MD_TADUP_CREAT_NEW_CATE}>">
            </div>
        </div>
    <{elseif $add_to_cat|default:false}>
        <input type="hidden" name="add_to_cat" value="<{$add_to_cat|default:0}>">
    <{/if}>

    <div class="form-group row mb-3">
        <div class="col-sm-2">
            <select id="file_where" class="form-control form-select" aria-label="<{$smarty.const._MD_TADUP_FILE_WHERE}>">
                <option value="up" <{if !($file_url|default:false)}>selected<{/if}>><{$smarty.const._MD_TADUP_UPLOAD}></option>
                <option value="link" <{if $file_url|default:false}>selected<{/if}>><{$smarty.const._MD_TADUP_LINK}></option>
            </select>
        </div>
        <div id="file_up" class="col-sm-10">
            <{$upform|default:''}>
        </div>
        <div id="file_link" class="col-sm-10">
            <input type="text" name="file_url" class="form-control" aria-label="<{$smarty.const._MD_TADUP_LINK}>" value="<{$file_url|default:''|escape}>" placeholder="<{$smarty.const._MD_TADUP_INPUT_LINK}>">
        </div>
    </div>

    <div class="form-group row mb-3">
        <label for="up_cf_desc" class="col-sm-2 control-label col-form-label text-sm-right text-sm-end">
            <{$smarty.const._MD_TADUP_FILE_DESC}>
        </label>
        <div class="col-sm-10">
            <input type="text" name="cf_desc" id="up_cf_desc" class="form-control" value="<{$cf_desc|default:''|escape}>">
        </div>
    </div>

    <div class="text-center">
        <{if $cfsn|default:false}>
            <label class="checkbox-inline">
                <input type="checkbox" name="new_date" value="1"><{$smarty.const._MD_TADUP_UPDATE_TO_NEW_DATE}>
            </label>
        <{/if}>
        <input type="hidden" name="op" value="<{$op|default:''}>">
        <input type="hidden" name="cfsn" value="<{$cfsn|default:''}>">
        <{$token_form|default:''}>
        <button type="submit" class="btn btn-primary"><{$smarty.const._MD_TADUP_SAVE}></button>
    </div>
</form>