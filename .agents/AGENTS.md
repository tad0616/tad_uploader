# tad_uploader 模組專屬規範

> XOOPS 通用規則（核心物件、安全性、架構鐵則、TadTools、CodeGraph 邊界）
> 由全域 Skill `xoops-core-dev` 提供，此處不重複。

---

## 1. 模組基本資訊

| 項目 | 值 |
|---|---|
| 模組名稱 | `tad_uploader`（網路硬碟） |
| 命名空間 | `XoopsModules\Tad_uploader` |
| 架構書 | 無（`docs/` 僅 readme、install 等舊說明） |
| 管理員 Session | `$_SESSION['tad_upload_adm']`（`interface.php` 依 `isAdmin()` 設定；`admin/header.php` 直接設 `true`） |
| 其他 Session | `$_SESSION['list_mode']`（`op.php` 切換列表模式） |
| 群組權限 | `catalog`（瀏覽／下載）、`catalog_up`（上傳／管理），以 `cat_sn` 為 item，檢查走 `Tools::check_up_power()` |
| 上傳目錄 | `uploads/tad_uploader/user_{uid}`（TadUpFiles，`files_center` 以 `col_name='cfsn'` 對應）；批次匯入暫存 `uploads/tad_uploader_batch/user_{uid}` |
| 資料表 | `tad_uploader`, `tad_uploader_file`, `tad_uploader_dl_log`, `tad_uploader_files_center` |

---

## 2. 檔案結構速查

```text
入口分發（無 SQL）：admin/about.php, admin/ajax_get_permit.php, admin/index.php, admin/main.php, admin/menu.php, admin/power.php, admin/save_drag.php, admin/save_sort.php, function.php, index.php, op.php, save_dir_sort.php, save_file_sort.php, uploads.php
業務邏輯：class/Helper.php, class/Tools.php, class/Update.php
樣板：language/english/help/helpheader.tpl, templates/blocks/tad_uploader_block_1.tpl, templates/op_list_all_data.tpl, templates/op_list_tad_uploader.tpl, templates/op_tad_uploader_cate_form.tpl, templates/op_tad_uploader_power.tpl, templates/op_uploads_tabs.tpl, templates/sub_batch_tool.tpl, templates/sub_js.tpl, templates/sub_list_all_data.tpl, templates/sub_list_all_data_icon.tpl, templates/sub_selected_files_tool.tpl, templates/sub_upload_batch.tpl, templates/sub_upload_form.tpl, templates/tad_uploader_admin.tpl, templates/tad_uploader_index.tpl
前端 JS：（無）
語言包：language/english/admin.php, language/english/blocks.php, language/english/help/helpheader.tpl, language/english/main.php, language/english/modinfo.php, language/tchinese_utf8/admin.php, language/tchinese_utf8/blocks.php, language/tchinese_utf8/main.php, language/tchinese_utf8/modinfo.php
```

---

## 3. 模組特有注意事項

- **高風險入口**：`uploads.php`（`insert_/update_tad_uploader`、`import` 批次匯入）、`index.php`（`dlfile`、`del_file`、`batch_*_tools`、`delete_tad_uploader`）、`admin/ajax_get_permit.php`、`admin/save_drag.php`、`admin/save_sort.php`。
- **CSRF**：寫入 op 一律先呼叫 `chk_post_token()`（`function.php`，POST＋`$xoopsSecurity->check()`；勿改回 TadTools `xoops_security_check()`，其訊息含實體路徑）；表單用 `<{$token_form}>`，刪除用 `SweetAlert2` POST 模式；排序 AJAX 用 `check(false)` 不清 token。
- **分類權限繼承**：`add_tad_uploader()` 在有上層分類時沿用上層 `catalog`／`catalog_up`，並呼叫 `get_path_belong()` 同步子孫分類。
- **刪除檔案**：`del_file` 需同時刪 `tad_uploader_file` 紀錄與 `TadUpFiles->del_files()`（`subdir=/user_{uid}`、`col=cfsn`）；`del_files()` 組錯路徑刪不到實體檔，須先呼叫 `del_tad_uploader_physical($cfsn)`（替換檔案時亦同）。
- **後台 ztree 排序**：`admin/main.php` 覆寫 TadTools Ztree 的 `onDrop`，每次拖曳只送 `admin/save_drag.php` 與 `admin/save_sort.php`（`cat_sn[]` 整批順序）；勿改回逐節點 POST（會觸發 Protector `dos_f5count`）。
- **批次匯入**：`import_one_file()` 第二參數是新檔名（存 `original_filename`），不可傳路徑；副檔名須過白名單。
- **刪除資料夾**：`delete_tad_uploader()` 確認刪除後以 `xoops_groupperm_deletebymoditem()` 移除 `catalog`／`catalog_up`。
