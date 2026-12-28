<?php
$modversion = [];
global $xoopsConfig;

//---模組基本資訊---//
$modversion['name'] = _MI_TADUP_NAME;
$modversion['version'] = ($_SESSION['xoops_version'] ?? 0) >= 20511 ? '5.3.1-Stable' : '5.31';
$modversion['description'] = _MI_TADUP_DESC;
$modversion['author'] = 'Tad(tad0616@gmail.com)';
$modversion['credits'] = _MI_TADUP_CREDITS;
$modversion['help'] = 'page=help';
$modversion['license'] = 'GNU GPL 2.0';
$modversion['license_url'] = 'www.gnu.org/licenses/gpl-2.0.html/';
$modversion['image'] = "images/logo_{$xoopsConfig['language']}.png";
$modversion['dirname'] = basename(__DIR__);

//---模組狀態資訊---//
$modversion['release_date'] = '2026-12-28'; // release: 2026-12-28 v5.31
$modversion['module_website_url'] = 'https://tad0616.net/';
$modversion['module_github_repository'] = 'tad0616/' . basename(__DIR__);
$modversion['module_website_name'] = _MI_TAD_WEB;
$modversion['module_status'] = 'release';
$modversion['author_website_url'] = 'https://tad0616.net/';
$modversion['author_website_name'] = _MI_TAD_WEB;
$modversion['min_php'] = 8.3;
$modversion['min_xoops'] = '2.5.11';
$modversion['min_tadtools'] = '4.1.3';

//---paypal資訊---//
$modversion['paypal'] = [
    'business' => 'tad0616@gmail.com',
    'item_name' => 'Donation : ' . _MI_TAD_WEB,
    'amount' => 0,
    'currency_code' => 'USD',
];

//---資料表架構---//
$modversion['sqlfile']['mysql'] = 'sql/mysql.sql';
$modversion['tables'] = [
    'tad_uploader',
    'tad_uploader_file',
    'tad_uploader_dl_log',
    'tad_uploader_files_center',
];

//---管理介面設定---//
$modversion['hasAdmin'] = 1;
$modversion['adminindex'] = 'admin/index.php';
$modversion['adminmenu'] = 'admin/menu.php';

//---搜尋設定---//
$modversion['hasSearch'] = 1;
$modversion['search']['file'] = 'include/tad_uploader_search.php';
$modversion['search']['func'] = 'tad_uploader_search';

//---啟動後台管理界面選單---//
$modversion['system_menu'] = 1;

//---安裝設定---//
$modversion['onInstall'] = 'include/onInstall.php';
$modversion['onUpdate'] = 'include/onUpdate.php';
$modversion['onUninstall'] = 'include/onUninstall.php';

//---使用者主選單設定---//
$modversion['hasMain'] = 1;

//---樣板設定---//
$modversion['templates'] = [
    ['file' => 'tad_uploader_index.tpl', 'description' => 'tad_uploader_index.tpl'],
    ['file' => 'tad_uploader_admin.tpl', 'description' => 'tad_uploader_admin.tpl'],
];

//---區塊設定 (索引為固定值，若欲刪除區塊記得補上索引，避免區塊重複)---//
$modversion['blocks'] = [
    1 => [
        'file' => 'tad_uploader_block_1.php',
        'name' => _MI_TADUP_BNAME1,
        'description' => _MI_TADUP_BDESC1,
        'show_func' => 'tad_uploader_b_show_1',
        'template' => 'tad_uploader_block_1.tpl',
        'edit_func' => 'tad_uploader_b_edit_1',
        'options' => '10|',
    ],
];

//---模組偏好設定---//
$modversion['config'] = [
    [
        'name' => 'only_show_desc',
        'title' => '_MI_ONLY_SHOW_DESC',
        'description' => '_MI_ONLY_SHOW_DESC_DESC',
        'formtype' => 'yesno',
        'valuetype' => 'int',
        'default' => '1',
    ],
    [
        'name' => 'show_mode',
        'title' => '_MI_SHOW_MODE',
        'description' => '_MI_SHOW_MODE_DESC',
        'formtype' => 'select',
        'valuetype' => 'text',
        'options' => [_MI_SHOW_MODE_MORE => 'more', _MI_SHOW_MODE_ICON => 'icon'],
        'default' => 'more',
    ],
    [
        'name' => 'allow_exts',
        'title' => '_MI_TADUP_ALLOW_EXTS',
        'description' => '_MI_TADUP_ALLOW_EXTS_DESC',
        'formtype' => 'textarea',
        'valuetype' => 'text',
        'default' => 'pdf;jpg;jpeg;png;gif;bmp;webp;doc;docx;xls;xlsx;ppt;pptx;odt;ods;odp;txt;csv;zip;rar;7z;mp3;wav;mp4;m4v;mov;avi;webm',
    ],
];
