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
 * \file       lib/crosspartylink.lib.php
 * \ingroup    crosspartylink
 * \brief      Library functions for Cross Party Link module
 */

/**
 * Return array of tabs for the module admin page
 *
 * @return array
 */
function crosspartylinkAdminPrepareHead()
{
	global $langs, $conf;

	$langs->load('crosspartylink@crosspartylink');

	$h    = 0;
	$head = array();

	$head[$h][0] = dol_buildpath('/crosspartylink/admin/setup.php', 1);
	$head[$h][1] = $langs->trans('Settings');
	$head[$h][2] = 'settings';
	$h++;

	complete_head_from_modules($conf, $langs, null, $head, $h, 'crosspartylink');

	return $head;
}
