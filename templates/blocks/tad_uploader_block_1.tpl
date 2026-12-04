<{if $block.link|default:false}>
    <ol class="vertical_menu">
        <{foreach item=link from=$block.link}>
            <li>
                <a href="<{$xoops_url}>/modules/tad_uploader/index.php?op=dlfile&cfsn=<{$link.cfsn}>&cat_sn=<{$link.cat_sn}>&fn=<{$link.cf_name|escape}>" class="iconize" target="_blank"><{$link.title|escape}></a>
            </li>
        <{/foreach}>
    </ol>

    <div style="text-align:right;">
        <a href="<{$xoops_url}>/modules/tad_uploader" class="label">more...</a>
    </div>
<{/if}>