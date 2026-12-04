<{if $block.link|default:false}>
    <ol class="vertical_menu">
        <{foreach item=link from=$block.link}>
            <li>
                <a href="<{$xoops_url}>/modules/tad_uploader/index.php?op=dlfile&cfsn=<{$link.cfsn}>&cat_sn=<{$link.cat_sn}>&fn=<{$link.fn|default:''}>" class="iconize" target="_blank"><{$link.title|escape}></a>
            </li>
        <{/foreach}>
    </ol>

    <div style="text-align:right;">
        <a href="<{$xoops_url}>/modules/tad_uploader" class="btn btn-sm btn-outline-secondary"><{$smarty.const._MB_TADUP_MORE}></a>
    </div>
<{/if}>