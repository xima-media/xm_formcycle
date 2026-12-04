insert into `pages` (`uid`, `pid`, `title`, `slug`, `sys_language_uid`, `l10n_parent`, `l10n_source`, `perms_userid`,
										 `perms_groupid`, `perms_user`, `perms_group`, `perms_everybody`, `doktype`, `is_siteroot`)
values (1, 0, 'Main', '/', 0, 0, 0, 1, 1, 31, 31, 1, 1, 1),
	(2, 1, 'Example', '/example', 0, 0, 0, 1, 1, 31, 31, 1, 1, 0),
	(3, 1, 'Integrated', '/integrated', 0, 0, 0, 1, 1, 31, 31, 1, 1, 0),
	(4, 1, 'AJAX (TYPO3)', '/ajax-typo3', 0, 0, 0, 1, 1, 31, 31, 1, 1, 0),
	(5, 1, 'AJAX (formcycle)', '/ajax-formcycle', 0, 0, 0, 1, 1, 31, 31, 1, 1, 0),
	(6, 1, 'iFrame', '/iframe', 0, 0, 0, 1, 1, 31, 31, 1, 1, 0),
	(7, 1, 'Missing form', '/missing-form', 0, 0, 0, 1, 1, 31, 31, 1, 1, 0);
