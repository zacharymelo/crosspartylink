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
 * \file       ajax/search_crossparty.php
 * \ingroup    crosspartylink
 * \brief      AJAX endpoint: search objects by reference across all third parties
 *
 * GET params:
 *   type  — one of: facture_fourn, commande_fournisseur, commande, facture
 *   q     — reference search string (partial match)
 *
 * Returns JSON array of {id, ref, company} or {error: string}.
 */

define('NOTOKENRENEWAL', 1);
define('NOREQUIREMENU', 1);
define('NOREQUIREHTML', 1);

$res = 0;
if (!$res && file_exists('../../main.inc.php')) {
	$res = @include '../../main.inc.php';
}
if (!$res && file_exists('../../../main.inc.php')) {
	$res = @include '../../../main.inc.php';
}
if (!$res) {
	http_response_code(500);
	die('{"error":"Bootstrap failed"}');
}

header('Content-Type: application/json; charset=utf-8');

// Auth check
if (empty($user->id)) {
	http_response_code(403);
	print json_encode(array('error' => 'Not authorized'));
	exit;
}

// Module enabled check
if (!isModEnabled('crosspartylink')) {
	http_response_code(403);
	print json_encode(array('error' => 'Module disabled'));
	exit;
}

$type = GETPOST('type', 'alpha');
$q    = GETPOST('q', 'alphanohtml');

// Whitelist and permission check per type
$allowedTypes = array('facture_fourn', 'commande_fournisseur', 'commande', 'facture', 'expedition');
if (!in_array($type, $allowedTypes)) {
	http_response_code(400);
	print json_encode(array('error' => 'Invalid type'));
	exit;
}

// Permission and table mapping
$table      = '';
$entityType = '';

switch ($type) {
	case 'facture_fourn':
		if (empty($user->rights->fournisseur->facture->lire)) {
			http_response_code(403);
			print json_encode(array('error' => 'Not authorized'));
			exit;
		}
		$table      = MAIN_DB_PREFIX.'facture_fourn';
		$entityType = 'invoice_supplier';
		break;

	case 'commande_fournisseur':
		if (empty($user->rights->fournisseur->commande->lire)) {
			http_response_code(403);
			print json_encode(array('error' => 'Not authorized'));
			exit;
		}
		$table      = MAIN_DB_PREFIX.'commande_fournisseur';
		$entityType = 'order_supplier';
		break;

	case 'commande':
		if (empty($user->rights->commande->lire)) {
			http_response_code(403);
			print json_encode(array('error' => 'Not authorized'));
			exit;
		}
		$table      = MAIN_DB_PREFIX.'commande';
		$entityType = 'commande';
		break;

	case 'facture':
		if (empty($user->rights->facture->lire)) {
			http_response_code(403);
			print json_encode(array('error' => 'Not authorized'));
			exit;
		}
		$table      = MAIN_DB_PREFIX.'facture';
		$entityType = 'facture';
		break;

	case 'expedition':
		if (empty($user->rights->expedition->lire)) {
			http_response_code(403);
			print json_encode(array('error' => 'Not authorized'));
			exit;
		}
		$table      = MAIN_DB_PREFIX.'expedition';
		$entityType = 'shipping';
		break;
}

// Search by ref across all third parties (no fk_soc filter — that's the whole point)
// Entity filter still applies to stay within the current Dolibarr installation
$sql  = "SELECT t.rowid, t.ref, s.nom as company";
$sql .= " FROM ".$table." as t";
$sql .= " LEFT JOIN ".MAIN_DB_PREFIX."societe as s ON s.rowid = t.fk_soc";

if ((string) $q !== '') {
	$sql .= " WHERE t.ref LIKE '%".$db->escape($q)."%'";
	$sql .= " AND t.entity IN (".getEntity($entityType).")";
} else {
	$sql .= " WHERE t.entity IN (".getEntity($entityType).")";
}

$sql .= " ORDER BY t.ref ASC";
$sql .= " LIMIT 20";

$resql   = $db->query($sql);
$results = array();

if ($resql) {
	while ($obj = $db->fetch_object($resql)) {
		$results[] = array(
			'id'      => (int) $obj->rowid,
			'ref'     => (string) $obj->ref,
			'company' => (string) ($obj->company !== null ? $obj->company : ''),
		);
	}
} else {
	http_response_code(500);
	print json_encode(array('error' => 'Query failed'));
	exit;
}

print json_encode($results);
exit;
