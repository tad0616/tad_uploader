<?php
use Xmf\Request;
use XoopsModules\Tadtools\Utility;
/*-----------引入檔案區--------------*/
require_once __DIR__ . '/header.php';

// 關閉除錯訊息
header('HTTP/1.1 200 OK');
$xoopsLogger->activated = false;

//排序只接受 POST，並驗證 XOOPS token（不清除，可連續排序）
if ('POST' !== ($_SERVER['REQUEST_METHOD'] ?? '') || !$GLOBALS['xoopsSecurity']->check(false)) {
    die(_MD_TADUP_NO_POWER);
}

$updateRecordsArray = Request::getVar('tr', [], null, 'array', 4);
$sort = 1;
foreach ($updateRecordsArray as $recordIDValue) {
    $recordIDValue = (int) $recordIDValue;
    //需有該目錄所在上層的上傳權限（與列表顯示排序的條件相同）
    $cat = XoopsModules\Tad_uploader\Tools::get_tad_uploader($recordIDValue);
    if (empty($xoopsUser) || empty($cat) || !XoopsModules\Tad_uploader\Tools::check_up_power('catalog_up', (int) $cat['of_cat_sn'])) {
        die(_MD_TADUP_NO_POWER);
    }
    $sql = 'UPDATE `' . $xoopsDB->prefix('tad_uploader') . '` SET `cat_sort`=? WHERE `cat_sn`=?';
    Utility::query($sql, 'ii', [$sort, $recordIDValue]) or die(_TAD_SORT_FAIL . ' (' . date('Y-m-d H:i:s') . ')');
    $sort++;
}

echo _TAD_SORTED . "(" . date("Y-m-d H:i:s") . ")";
