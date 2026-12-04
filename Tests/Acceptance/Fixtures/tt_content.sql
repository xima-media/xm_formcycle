insert into `tt_content` (`uid`, `pid`, `CType`, `colPos`, `header`, `tx_xmformcycle_form_id`,
													`tx_xmformcycle_integration_mode`, `tx_xmformcycle_is_jquery`, `tx_xmformcycle_is_jquery_ui`)
values (1, 3, 'formcycle', 0, 'Integrated form', '101', 1, 1, 1),
	(2, 4, 'formcycle', 0, 'AJAX (TYPO3) form', '101', 2, 1, 1),
	(3, 5, 'formcycle', 0, 'AJAX (formcycle) form', '101', 3, 1, 1),
	(4, 6, 'formcycle', 0, 'iFrame form', '101', 4, 1, 1),
	(5, 7, 'formcycle', 0, 'Missing form', '999', 1, 1, 1);
