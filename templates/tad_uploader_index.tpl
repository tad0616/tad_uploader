<{$toolbar|default:''}>

<{include file="$xoops_rootpath/modules/$xoops_dirname/templates/op_`$now_op`.tpl"}>

<script type="text/javascript">
    $(document).ready(function(){
        if (window.bootstrap && bootstrap.Tooltip) {
            document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
                bootstrap.Tooltip.getOrCreateInstance(el);
            });
        }
    });
</script>