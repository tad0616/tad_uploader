<?php
//網路硬碟搜尋程式
if (!class_exists('XoopsModules\Tadtools\Utility') && defined('XOOPS_ROOT_PATH') && file_exists(XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php')) {
    require_once XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}
function tad_uploader_search($queryarray, $andor, $limit, $offset, $userid)
{
    global $xoopsDB;
    if (!class_exists('XoopsModules\Tad_uploader\Tools')) {
        require XOOPS_ROOT_PATH . '/modules/tad_uploader/preloads/autoloader.php';
    }
    if (is_array($queryarray)) {
        foreach ($queryarray as $k => $v) {
            $arr[$k] = $xoopsDB->escape($v);
        }
        $queryarray = $arr;
    } else {
        $queryarray = [];
    }
    $sql = 'SELECT `cfsn`,`cat_sn`,`cf_name`,`up_date`, `uid` FROM ' . $xoopsDB->prefix('tad_uploader_file') . ' WHERE 1';
    if (0 != $userid) {
        $sql .= ' AND uid=' . (int) $userid . ' ';
    }
    if (is_array($queryarray) && $count = count($queryarray)) {
        $sql .= " AND ((`cf_name` LIKE '%{$queryarray[0]}%'  OR `cf_desc` LIKE '%{$queryarray[0]}%' )";
        for ($i = 1; $i < $count; $i++) {
            $sql .= " $andor ";
            $sql .= "(`cf_name` LIKE '%{$queryarray[$i]}%' OR  `cf_desc` LIKE '%{$queryarray[$i]}%' )";
        }
        $sql .= ') ';
    }
    $sql .= 'ORDER BY  `cf_sort` DESC';
    //權限在 PHP 端過濾，故不在 SQL 分頁，過濾後才套用 offset／limit
    // ponytail: 全表掃描符合關鍵字的列，資料量大時改 SQL JOIN group_permission
    $result  = $xoopsDB->query($sql);
    $ret     = [];
    $i       = 0;
    $skipped = 0;
    $can     = [];
    while (false !== ($myrow = $xoopsDB->fetchArray($result))) {
        //沒有該目錄瀏覽權限者不列出（同目錄只查一次）
        $cs = (int) $myrow['cat_sn'];
        if (!isset($can[$cs])) {
            $can[$cs] = \XoopsModules\Tad_uploader\Tools::check_up_power('catalog', $cs)
                && (!empty($_SESSION['tad_upload_adm']) || \XoopsModules\Tad_uploader\Tools::is_cat_enabled($cs)); //停用資料夾不列出
        }
        if (!$can[$cs] || $skipped++ < $offset) {
            continue;
        }
        if ($limit > 0 && $i >= $limit) {
            break;
        }
        $ret[$i]['image'] = 'images/folder.png';
        $ret[$i]['link']  = 'index.php?op=dlfile&fn=' . rawurlencode(rawurlencode((string) $myrow['cf_name'])) . '&cfsn=' . $myrow['cfsn'];
        $ret[$i]['title'] = $myrow['cf_name'];
        $ret[$i]['time']  = strtotime($myrow['up_date']);
        $ret[$i]['uid']   = $myrow['uid'];
        $i++;
    }

    return $ret;
}
