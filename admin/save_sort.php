<?php
use XoopsModules\Tadtools\Utility;
/*-----------引入檔案區--------------*/
require dirname(dirname(dirname(__DIR__))) . '/include/cp_header.php';
if (!class_exists('XoopsModules\Tadtools\Utility') && defined('XOOPS_ROOT_PATH') && file_exists(XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php')) {
    require_once XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}
if (file_exists(dirname(__DIR__) . '/preloads/autoloader.php')) {
    require_once dirname(__DIR__) . '/preloads/autoloader.php';
}
// 關閉除錯訊息
header('HTTP/1.1 200 OK');
$xoopsLogger->activated = false;

//排序只接受 POST，並驗證 XOOPS token（不清除，可連續排序）
if ('POST' !== ($_SERVER['REQUEST_METHOD'] ?? '') || !$GLOBALS['xoopsSecurity']->check(false)) {
    die('Token Validation Error');
}
//一次接收整棵樹的節點順序（cat_sn[]），避免每個節點各送一次請求而觸發 Protector 的 F5 防護
$sql  = 'UPDATE `' . $xoopsDB->prefix('tad_uploader') . '` SET `cat_sort`=? WHERE `cat_sn`=?';
$sort = 0;
foreach ((array) ($_POST['cat_sn'] ?? []) as $cat_sn) {
    $cat_sn = (int) $cat_sn;
    if ($cat_sn < 1) {
        continue; //id 0 是 ztree 的「All」根節點
    }
    Utility::query($sql, 'ii', [++$sort, $cat_sn]) or die(_TAD_SORT_FAIL . ' (' . date('Y-m-d H:i:s') . ')');
}

echo _TAD_SORTED . "(" . date("Y-m-d H:i:s") . ")";
