CREATE TABLE `tad_uploader` (
  `cat_sn` int(10) unsigned NOT NULL auto_increment,
  `cat_title` varchar(255) NOT NULL default '',
  `cat_desc` text NOT NULL,
  `cat_enable` enum('1','0') NOT NULL default '1',
  `uid` mediumint(8) unsigned NOT NULL default '0',
  `of_cat_sn` int(10) unsigned NOT NULL default '0',
  `cat_share` enum('1','0') NOT NULL default '1',
  `cat_sort` smallint(6) NOT NULL default '0',
  `cat_count` int(11) NOT NULL default '0',
  PRIMARY KEY  (`cat_sn`),
  KEY `of_cat_sn` (`of_cat_sn`)
) ENGINE=MyISAM ;


CREATE TABLE `tad_uploader_file` (
  `cfsn` int(10) unsigned NOT NULL auto_increment,
  `cat_sn` int(10) unsigned NOT NULL default '0',
  `uid` mediumint(8) unsigned NOT NULL default '0',
  `cf_name` varchar(255) NOT NULL default '',
  `cf_desc` text NOT NULL,
  `cf_type` varchar(255) NOT NULL default '',
  `cf_size` bigint unsigned NOT NULL default '0',
  `cf_count` int(10) unsigned NOT NULL default '0',
  `up_date` datetime NOT NULL,
  `file_url` varchar(255) NOT NULL default '',
  `cf_sort` smallint(5) unsigned NOT NULL default '0',
  PRIMARY KEY  (`cfsn`),
  KEY `cat_sn` (`cat_sn`)
) ENGINE=MyISAM ;


CREATE TABLE `tad_uploader_dl_log` (
  `log_sn` int(10) unsigned NOT NULL auto_increment,
  `uid` mediumint(8) unsigned NOT NULL default '0',
  `dl_time` datetime NOT NULL,
  `from_ip` varchar(45) NOT NULL default '',
  `cfsn` int(10) unsigned NOT NULL default '0',
  PRIMARY KEY  (`log_sn`)
) ENGINE=MyISAM ;

CREATE TABLE `tad_uploader_files_center` (
  `files_sn` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `col_name` varchar(255) NOT NULL default '',
  `col_sn` int(10) unsigned NOT NULL default '0',
  `sort` smallint(5) unsigned NOT NULL default '1',
  `kind` enum('img','file') NOT NULL default 'img',
  `file_name` varchar(255) NOT NULL default '',
  `file_type` varchar(255) NOT NULL default '',
  `file_size` int(10) unsigned NOT NULL default '0',
  `description` text NOT NULL,
  `counter` mediumint(8) unsigned NOT NULL default '0',
  `original_filename` varchar(255) NOT NULL default '',
  `hash_filename` varchar(255) NOT NULL default '',
  `sub_dir` varchar(255) NOT NULL default '',
  `upload_date` datetime NOT NULL COMMENT '上傳時間',
  `uid` mediumint(8) unsigned NOT NULL default 0 COMMENT '上傳者',
  `tag` varchar(255) NOT NULL default '' COMMENT '註記',
  PRIMARY KEY (`files_sn`),
  KEY `col_name_sn` (`col_name`(50), `col_sn`)
) ENGINE=MyISAM ;
