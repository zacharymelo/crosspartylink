<?php
/* Copyright (C) 2024  Cross Party Link Module
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 */

/**
 * \file       core/modules/modCrosspartylink.class.php
 * \ingroup    crosspartylink
 * \brief      Module descriptor for Cross Party Link
 */

include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';

/**
 * Class modCrosspartylink
 *
 * Hook-only module that adds a cross-party linking panel to supplier invoice,
 * purchase order, customer order, and customer invoice cards.
 */
class modCrosspartylink extends DolibarrModules
{
	/**
	 * Constructor
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		parent::__construct($db);

		$this->editor_name = 'Custom';
		$this->editor_url = '';

		$this->numero = 504230;
		$this->rights_class = 'crosspartylink';
		$this->family = 'interface';
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		$this->description = 'Link objects across different third parties (vendors, customers)';
		$this->descriptionlong = 'Adds a cross-party linking panel to supplier invoice, purchase order, customer order, and customer invoice cards, allowing documents owned by different third parties to be linked together.';
		$this->version = '1.1.0';
		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);
		$this->picto = 'link';

		$this->module_parts = array(
			'triggers'         => 0,
			'login'            => 0,
			'substitutions'    => 0,
			'menus'            => 0,
			'theme'            => 0,
			'tpl'              => 0,
			'hooks'            => array(
				'data' => array(
					'invoicesuppliercard',
					'ordersuppliercard',
					'ordercard',
					'invoicecard',
					'expeditioncard',
					'globalcard',
				),
				'entity' => '0',
			),
			'moduleforexternal' => 0,
		);

		$this->depends      = array('modSociete');
		$this->requiredby   = array();
		$this->conflictwith = array();
		$this->langfiles    = array('crosspartylink@crosspartylink');
		$this->phpmin       = array(7, 0);
		$this->need_dolibarr_version = array(16, 0);
		$this->config_page_url = array('setup.php@crosspartylink');
		$this->dirs         = array('/crosspartylink/temp');

		$this->rights = array();
		$this->menus  = array();
	}

	/**
	 * Function called when module is enabled
	 *
	 * @param string $options Options
	 * @return int 1 if OK, 0 if KO
	 */
	public function init($options = '')
	{
		$this->delete_menus();
		return $this->_init(array(), $options);
	}

	/**
	 * Function called when module is disabled
	 *
	 * @param string $options Options
	 * @return int 1 if OK, 0 if KO
	 */
	public function remove($options = '')
	{
		return $this->_remove(array(), $options);
	}
}
