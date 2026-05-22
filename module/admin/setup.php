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
 * \file       admin/setup.php
 * \ingroup    crosspartylink
 * \brief      Module administration page
 */

$res = 0;
if (!$res && file_exists('../../../main.inc.php')) {
	$res = @include '../../../main.inc.php';
}
if (!$res && file_exists('../../../../main.inc.php')) {
	$res = @include '../../../../main.inc.php';
}
if (!$res) {
	die('Include of main fails');
}

require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once dol_buildpath('/crosspartylink/lib/crosspartylink.lib.php', 0);

$langs->loadLangs(array('admin', 'crosspartylink@crosspartylink'));

// Access control
if (!$user->admin) {
	accessforbidden();
}

$action = GETPOST('action', 'aZ09');

/*
 * Actions
 */

// (No configurable settings at this time)

/*
 * View
 */

$page_name = 'CrosspartylinkSetup';
llxHeader('', $langs->trans($page_name));

$linkback = '<a href="'.($conf->global->MAIN_BACKTOPAGE_MODULESETUP ? $conf->global->MAIN_BACKTOPAGE_MODULESETUP : DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1').'">'.$langs->trans('BackToModuleList').'</a>';

print load_fiche_titre($langs->trans($page_name), $linkback, 'title_setup');

$head = crosspartylinkAdminPrepareHead();
print dol_get_fiche_head($head, 'settings', '', -1, 'crosspartylink');

print '<span class="opacitymedium">'.$langs->trans('CrosspartylinkAbout').'</span>';
print '<br><br>';

print dol_get_fiche_end();

llxFooter();
$db->close();
