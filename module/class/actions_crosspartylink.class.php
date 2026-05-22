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
 * \file       class/actions_crosspartylink.class.php
 * \ingroup    crosspartylink
 * \brief      Hook implementations for CrossPartyLink module
 */

/**
 * Class ActionsCrosspartylink
 *
 * Injects a cross-party linking panel on supported card pages and handles
 * the resulting form submissions to create llx_element_element rows.
 */
class ActionsCrosspartylink
{
	/**
	 * @var DoliDB Database handler
	 */
	public $db;

	/**
	 * @var string Error message
	 */
	public $error = '';

	/**
	 * @var array Errors
	 */
	public $errors = array();

	/**
	 * @var array Hook results
	 */
	public $results = array();

	/**
	 * @var string HTML to print (used by some hooks)
	 */
	public $resprints = '';

	/**
	 * Object element types that trigger our panel (matches $object->element on card pages)
	 */
	private static $sourceElements = array('invoice_supplier', 'order_supplier', 'commande', 'facture', 'shipping');

	/**
	 * Page contexts that correspond to supported card pages
	 */
	private static $supportedContexts = array('invoicesuppliercard', 'ordersuppliercard', 'ordercard', 'invoicecard', 'expeditioncard');

	/**
	 * Whitelisted type keys accepted from form/AJAX (table-name style, used as user-facing identifiers)
	 */
	private static $allowedTypes = array('facture_fourn', 'commande_fournisseur', 'commande', 'facture', 'expedition');

	/**
	 * Constructor
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
	}

	/**
	 * doActions hook — handles addcrosspartylink form submission
	 *
	 * @param array        $parameters Hook parameters
	 * @param CommonObject $object     Current page object (passed by reference)
	 * @param string       $action     Current action (passed by reference)
	 * @param HookManager  $hookmanager Hook manager
	 * @return int 0 = continue processing
	 */
	public function doActions($parameters, &$object, &$action, $hookmanager)
	{
		global $conf, $langs, $user;

		if (!isModEnabled('crosspartylink')) {
			return 0;
		}

		if ($action !== 'addcrosspartylink') {
			return 0;
		}

		if (empty($object) || !is_object($object) || (int) $object->id <= 0) {
			return 0;
		}

		// Only process on supported source object types
		if (!in_array($object->element, self::$sourceElements)) {
			return 0;
		}

		$langs->load('crosspartylink@crosspartylink');

		$cpl_linktype = GETPOST('cpl_linktype', 'alpha');
		$cpl_linkid   = (int) GETPOST('cpl_linkid', 'int');

		// Validate type against whitelist
		if (!in_array($cpl_linktype, self::$allowedTypes)) {
			setEventMessages($langs->trans('CrossPartyLinkInvalidType'), null, 'errors');
			header('Location: '.$_SERVER['PHP_SELF'].'?id='.(int) $object->id);
			exit;
		}

		if ($cpl_linkid <= 0) {
			setEventMessages($langs->trans('CrossPartyLinkInvalidId'), null, 'errors');
			header('Location: '.$_SERVER['PHP_SELF'].'?id='.(int) $object->id);
			exit;
		}

		// Check read permission for the target type
		if (!$this->checkReadPerm($user, $cpl_linktype)) {
			setEventMessages($langs->trans('NotEnoughPermissions'), null, 'errors');
			header('Location: '.$_SERVER['PHP_SELF'].'?id='.(int) $object->id);
			exit;
		}

		// Load target object to get its canonical element type and validate it exists
		$typeInfo = $this->getTypeInfo($cpl_linktype);
		if (empty($typeInfo)) {
			setEventMessages($langs->trans('CrossPartyLinkInvalidType'), null, 'errors');
			header('Location: '.$_SERVER['PHP_SELF'].'?id='.(int) $object->id);
			exit;
		}

		if (!class_exists($typeInfo['class'])) {
			require_once $typeInfo['file'];
		}

		/** @var CommonObject $targetObj */
		$targetObj = new $typeInfo['class']($this->db);
		$res = $targetObj->fetch($cpl_linkid);
		if ($res <= 0) {
			setEventMessages($langs->trans('CrossPartyLinkTargetNotFound'), null, 'errors');
			header('Location: '.$_SERVER['PHP_SELF'].'?id='.(int) $object->id);
			exit;
		}

		// Prevent self-link
		if ($targetObj->element === $object->element && $cpl_linkid === (int) $object->id) {
			setEventMessages($langs->trans('CrossPartyLinkSelf'), null, 'errors');
			header('Location: '.$_SERVER['PHP_SELF'].'?id='.(int) $object->id);
			exit;
		}

		// Check for duplicate link in either direction
		$srcType = $this->db->escape($object->element);
		$tgtType = $this->db->escape($targetObj->element);
		$srcId   = (int) $object->id;
		$tgtId   = (int) $cpl_linkid;

		$sql  = "SELECT rowid FROM ".MAIN_DB_PREFIX."element_element WHERE";
		$sql .= " ((fk_source = ".$srcId." AND sourcetype = '".$srcType."'";
		$sql .= "   AND fk_target = ".$tgtId." AND targettype = '".$tgtType."')";
		$sql .= "  OR (fk_source = ".$tgtId." AND sourcetype = '".$tgtType."'";
		$sql .= "   AND fk_target = ".$srcId." AND targettype = '".$srcType."'))";
		$sql .= " LIMIT 1";

		$resql = $this->db->query($sql);
		if ($resql && $this->db->num_rows($resql) > 0) {
			setEventMessages($langs->trans('CrossPartyLinkAlreadyExists'), null, 'warnings');
			header('Location: '.$_SERVER['PHP_SELF'].'?id='.(int) $object->id);
			exit;
		}

		// Create the link using CommonObject::add_object_linked
		// sourcetype = $object->element, targettype = $targetObj->element
		$result = $object->add_object_linked($targetObj->element, $cpl_linkid);
		if ($result > 0) {
			setEventMessages($langs->trans('CrossPartyLinkAdded'), null, 'mesgs');
		} else {
			$errMsg = !empty($object->error) ? $object->error : $langs->trans('CrossPartyLinkError');
			setEventMessages($errMsg, $object->errors, 'errors');
		}

		header('Location: '.$_SERVER['PHP_SELF'].'?id='.(int) $object->id);
		exit;
	}

	/**
	 * llxFooter hook — injects cross-party linking panel inside the fiche div on supported card pages
	 *
	 * Dolibarr calls this hook with $object populated before closing the main content div.
	 * printCommonFooter fires AFTER id-right closes and is therefore outside the layout — do not use it.
	 *
	 * @param array        $parameters Hook parameters
	 * @param CommonObject $object     Current page object (passed by reference, populated here)
	 * @param string       $action     Current action (passed by reference)
	 * @param HookManager  $hookmanager Hook manager
	 * @return int 0 = continue processing
	 */
	public function llxFooter($parameters, &$object, &$action, $hookmanager)
	{
		global $conf, $langs, $user;

		if (!isModEnabled('crosspartylink')) {
			return 0;
		}

		// $object is populated by llxFooter — use element to detect supported pages
		if (empty($object) || !is_object($object) || (int) $object->id <= 0) {
			return 0;
		}

		if (!in_array($object->element, self::$sourceElements)) {
			return 0;
		}

		$langs->load('crosspartylink@crosspartylink');

		$sourceElement = $object->element;
		$objectId      = (int) $object->id;
		$ajaxUrl       = dol_buildpath('/crosspartylink/ajax/search_crossparty.php', 1);
		$token         = newToken();

		$targetTypes = array(
			'facture_fourn'        => $langs->trans('SupplierInvoice'),
			'commande_fournisseur' => $langs->trans('PurchaseOrder'),
			'commande'             => $langs->trans('CustomerOrder'),
			'facture'              => $langs->trans('CustomerInvoice'),
			'expedition'           => $langs->trans('Shipment'),
		);

		$typeOptions = '';
		foreach ($targetTypes as $typeKey => $typeLabel) {
			$typeOptions .= '<option value="'.dol_escape_htmltag($typeKey).'">'.dol_escape_htmltag($typeLabel).'</option>'."\n";
		}

		$panelTitle  = dol_escape_htmltag($langs->trans('CrossPartyLinks'));
		$searchLabel = dol_escape_htmltag($langs->trans('SearchByRef'));
		$searchBtn   = dol_escape_htmltag($langs->trans('Search'));
		$pageUrl     = dol_escape_htmltag($_SERVER['PHP_SELF']);

		$html  = "\n<!-- CrossPartyLink panel -->\n";
		$html .= '<link rel="stylesheet" href="'.dol_buildpath('/crosspartylink/css/crosspartylink.css', 1).'">'."\n";
		$html .= '<script src="'.dol_buildpath('/crosspartylink/js/crosspartylink.js', 1).'"></script>'."\n";

		// Clear floats from fichehalfleft/fichehalfright columns above before rendering
		$html .= '<div class="clearboth"></div>'."\n";

		$html .= '<div id="crosspartylink-section"';
		$html .= ' data-source-element="'.dol_escape_htmltag($sourceElement).'"';
		$html .= ' data-source-id="'.$objectId.'"';
		$html .= ' data-ajax-url="'.dol_escape_htmltag($ajaxUrl).'"';
		$html .= '>'."\n";

		$html .= '<br>'."\n";
		$html .= '<div class="div-table-responsive-no-min">'."\n";
		$html .= load_fiche_titre($panelTitle, '', 'link');
		$html .= '<div class="crosspartylink-form">'."\n";

		$html .= '<select id="cpl-type" class="flat">'."\n".$typeOptions.'</select>'."\n";
		$html .= '&nbsp;';
		$html .= '<input type="text" id="cpl-search" class="flat" placeholder="'.$searchLabel.'" size="20">'."\n";
		$html .= '&nbsp;';
		$html .= '<button type="button" id="cpl-search-btn" class="button smallpadding">'.$searchBtn.'</button>'."\n";

		$html .= '<div id="cpl-results" class="crosspartylink-results"></div>'."\n";

		// Hidden POST form — submitted programmatically by JS when user clicks a Link button
		$html .= '<form method="POST" id="cpl-linkform" action="'.$pageUrl.'">'."\n";
		$html .= '<input type="hidden" name="action" value="addcrosspartylink">'."\n";
		$html .= '<input type="hidden" name="token" value="'.dol_escape_htmltag($token).'">'."\n";
		$html .= '<input type="hidden" name="id" value="'.$objectId.'">'."\n";
		$html .= '<input type="hidden" name="cpl_linkid" id="cpl_linkid" value="">'."\n";
		$html .= '<input type="hidden" name="cpl_linktype" id="cpl_linktype" value="">'."\n";
		$html .= '</form>'."\n";

		$html .= '</div>'."\n"; // .crosspartylink-form
		$html .= '</div>'."\n"; // .div-table-responsive-no-min
		$html .= '</div>'."\n"; // #crosspartylink-section

		$this->resprints = $html;

		return 0;
	}

	// -------------------------------------------------------------------------
	// Private helpers
	// -------------------------------------------------------------------------

	/**
	 * Return class/file info for a whitelisted type key
	 *
	 * @param string $type Whitelisted type key (e.g. 'facture_fourn')
	 * @return array|null Array with 'class' and 'file', or null if not found
	 */
	private function getTypeInfo($type)
	{
		$map = array(
			'facture_fourn'        => array(
				'class' => 'FactureFournisseur',
				'file'  => DOL_DOCUMENT_ROOT.'/fourn/class/fournisseur.facture.class.php',
			),
			'commande_fournisseur' => array(
				'class' => 'CommandeFournisseur',
				'file'  => DOL_DOCUMENT_ROOT.'/fourn/class/fournisseur.commande.class.php',
			),
			'commande'             => array(
				'class' => 'Commande',
				'file'  => DOL_DOCUMENT_ROOT.'/commande/class/commande.class.php',
			),
			'facture'              => array(
				'class' => 'Facture',
				'file'  => DOL_DOCUMENT_ROOT.'/compta/facture/class/facture.class.php',
			),
			'expedition'           => array(
				'class' => 'Expedition',
				'file'  => DOL_DOCUMENT_ROOT.'/expedition/class/expedition.class.php',
			),
		);

		return isset($map[$type]) ? $map[$type] : null;
	}

	/**
	 * Check whether the user has read access to the given object type
	 *
	 * @param User   $user User object
	 * @param string $type Whitelisted type key
	 * @return bool
	 */
	private function checkReadPerm($user, $type)
	{
		switch ($type) {
			case 'facture_fourn':
				return !empty($user->rights->fournisseur->facture->lire);
			case 'commande_fournisseur':
				return !empty($user->rights->fournisseur->commande->lire);
			case 'commande':
				return !empty($user->rights->commande->lire);
			case 'facture':
				return !empty($user->rights->facture->lire);
			case 'expedition':
				return !empty($user->rights->expedition->lire);
			default:
				return false;
		}
	}
}
