# Changelog

All notable changes to this project are documented here.

## [1.1.0] — 2026-05-26

### Added
- Shipment (`Expedition`) support: the Cross-Party Links panel now appears on shipment cards, and shipments are available as a link target from all other supported card types

## [1.0.0] — 2026-05-22

### Added
- Initial release
- Cross-party linking panel on vendor invoice, purchase order, customer order, and customer invoice cards
- AJAX reference search across all third parties with no company filter
- Duplicate link detection
- Self-link prevention
- Per-type permission checks on both search and link creation
- Bidirectional link storage via `llx_element_element` (compatible with Linked Object Tree and native Dolibarr linked objects display)
