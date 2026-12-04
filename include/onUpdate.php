<?php

use XoopsModules\Tadtools\Utility;
use XoopsModules\Tad_uploader\Update;
if (!class_exists('XoopsModules\Tadtools\Utility')) {
    require XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}
if (!class_exists('XoopsModules\Tad_uploader\Update')) {
    include dirname(__DIR__) . '/preloads/autoloader.php';
}
function xoops_module_update_tad_uploader()
{
    global $xoopsDB;

    if (Update::chk_chk1()) {
        Update::go_update1();
    }

    if (!Update::chk_chk2()) {
        Update::go_update2();
    }

    if (!Update::chk_chk3()) {
        Update::go_update3();
    }

    if (!Update::chk_chk4()) {
        Update::go_update4();
    }

    if (!Update::chk_chk5()) {
        Update::go_update5();
    }

    if (Update::chk_chk6()) {
        Update::go_update6();
    }

    if (Update::chk_chk7()) {
        Update::go_update7();
    }

    if (Update::chk_from_ip()) {
        Update::go_from_ip();
    }

    Update::chk_tad_uploader_block();
    Utility::mk_dir(XOOPS_ROOT_PATH . '/uploads/tad_uploader_batch');

    //新增檔案欄位
    if (Update::chk_fc_tag()) {
        Update::go_fc_tag();
    }

    //修正舊版批次匯入存成伺服器路徑的 original_filename
    if (Update::chk_original_filename()) {
        Update::go_original_filename();
    }

    //smallint 主鍵與計數欄放大為 int
    if (Update::chk_int_cols()) {
        Update::go_int_cols();
    }

    //files_center 補 (col_name, col_sn) 索引
    if (Update::chk_fc_index()) {
        Update::go_fc_index();
    }

    return true;
}
