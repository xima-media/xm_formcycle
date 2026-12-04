insert into `be_groups` (`uid`, `pid`, `title`, `db_mountpoints`, `groupMods`, `tables_select`, `tables_modify`, `pagetypes_select`, `explicit_allowdeny`)
values (1, 0, 'Editors', '1', 'web_layout,web_list', 'pages,tt_content,tx_xmformcycle_domain_model_form',
		'pages,tt_content,tx_xmformcycle_domain_model_form', '1',
		'tt_content:CType:formcycle,tt_content:CType:header,tt_content:CType:text,tt_content:CType:textpic');
