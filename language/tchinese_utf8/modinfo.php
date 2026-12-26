<?php
xoops_loadLanguage('modinfo_common', 'tadtools');
define('_MI_TADUP_NAME', '網路硬碟');
define('_MI_TADUP_DESC', '就是上傳模組囉～');
define('_MI_TADUP_CREDITS', '林朝敏老師 (prolin99@gmail.com), geek01');
define('_MI_TADUP_ADMENU1', '資料夾設定');
define('_MI_TADUP_ADMENU2', '細部權限設定');

define('_MI_TADUP_BNAME1', '最新上傳檔案');
define('_MI_TADUP_BDESC1', '最新上傳的檔案');

define('_MI_PAGE_SHOW_NUM', '每頁顯示的檔案數');
define('_MI_PAGE_SHOW_NUM_DESC', '設定每頁要出現多少檔案');
define('_MI_ONLY_SHOW_DESC', '以說明取代檔案');
define('_MI_ONLY_SHOW_DESC_DESC', '以檔案說明取代實際檔名，如此會比較易懂。');

define('_MI_SHOW_MODE', '預設顯示模式');
define('_MI_SHOW_MODE_DESC', '看是要以圖示或者詳細列表最為預設的顯示模式');
define('_MI_SHOW_MODE_MORE', '詳細列表');
define('_MI_SHOW_MODE_ICON', '圖示');

define('_MI_TADUP_ALLOW_EXTS', '允許上傳的檔案類型');
define('_MI_TADUP_ALLOW_EXTS_DESC', '填寫副檔名並以分號隔開，例如要發布軟體時可加上 exe;msi。留空則使用預設清單。開放 exe 等執行檔後，所有具上傳權限的人都能上傳，請先確認上傳權限的設定。php 等會在伺服器上執行的類型，即使填寫也不會開放。');

define('_MI_TADUPLOADER_DIRNAME', basename(dirname(dirname(__DIR__))));
define('_MI_TADUPLOADER_HELP_HEADER', __DIR__ . '/help/helpheader.tpl');
define('_MI_TADUPLOADER_BACK_2_ADMIN', '管理');

//help
define('_MI_TADUPLOADER_HELP_OVERVIEW', '概要');
