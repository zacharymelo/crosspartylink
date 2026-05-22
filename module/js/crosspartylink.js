/**
 * Cross Party Link — panel interactions
 */

(function () {
	'use strict';

	function init() {
		var section = document.getElementById('crosspartylink-section');
		if (!section) {
			return;
		}

		var searchBtn   = document.getElementById('cpl-search-btn');
		var searchInput = document.getElementById('cpl-search');

		if (searchBtn) {
			searchBtn.addEventListener('click', function () {
				doSearch(section);
			});
		}

		if (searchInput) {
			searchInput.addEventListener('keydown', function (e) {
				if (e.key === 'Enter') {
					e.preventDefault();
					doSearch(section);
				}
			});
		}
	}

	function doSearch(section) {
		var typeEl    = document.getElementById('cpl-type');
		var searchEl  = document.getElementById('cpl-search');
		var resultsEl = document.getElementById('cpl-results');

		if (!typeEl || !searchEl || !resultsEl) {
			return;
		}

		var type    = typeEl.value;
		var q       = searchEl.value.trim();
		var ajaxUrl = section.getAttribute('data-ajax-url');

		resultsEl.innerHTML = '<em>Searching…</em>';

		var url = ajaxUrl + '?type=' + encodeURIComponent(type) + '&q=' + encodeURIComponent(q);

		fetch(url, { credentials: 'same-origin' })
			.then(function (response) {
				return response.json();
			})
			.then(function (data) {
				renderResults(data, type);
			})
			.catch(function () {
				var resultsEl = document.getElementById('cpl-results');
				if (resultsEl) {
					resultsEl.innerHTML = '<span class="error">Search request failed.</span>';
				}
			});
	}

	function renderResults(data, type) {
		var resultsEl = document.getElementById('cpl-results');
		if (!resultsEl) {
			return;
		}

		if (!Array.isArray(data)) {
			resultsEl.innerHTML = '<span class="error">' + escapeHtml(data.error || 'Unknown error') + '</span>';
			return;
		}

		if (data.length === 0) {
			resultsEl.innerHTML = '<em>No results found.</em>';
			return;
		}

		var rows = '';
		for (var i = 0; i < data.length; i++) {
			var item = data[i];
			rows += '<tr>';
			rows += '<td>' + escapeHtml(item.ref) + '</td>';
			rows += '<td>' + escapeHtml(item.company || '') + '</td>';
			rows += '<td><button type="button" class="button smallpadding cpl-link-btn"'
				+ ' data-id="' + escapeHtml(String(item.id)) + '"'
				+ ' data-type="' + escapeHtml(type) + '"'
				+ '>Link</button></td>';
			rows += '</tr>';
		}

		resultsEl.innerHTML = '<table class="cpl-results-table">'
			+ '<thead><tr><th>Reference</th><th>Company</th><th></th></tr></thead>'
			+ '<tbody>' + rows + '</tbody>'
			+ '</table>';

		// Wire Link buttons
		var btns = resultsEl.querySelectorAll('.cpl-link-btn');
		for (var j = 0; j < btns.length; j++) {
			btns[j].addEventListener('click', handleLinkClick);
		}
	}

	function handleLinkClick() {
		var id   = this.getAttribute('data-id');
		var type = this.getAttribute('data-type');

		var idField   = document.getElementById('cpl_linkid');
		var typeField = document.getElementById('cpl_linktype');
		var form      = document.getElementById('cpl-linkform');

		if (!idField || !typeField || !form) {
			return;
		}

		idField.value   = id;
		typeField.value = type;
		form.submit();
	}

	function escapeHtml(str) {
		var div = document.createElement('div');
		div.textContent = String(str);
		return div.innerHTML;
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
}());
